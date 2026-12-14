@if(app(\App\Services\Integrations\GoogleOAuth::class)->configured())
    <div class="auth-google">
        @error('google')<p class="auth-google-error" role="alert">{{ $message }}</p>@enderror
        <a class="account-google-button" href="{{ route('google.redirect') }}" data-google-login>
            <svg width="20" height="20" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <path fill="#4285F4" d="M43.6 24.5c0-1.4-.1-2.8-.4-4.1H24v7.8h11a9.4 9.4 0 0 1-4.1 6.2v5.1h6.6c3.8-3.5 6.1-8.7 6.1-15z"/>
                <path fill="#34A853" d="M24 44c5.5 0 10.1-1.8 13.5-4.5l-6.6-5.1c-1.8 1.2-4.1 1.9-6.9 1.9-5.3 0-9.8-3.6-11.4-8.4H5.8v5.3A20.4 20.4 0 0 0 24 44z"/>
                <path fill="#FBBC05" d="M12.6 27.9a12.2 12.2 0 0 1 0-7.8v-5.3H5.8a20 20 0 0 0 0 18.4z"/>
                <path fill="#EA4335" d="M24 11.7c3 0 5.7 1 7.8 3l5.8-5.8A19.5 19.5 0 0 0 24 4 20.4 20.4 0 0 0 5.8 14.8l6.8 5.3A12.1 12.1 0 0 1 24 11.7z"/>
            </svg>
            <span>Masuk dengan Google</span>
        </a>
        <p>Akun baru didaftarkan sebagai mahasiswa.</p>
        <div class="auth-google-divider"><span>atau gunakan akun LPKA</span></div>
    </div>
@else
    @error('google')<p class="auth-google-error" role="alert">{{ $message }}</p>@enderror
@endif
