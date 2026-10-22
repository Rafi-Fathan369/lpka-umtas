@php
    $whatsappSubmission = $submission;
    if (session('whatsapp_submission_id') && auth()->user()->hasRole('mahasiswa') && $submission->proposalFollowUp?->lpj_submission_id === (int)session('whatsapp_submission_id')) {
        $whatsappSubmission = $submission->proposalFollowUp->lpj;
    }
    $whatsapp = app(\App\Services\Submissions\SubmissionWhatsApp::class)->forSubmission(auth()->user(), $whatsappSubmission);
@endphp
@if($whatsapp)
    <div class="v5-whatsapp">
        @if($whatsapp['url'])<a class="av3-button v5-wa-button" href="{{ $whatsapp['url'] }}" target="_blank" rel="noopener noreferrer"><x-sidebar-icon name="external"/>{{ $whatsapp['label'] }}</a><p>Pesan hanya dikirim jika Anda menekan Kirim di WhatsApp. Pengajuan tetap sah tanpa WhatsApp.</p>
        @else<p>Nomor WhatsApp {{ auth()->user()->hasRole('super_admin') ? 'mahasiswa' : 'Admin' }} belum tersedia atau belum valid. Notifikasi website tetap berjalan.</p>@endif
    </div>
@endif
