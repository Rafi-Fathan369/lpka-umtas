<?php

namespace App\Actions\Services;

use App\Models\ServiceType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class SaveServicePhotoAction
{
    /** @param array<string, mixed> $data */
    public function execute(User $actor, ServiceType $service, array $data, ?UploadedFile $photo): void
    {
        Gate::forUser($actor)->authorize('update', $service);
        // The action also validates independently of HTTP; it never accepts a stored path.
        $validated = Validator::make(array_merge($data, ['photo' => $photo]), [
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'photo_alt' => ['nullable', 'string', 'max:255'],
            'photo_x' => ['required', 'integer', 'between:0,100'], 'photo_y' => ['required', 'integer', 'between:0,100'],
            'photo_shade' => ['required', 'integer', 'between:0,70'], 'remove_photo' => ['sometimes', 'boolean'],
        ])->validate();
        $path = null;
        try {
            DB::transaction(function () use ($actor, $service, $validated, $photo, &$path): void {
                $freshActor = $actor->fresh();
                abort_unless($freshActor instanceof User && $freshActor->hasVerifiedEmail(), 403);
                $service = ServiceType::whereKey($service->id)->lockForUpdate()->firstOrFail();
                Gate::forUser($freshActor)->authorize('update', $service);
                $remove = (bool) ($validated['remove_photo'] ?? false);
                if (! $remove && ($photo || $service->getAttribute('photo_path')) && blank($validated['photo_alt'] ?? null)) {
                    throw ValidationException::withMessages(['photo_alt' => 'Isi deskripsi singkat foto.']);
                }
                if (! $remove && $photo) {
                    $path = $photo->store('media', 'public_media');
                    if (! is_string($path)) {
                        throw new \RuntimeException('Foto layanan tidak berhasil disimpan.');
                    }
                }
                $attributes = array_intersect_key($validated, array_flip(['photo_x', 'photo_y', 'photo_shade']));
                $attributes['photo_alt'] = $remove ? null : ($validated['photo_alt'] ?? null);
                $attributes['photo_path'] = $remove ? null : ($path ?? $service->getAttribute('photo_path'));
                $service->forceFill($attributes)->save();
                // The existing service model records its audit event inside this transaction.
            });
        } catch (Throwable $exception) {
            if (is_string($path)) {
                Storage::disk('public_media')->delete($path);
            }
            throw $exception;
        }
        // Earlier published media bytes are retained, matching the existing CMS retention policy.
    }
}
