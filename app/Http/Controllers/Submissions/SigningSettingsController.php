<?php

namespace App\Http\Controllers\Submissions;

use App\Actions\Submissions\SaveSigningAssetsAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Submissions\SaveSigningAssetsRequest;
use App\Models\SigningAsset;
use App\Models\User;
use App\Services\Submissions\SigningAssets;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SigningSettingsController extends Controller
{
    public function index(Request $request, SigningAssets $assets): View
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $assets->canManage($actor), 403);

        return view('submissions.signing-settings', ['assets' => $assets->current($actor)]);
    }

    public function store(SaveSigningAssetsRequest $request, SaveSigningAssetsAction $action): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        try {
            $action->execute($actor, $request->validated());
        } catch (ValidationException $exception) {
            throw $exception->redirectTo(route('signing-settings.index'));
        }

        return to_route('signing-settings.index')->with('status', 'Tanda tangan dan stempel tersimpan.');
    }

    public function image(Request $request, SigningAsset $asset, SigningAssets $assets): BinaryFileResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $assets->canManage($actor) && $asset->getAttribute('user_id') === $actor->id && $asset->getAttribute('is_current'), 403);

        return response()->file($assets->path($asset), ['Content-Type' => $asset->getAttribute('mime_type'), 'Content-Disposition' => 'inline',
            'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store', 'Referrer-Policy' => 'no-referrer', 'X-Robots-Tag' => 'noindex, nofollow']);
    }
}
