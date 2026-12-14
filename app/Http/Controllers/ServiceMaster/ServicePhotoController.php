<?php

namespace App\Http\Controllers\ServiceMaster;

use App\Actions\Services\SaveServicePhotoAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\ServiceMaster\SaveServicePhotoRequest;
use App\Models\ServiceType;
use App\Models\User;
use App\Services\PublicWebsite\PublicMedia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ServicePhotoController extends Controller
{
    public function preview(ServiceType $serviceType, PublicMedia $media): BinaryFileResponse
    {
        Gate::authorize('update', $serviceType);
        $path = $media->path($serviceType->photo_path);
        abort_unless(is_string($path), 404);

        return response()->file(Storage::disk('public_media')->path($path), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'])->setPrivate();
    }

    public function update(SaveServicePhotoRequest $request, ServiceType $serviceType, SaveServicePhotoAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        $photo = $request->file('photo');
        $action->execute($actor, $serviceType, $request->validated(), $photo instanceof UploadedFile ? $photo : null);

        return to_route('services.edit', ['serviceType' => $serviceType, 'tab' => 'information'])->with('status', 'Foto layanan berhasil diperbarui.');
    }
}
