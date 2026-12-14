<section class="dashboard-page account-workspace mx-auto max-w-6xl" data-account-settings>
    @include('partials.settings-heading')

    <x-settings.layout heading="Keamanan akun" subheading="Kelola cara masuk dan perlindungan akun Anda.">
        <div class="account-security-summary"><span class="account-section-icon"><flux:icon.shield-check variant="outline" /></span><div><strong>Akses pribadi Anda</strong><p>Login terakhir tercatat: {{ $this->lastLogin ?? 'Belum tersedia' }}</p></div></div>
        <section class="account-google-connection" aria-labelledby="google-connection-title">
            <div class="account-section-heading"><span class="account-section-icon"><flux:icon.link variant="outline" /></span><div><h3 id="google-connection-title">Akun Google</h3><p>{{ $this->googleConnected ? 'Terhubung' : 'Belum terhubung' }}</p></div></div>
            @if($this->googleConnected)
                <p>Identitas Google terhubung dengan akun ini. Jika belum pernah membuat kata sandi, buat melalui tautan verifikasi email.</p>
                <flux:button type="button" wire:click="sendPasswordSetup" wire:loading.attr="disabled" wire:target="sendPasswordSetup">Kirim tautan pengaturan kata sandi</flux:button>
                <flux:error name="passwordSetup" />
                @if(auth()->user()->has_local_password && !$canManageTwoFactor)<p><a href="{{ route('password.confirm') }}" class="account-security-link">Konfirmasi kata sandi untuk mengelola perlindungan tambahan</a></p>@endif
            @elseif(app(\App\Services\Integrations\GoogleOAuth::class)->configured())
                <p>Hubungkan Google dengan email yang sama melalui OAuth, konfirmasi kata sandi, dan persetujuan Anda.</p><a href="{{ route('google.connect') }}" class="account-google-button">Hubungkan akun Google</a>
            @else<p>Login Google belum dikonfigurasi oleh pengelola.</p>@endif
        </section>
        @if(auth()->user()->has_local_password)
        <section aria-labelledby="account-password-heading">
            <flux:heading level="3" id="account-password-heading">{{ __('Update password') }}</flux:heading>
            <form method="POST" wire:submit="updatePassword" class="mt-6 space-y-6">
                <x-account-input
                    id="account-current-password"
                    wire:model="current_password"
                    label="Kata sandi saat ini"
                    type="password"
                    required label:badge="Wajib"
                    autocomplete="current-password"
                    viewable
                />
                <x-account-input
                    id="account-new-password"
                    wire:model="password"
                    label="Kata sandi baru"
                    type="password"
                    required label:badge="Wajib"
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />
                <x-account-input
                    id="account-password-confirmation"
                    wire:model="password_confirmation"
                    label="Ulangi kata sandi baru"
                    type="password"
                    required label:badge="Wajib"
                    autocomplete="new-password"
                    passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                    viewable
                />

                <div class="account-actions">
                    <flux:button variant="primary" type="submit" data-test="update-password-button">Simpan kata sandi</flux:button>
                </div>
            </form>
        </section>
        @else
            <section class="account-password-setup"><flux:heading level="3">Buat kata sandi</flux:heading><p>Akun ini dibuat melalui Google. Kata sandi lama tidak diperlukan. Gunakan tautan email di atas untuk mengisi kata sandi baru dan konfirmasinya secara aman.</p></section>
        @endif

        @if ($canManageTwoFactor)
            <section class="account-security-section">
                <flux:heading level="3">{{ __('Two-factor authentication') }}</flux:heading>
                <flux:subheading>Tambahkan verifikasi dari aplikasi autentikator saat masuk.</flux:subheading>

                <div class="flex flex-col w-full mx-auto space-y-6 text-sm" wire:cloak>
                    @if ($twoFactorEnabled)
                        <div class="space-y-4">
                            <flux:text>
                                Verifikasi dua langkah aktif. Gunakan kode dari aplikasi autentikator saat masuk.
                            </flux:text>

                            <div class="flex justify-start">
                                <flux:button
                                    variant="danger"
                                    wire:click="disable"
                                >
                                    Nonaktifkan 2FA
                                </flux:button>
                            </div>

                            <livewire:settings.two-factor.recovery-codes :$requiresConfirmation />
                        </div>
                    @else
                        <div class="space-y-4">
                            <flux:text variant="subtle">
                                Setelah diaktifkan, akun memerlukan kode dari aplikasi autentikator saat masuk. Simpan kode pemulihan di tempat yang aman.
                            </flux:text>

                            <flux:button
                                variant="primary"
                                wire:click="enable"
                            >
                                {{ __('Enable 2FA') }}
                            </flux:button>
                        </div>
                    @endif
                </div>
            </section>
        @endif

        @if ($canManageTwoFactor)
            <flux:modal
                name="two-factor-setup-modal"
                class="w-full max-w-md"
                @close="closeModal"
                wire:model="showModal"
            >
                <div class="space-y-6">
                    <div class="flex flex-col items-center space-y-4">
                        <div class="space-y-2 text-center">
                            <flux:heading size="lg">{{ $this->modalConfig['title'] }}</flux:heading>
                            <flux:text>{{ $this->modalConfig['description'] }}</flux:text>
                        </div>
                    </div>

                    @if ($showVerificationStep)
                        <div class="space-y-6">
                            <div
                                class="flex flex-col items-center space-y-3 justify-center"
                                x-data
                                x-init="$nextTick(() => $el.querySelector('input')?.focus())"
                            >
                                <flux:otp
                                    name="code"
                                    wire:model="code"
                                    length="6"
                                    label="Kode autentikasi"
                                    class="mx-auto"
                                />
                            </div>

                            <div class="flex items-center space-x-3">
                                <flux:button
                                    variant="outline"
                                    class="flex-1"
                                    wire:click="resetVerification"
                                >
                                    {{ __('Back') }}
                                </flux:button>

                                <flux:button
                                    variant="primary"
                                    class="flex-1"
                                    wire:click="confirmTwoFactor"
                                    x-bind:disabled="$wire.code.length < 6"
                                >
                                    {{ __('Confirm') }}
                                </flux:button>
                            </div>
                        </div>
                    @else
                        @error('setupData')
                            <flux:callout variant="danger" icon="x-circle" heading="{{ $message }}"/>
                        @enderror

                        <div class="flex justify-center">
                            <div class="account-qr relative w-full max-w-64 overflow-hidden border rounded-lg border-stone-200 dark:border-stone-700 aspect-square">
                                @empty($qrCodeSvg)
                                    <div class="absolute inset-0 flex items-center justify-center bg-white dark:bg-stone-700 animate-pulse">
                                        <flux:icon.loading/>
                                    </div>
                                @else
                                <div x-data class="flex items-center justify-center h-full p-4">
                                    <div
                                        class="bg-white p-3 rounded"
                                    >
                                            {!! $qrCodeSvg !!}
                                        </div>
                                    </div>
                                @endempty
                            </div>
                        </div>

                        <div>
                            <flux:button
                                :disabled="$errors->has('setupData')"
                                variant="primary"
                                class="w-full"
                                wire:click="showVerificationIfNecessary"
                            >
                                {{ $this->modalConfig['buttonText'] }}
                            </flux:button>
                        </div>

                        <div class="space-y-4">
                            <div class="relative flex items-center justify-center w-full">
                                <div class="absolute inset-0 w-full h-px top-1/2 bg-stone-200 dark:bg-stone-600"></div>
                                <span class="relative px-2 text-sm bg-white dark:bg-stone-800 text-stone-600 dark:text-stone-400">
                                    {{ __('or, enter the code manually') }}
                                </span>
                            </div>

                            <div
                                class="flex items-center space-x-2"
                                x-data="{
                                    copied: false,
                                    async copy() {
                                        try {
                                            await navigator.clipboard.writeText('{{ $manualSetupKey }}');
                                            this.copied = true;
                                            setTimeout(() => this.copied = false, 1500);
                                        } catch (e) {
                                            console.warn('Could not copy to clipboard');
                                        }
                                    }
                                }"
                            >
                                <div class="flex items-stretch w-full border rounded-lg dark:border-stone-700">
                                    @empty($manualSetupKey)
                                        <div class="flex items-center justify-center w-full p-3 bg-stone-100 dark:bg-stone-700">
                                            <flux:icon.loading variant="mini"/>
                                        </div>
                                    @else
                                        <input
                                            type="text"
                                            readonly aria-label="Kunci pengaturan autentikator"
                                            value="{{ $manualSetupKey }}"
                                            class="w-full p-3 bg-transparent outline-none text-stone-900 dark:text-stone-100"
                                        />

                                        <button type="button" aria-label="Salin kunci pengaturan autentikator"
                                            @click="copy()"
                                            class="px-3 transition-colors border-l cursor-pointer border-stone-200 dark:border-stone-600"
                                        >
                                            <flux:icon.document-duplicate x-show="!copied" variant="outline"></flux:icon>
                                            <flux:icon.check
                                                x-show="copied"
                                                variant="solid"
                                                class="text-green-500"
                                            ></flux:icon>
                                        </button>
                                    @endempty
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </flux:modal>
        @endif

        @if ($canManagePasskeys)
            <section class="account-security-section">
                <flux:heading level="3">{{ __('Passkeys') }}</flux:heading>
                <flux:subheading>Kelola passkey untuk masuk melalui perangkat yang mendukung.</flux:subheading>

                <div class="mt-6 flex flex-col w-full mx-auto space-y-6 text-sm" wire:cloak>
                    <div class="border rounded-lg border-zinc-200 dark:border-zinc-700 overflow-hidden">
                        @forelse ($passkeys as $passkey)
                            <div class="account-passkey-row {{ ! $loop->last ? 'border-b border-zinc-200 dark:border-zinc-700' : '' }}">
                                <div class="flex items-center gap-4">
                                    <div class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                        <flux:icon.key class="size-5 text-zinc-500 dark:text-zinc-400" />
                                    </div>
                                    <div class="space-y-1">
                                        <div class="flex flex-wrap items-center gap-2.5">
                                            <p class="font-medium tracking-tight">{{ $passkey['name'] }}</p>
                                            @if ($passkey['authenticator'])
                                                <flux:badge size="sm">{{ $passkey['authenticator'] }}</flux:badge>
                                            @endif
                                        </div>
                                        <p class="text-zinc-500 dark:text-zinc-400 text-xs">
                                            {{ __('Added :time', ['time' => $passkey['created_at_diff']]) }}
                                            @if ($passkey['last_used_at_diff'])
                                                <span class="opacity-50 mx-1">/</span>
                                                {{ __('Last used :time', ['time' => $passkey['last_used_at_diff']]) }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <flux:button
                                    variant="ghost"
                                    size="sm"
                                    icon="trash"
                                    icon:variant="outline"
                                    wire:click="confirmDelete({{ $passkey['id'] }})"
                                    aria-label="Hapus passkey {{ $passkey['name'] }}"
                                    class="text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50"
                                />
                            </div>
                        @empty
                            <div class="p-8 text-center">
                                <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
                                    <flux:icon.key class="size-7 text-zinc-400 dark:text-zinc-500" />
                                </div>
                                <p class="font-medium">{{ __('No passkeys yet') }}</p>
                                <flux:text class="mt-1">Daftarkan passkey melalui perangkat yang mendukung.</flux:text>
                            </div>
                        @endforelse
                    </div>

                    <x-passkey-registration />
                </div>
            </section>
        @endif
    </x-settings.layout>

    <flux:modal
        name="delete-passkey-modal"
        class="w-full max-w-md"
        @close="closeDeleteModal"
        wire:model="showDeleteModal"
    >
        <div class="space-y-6">
            <div class="space-y-2">
                <flux:heading size="lg">{{ __('Remove passkey') }}</flux:heading>
                <flux:text>
                    {{ __('Are you sure you want to remove the passkey ":name"? You will no longer be able to use it to sign in.', ['name' => $deletingPasskeyName]) }}
                </flux:text>
            </div>

            <div class="flex gap-3 justify-end">
                <flux:button
                    variant="outline"
                    wire:click="closeDeleteModal"
                >
                    {{ __('Cancel') }}
                </flux:button>
                <flux:button
                    variant="danger"
                    wire:click="deletePasskey"
                >
                    {{ __('Remove passkey') }}
                </flux:button>
            </div>
        </div>
    </flux:modal>
</section>
