<x-layouts::auth title="Verifikasi dua langkah">
    <div class="flex flex-col gap-6">
        <x-auth-header title="Verifikasi dua langkah" description="Lengkapi verifikasi untuk melanjutkan akses akun Anda." />
        <div
            class="relative w-full h-auto"
            x-cloak
            x-data="{
                showRecoveryInput: @js($errors->has('recovery_code')),
                code: '',
                recovery_code: '',
                focusOtp() {
                    this.$nextTick(() => this.$refs.otp?.querySelector('input')?.focus());
                },
                init() {
                    if (! this.showRecoveryInput) {
                        this.focusOtp();
                    }
                },
                toggleInput() {
                    this.showRecoveryInput = !this.showRecoveryInput;

                    this.code = '';
                    this.recovery_code = '';

                    $nextTick(() => {
                        this.showRecoveryInput
                            ? this.$refs.recovery_code?.focus()
                            : this.focusOtp();
                    });
                },
            }"
        >
            <div x-show="!showRecoveryInput">
                <h2 class="auth-subtitle">Kode autentikasi</h2>
                <p class="auth-meta">Masukkan enam digit kode dari aplikasi autentikator Anda.</p>
            </div>

            <div x-show="showRecoveryInput">
                <h2 class="auth-subtitle">Kode pemulihan</h2>
                <p class="auth-meta">Gunakan salah satu kode pemulihan yang telah Anda simpan.</p>
            </div>

            <form method="POST" action="{{ route('two-factor.login.store') }}" class="auth-form mt-5">
                @csrf

                <div class="space-y-5 text-center">
                    <div x-show="!showRecoveryInput">
                        <div class="flex items-center justify-center my-5" x-ref="otp">
                            <flux:otp
                                x-model="code"
                                length="6"
                                name="code"
                                label="Kode autentikasi"
                                class="mx-auto"
                             />
                        </div>
                    </div>

                    <div id="auth-recovery-input" x-show="showRecoveryInput">
                        <div class="my-5">
                            <x-account-input
                                id="challenge-recovery-code"
                                label="Kode pemulihan"
                                type="text"
                                name="recovery_code"
                                x-ref="recovery_code"
                                x-bind:required="showRecoveryInput"
                                autocomplete="one-time-code"
                                x-model="recovery_code"
                            />
                        </div>

                    </div>

                    <flux:button
                        variant="primary"
                        type="submit"
                        class="w-full"
                    >
                        Lanjutkan
                    </flux:button>
                </div>

                <button type="button" class="auth-mode-toggle" @click="toggleInput()" aria-controls="auth-recovery-input" x-bind:aria-expanded="showRecoveryInput">
                    <span x-show="!showRecoveryInput">Gunakan kode pemulihan</span>
                    <span x-show="showRecoveryInput">Gunakan kode autentikasi</span>
                </button>
            </form>
        </div>
    </div>
</x-layouts::auth>
