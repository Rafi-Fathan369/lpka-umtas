@if(!isset($signingAssets['signature']))
    <section id="document-signature"><h2>Tanda tangan & stempel</h2><p>Atur gambar sekali di Pengaturan Akun sebelum menandatangani PDF.</p><a class="av3-button" href="{{ route('signing-settings.index') }}">Atur tanda tangan</a></section>
@else
<form id="document-signature" method="POST" action="{{ route('submissions.document-review.endorse', [$submission, $file]) }}" data-pdf-endorse-form>
    @csrf
    <h2>Tanda tangan & stempel</h2>
    <p class="av3-muted">Gambar dari pengaturan Anda. Pilih alat posisi, lalu seret pada PDF.</p>
    <input type="hidden" name="request_key" value="{{ \Illuminate\Support\Str::uuid() }}"><input type="hidden" name="expected_sha256" value="{{ $digest }}">
    @foreach(['signature'=>'Tanda tangan', 'stamp'=>'Stempel'] as $kind=>$label)
        @if(isset($signingAssets[$kind]))
            <div class="saved-signing-image" data-saved-endorsement-image="{{ $kind }}" data-source="{{ route('signing-settings.image', $signingAssets[$kind]) }}">
                <span>{{ $label }}</span><img data-endorsement-preview="{{ $kind }}" alt="{{ $label }} tersimpan" hidden>
                <input type="hidden" name="{{ $kind }}_asset_id" value="{{ $signingAssets[$kind]->id }}" data-endorsement-asset="{{ $kind }}">
            </div>
            @foreach(['page','x','y','w','h'] as $coordinate)<input type="hidden" name="{{ $kind }}_{{ $coordinate }}" data-endorsement-position="{{ $kind }}-{{ $coordinate }}">@endforeach
        @endif
    @endforeach
    @if(isset($signingAssets['stamp']))<label class="document-confirm"><input type="checkbox" data-pdf-use-stamp checked> Gunakan stempel</label>@endif
    <a class="av3-link" href="{{ route('signing-settings.index') }}">Ganti gambar di Pengaturan</a>
    <label class="document-confirm"><input type="checkbox" name="confirmed" value="1" required> Saya berwenang dan sudah memeriksa posisi pada pratinjau.</label>
    <p class="av3-muted">Gambar tanda tangan, bukan tanda tangan elektronik tersertifikasi.</p>
    <p data-pdf-submit-status role="status" tabindex="-1" hidden></p>
    <button type="submit" class="av3-button" data-endorsement-save disabled>Simpan salinan bertanda tangan</button>
</form>
@endif
