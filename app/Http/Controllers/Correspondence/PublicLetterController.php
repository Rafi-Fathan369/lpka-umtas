<?php

namespace App\Http\Controllers\Correspondence;

use App\Actions\Correspondence\ReceiveLetterAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Correspondence\ReceiveLetterRequest;
use App\Http\Requests\Correspondence\TrackLetterRequest;
use App\Models\Ormawa;
use App\Models\Submission;
use App\Services\Correspondence\CorrespondenceIntake;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class PublicLetterController extends Controller
{
    public function create(CorrespondenceIntake $intake): View
    {
        $service = $intake->service();
        $requirement = $service?->requirements()->first();

        return view('public.letter-form', ['available' => $service !== null, 'maxFileBytes' => (float) ($requirement?->getAttribute('max_size_mb') ?? 20) * 1024 * 1024, 'ormawas' => Ormawa::active()->ordered()->get(['id', 'name'])]);
    }

    public function store(ReceiveLetterRequest $request, ReceiveLetterAction $action): RedirectResponse
    {
        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);
        try {
            $receipt = $action->execute($request->validated(), $file);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            Log::warning('LETTER_INTAKE_FAILED', ['exception_type' => class_basename($exception)]);

            return back()->withInput($request->except(['file', '_token', 'receipt_secret']))->withErrors(['file' => 'Surat belum berhasil dikirim. Silakan coba kembali atau hubungi LPKA.']);
        }

        return to_route('public.letter-receipt')->with('letter_receipt', $receipt->toArray());
    }

    public function receipt(Request $request): View
    {
        abort_unless(is_array($request->session()->get('letter_receipt')), 404);

        return view('public.letter-receipt', ['receipt' => $request->session()->get('letter_receipt')]);
    }

    public function tracking(): View
    {
        return view('public.letter-tracking', ['result' => null]);
    }

    public function track(TrackLetterRequest $request): View|RedirectResponse
    {
        $root = Submission::where('form_profile', 'CORRESPONDENCE')->where('tracking_code', $request->validated('tracking_code'))->with('letterDetail')->first();
        $hash = $root?->letterDetail?->getAttribute('tracking_secret_hash') ?? str_repeat('0', 64);
        if (! hash_equals($hash, hash('sha256', $request->string('receipt_secret')->toString())) || ! $root?->letterDetail) {
            return back()->withErrors(['tracking_code' => 'Kode atau kunci tanda terima tidak valid.']);
        }

        return view('public.letter-tracking', ['result' => ['tracking_code' => $root->tracking_code, 'received_at' => $root->getAttribute('submitted_at'), 'status' => $root->letterDetail->publicStatus()]]);
    }
}
