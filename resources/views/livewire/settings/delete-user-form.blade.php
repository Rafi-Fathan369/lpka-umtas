<section class="account-security-section space-y-6" aria-labelledby="account-deletion-heading">
    <div class="relative mb-5">
        <flux:heading level="3" id="account-deletion-heading">Hapus akun</flux:heading>
        <flux:subheading>Tindakan ini memerlukan konfirmasi kata sandi. Pastikan Anda memahami dampaknya sebelum melanjutkan.</flux:subheading>
    </div>

    <flux:modal.trigger name="confirm-user-deletion">
        <flux:button variant="danger" x-data="" x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')">
            Hapus akun
        </flux:button>
    </flux:modal.trigger>

    <flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
        <form method="POST" wire:submit="deleteUser" class="space-y-6">
            <div>
                <flux:heading level="2" size="lg">Konfirmasi penghapusan akun</flux:heading>

                <flux:subheading>
                    {{ __('Once your account is deleted, all of its resources and data will be permanently deleted. Please enter your password to confirm you would like to permanently delete your account.') }}
                </flux:subheading>
            </div>

            <x-account-input id="delete-account-password" wire:model="password" label="Kata sandi" type="password" autocomplete="current-password" viewable />

            <div class="account-actions justify-end">
                <flux:modal.close>
                    <flux:button variant="filled">Batal</flux:button>
                </flux:modal.close>

                <flux:button variant="danger" type="submit">Hapus akun</flux:button>
            </div>
        </form>
    </flux:modal>
</section>
