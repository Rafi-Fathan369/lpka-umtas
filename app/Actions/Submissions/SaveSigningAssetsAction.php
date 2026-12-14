<?php

namespace App\Actions\Submissions;

use App\Http\Requests\Submissions\SaveSigningAssetsRequest;
use App\Models\SigningAsset;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use App\Services\Submissions\SigningAssets;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveSigningAssetsAction
{
    /** @param array<string, mixed> $input */
    public function execute(User $actor, array $input): void
    {
        $request = new SaveSigningAssetsRequest;
        $data = Validator::make($input, $request->rules(), $request->messages())->validate();
        if (($data['remove_stamp'] ?? false) && ($data['stamp'] ?? null) instanceof UploadedFile) {
            throw ValidationException::withMessages(['stamp' => 'Pilih ganti stempel atau hapus stempel.']);
        }
        $written = [];
        try {
            DB::transaction(function () use ($actor, $data, &$written): void {
                $actor = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                abort_unless(app(SigningAssets::class)->canManage($actor), 403);
                foreach (['signature', 'stamp'] as $kind) {
                    $image = $data[$kind] ?? null;
                    if (! $image instanceof UploadedFile) {
                        continue;
                    }
                    $extension = $image->getMimeType() === 'image/png' ? 'png' : 'jpg';
                    $path = 'signing-assets/'.$actor->id.'/'.bin2hex(random_bytes(20)).'.'.$extension;
                    $written[] = $path;
                    if (! Storage::disk('submissions')->putFileAs(dirname($path), $image, basename($path), ['visibility' => 'private'])) {
                        throw new \RuntimeException('Penyimpanan gambar gagal.');
                    }
                    $version = (int) SigningAsset::where('user_id', $actor->id)->where('kind', $kind)->max('version') + 1;
                    SigningAsset::where('user_id', $actor->id)->where('kind', $kind)->where('is_current', true)->update(['is_current' => false]);
                    $name = basename(str_replace('\\', '/', $image->getClientOriginalName()));
                    $name = mb_substr(preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? 'gambar', 0, 255);
                    $asset = SigningAsset::create(['user_id' => $actor->id, 'kind' => $kind, 'original_name' => $name, 'file_path' => $path,
                        'mime_type' => $image->getMimeType(), 'file_size' => $image->getSize(), 'sha256' => hash_file('sha256', $image->getPathname()),
                        'version' => $version, 'is_current' => true, 'created_at' => now()]);
                    app(AuditRecorder::class)->record('SIGNING_ASSET_UPDATED', $actor, $asset, null, ['version' => $version, 'file_size' => $image->getSize()]);
                }
                if ($data['remove_stamp'] ?? false) {
                    $stamp = SigningAsset::where('user_id', $actor->id)->where('kind', 'stamp')->where('is_current', true)->first();
                    if ($stamp) {
                        SigningAsset::whereKey($stamp->id)->update(['is_current' => false]);
                        app(AuditRecorder::class)->record('SIGNING_ASSET_UPDATED', $actor, $stamp, null, ['is_active' => false]);
                    }
                }
            });
        } catch (Throwable $exception) {
            foreach ($written as $path) {
                Storage::disk('submissions')->delete($path);
            }
            throw $exception;
        }
    }
}
