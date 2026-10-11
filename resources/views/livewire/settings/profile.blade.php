<section class="dashboard-page mx-auto max-w-6xl">
    @include('partials.settings-heading')
    <x-settings.layout heading="Informasi profil" subheading="Perbarui nama dan email akun Anda. Perubahan email memerlukan verifikasi ulang.">
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <x-account-input id="profile-name" wire:model="name" label="Nama lengkap" type="text" required label:badge="Wajib" autofocus autocomplete="name" />
            <div>
                <x-account-input id="profile-email" wire:model="email" label="Email" type="email" required label:badge="Wajib" autocomplete="email" />
                @if ($this->hasUnverifiedEmail)
                    <div class="mt-4 space-y-3">
                        <flux:text>Email akun belum diverifikasi.</flux:text>
                        <flux:button type="button" variant="outline" wire:click="resendVerificationNotification">Kirim ulang email verifikasi</flux:button>
                    </div>
                @endif
            </div>
            <div class="account-actions">
                <flux:button variant="primary" type="submit">Simpan perubahan</flux:button>
            </div>
        </form>
        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
