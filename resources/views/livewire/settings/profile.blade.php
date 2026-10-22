<section class="dashboard-page account-workspace mx-auto max-w-6xl" data-account-settings>
    @include('partials.settings-heading')
    <x-auth-session-status :status="session('status')" />
    @error('google')<p role="alert" class="account-feedback">{{ $message }}</p>@enderror
    <x-settings.layout heading="Profil saya" subheading="Identitas dan kontak yang digunakan dalam layanan LPKA.">
        <div class="profile-overview">
            <div class="profile-identity">
                <div class="profile-avatar" wire:loading.class="profile-avatar-loading" wire:target="photo,savePhoto,removePhoto">
                    @if($photo && !$errors->has('photo'))
                        <img src="{{ $photo->temporaryUrl() }}" alt="Preview foto baru" width="104" height="104" />
                    @elseif(auth()->user()->avatar_path)
                        <img src="{{ route('profile.photo', ['v' => hash('sha256', auth()->user()->avatar_path)]) }}" alt="Foto profil Anda" width="104" height="104" />
                    @else
                        <span aria-label="Avatar inisial">{{ auth()->user()->initials() }}</span>
                    @endif
                </div>
                <div class="profile-identity-text">
                    <span class="account-eyebrow">AKUN LPKA UMTAS</span>
                    <h2>{{ auth()->user()->name }}</h2>
                    <p>{{ auth()->user()->getRoleNames()->map(fn($role) => ['mahasiswa' => 'Mahasiswa', 'super_admin' => 'Super Admin', 'kepala_bagian' => 'Kepala Bagian', 'kepala_lpka' => 'Kepala LPKA'][$role] ?? $role)->implode(' · ') ?: 'Pengguna' }}</p>
                    @if(auth()->user()->division)<p>{{ auth()->user()->division->name }}</p>@endif
                </div>
            </div>
            <div class="profile-completion">
                <div><strong>{{ $this->completion }}%</strong><span>Profil lengkap</span></div>
                <progress value="{{ $this->completion }}" max="100" aria-label="Kelengkapan profil">{{ $this->completion }}%</progress>
                @if($this->missingFields)<p>Lengkapi: {{ implode(', ', $this->missingFields) }}.</p>@else<p>Identitas Anda siap digunakan.</p>@endif
            </div>
        </div>
        <form wire:submit="savePhoto" class="profile-photo-tools" enctype="multipart/form-data">
            <div class="account-field">
                <label for="profile-photo" class="account-label">{{ auth()->user()->avatar_path ? 'Ganti foto profil' : 'Unggah foto profil' }} <span class="account-required">Opsional</span></label>
                <input id="profile-photo" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" aria-describedby="profile-photo-help profile-photo-error" />
                <p id="profile-photo-help" class="account-description">JPG, PNG, atau WebP. Maksimal 2 MB; 4096 × 4096 piksel.</p>
                <flux:error name="photo" id="profile-photo-error" />
            </div>
            <div class="account-actions">
                @if($photo)<flux:button type="submit" variant="primary" wire:loading.attr="disabled" wire:target="photo,savePhoto">Simpan foto</flux:button><flux:button type="button" wire:click="$set('photo', null)">Batal</flux:button>@endif
                @if(auth()->user()->avatar_path)<flux:button type="button" variant="ghost" wire:click="removePhoto" wire:confirm="Hapus foto profil Anda?" wire:loading.attr="disabled">Hapus foto</flux:button>@endif
            </div>
            <p wire:loading wire:target="photo,savePhoto,removePhoto" class="account-description" role="status">Memproses foto…</p>
        </form>
        <form wire:submit="updateProfileInformation" class="profile-form">
            @error('account')<p role="alert" class="account-error">{{ $message }}</p>@enderror
            <section class="profile-form-section" aria-labelledby="profile-contact-heading">
                <div class="account-section-heading"><span class="account-section-icon"><flux:icon.user variant="outline" /></span><div><h3 id="profile-contact-heading">Identitas & kontak</h3><p>Kontak pribadi untuk layanan dan keamanan akun.</p></div></div>
                <div class="profile-fields-grid">
                    <x-account-input id="profile-name" wire:model="name" label="Nama lengkap" type="text" required maxlength="255" autocomplete="name" />
                    <x-account-input id="profile-phone" wire:model="phone" label="Nomor WhatsApp" type="tel" required maxlength="20" autocomplete="tel" placeholder="081234567890" />
                    <div class="profile-full-width">
                        <x-account-input id="profile-email" wire:model="email" label="Email" type="email" required maxlength="255" autocomplete="email" description="Perubahan email memerlukan verifikasi ulang. Penautan Google tetap mengikuti identitas Google yang sudah disetujui." />
                        @if ($this->hasUnverifiedEmail)<div class="profile-verification"><span>Email belum diverifikasi.</span><flux:button type="button" variant="outline" wire:click="resendVerificationNotification" wire:loading.attr="disabled">Kirim ulang verifikasi</flux:button></div>@endif
                    </div>
                </div>
            </section>
            @if(auth()->user()->hasRole('mahasiswa'))
                <section class="profile-form-section" aria-labelledby="profile-academic-heading">
                    <div class="account-section-heading"><span class="account-section-icon"><flux:icon.academic-cap variant="outline" /></span><div><h3 id="profile-academic-heading">Data mahasiswa</h3><p>Gunakan data sesuai identitas akademik Anda.</p></div></div>
                    <div class="profile-fields-grid">
                        <x-account-input id="profile-nim" wire:model="nim" label="NIM" type="text" required maxlength="50" autocomplete="off" />
                        <x-account-input id="profile-entry-year" wire:model="entry_year" label="Tahun angkatan" type="number" required min="1900" :max="now('Asia/Jakarta')->year" autocomplete="off" />
                        <x-account-input id="profile-study-program" wire:model="study_program" label="Program Studi" type="text" required maxlength="150" autocomplete="off" description="Isi nama Program Studi sesuai data akademik Anda." />
                        <x-account-input id="profile-faculty" wire:model="faculty" label="Fakultas" type="text" maxlength="150" autocomplete="off" />
                        <div class="account-field profile-full-width"><label for="profile-ormawa" class="account-label">Organisasi Mahasiswa <span class="account-required">Opsional</span></label><flux:select id="profile-ormawa" wire:model="ormawa_id" aria-describedby="profile-ormawa-error"><option value="">Tidak memilih organisasi</option>@foreach($this->organizations as $organization)<option value="{{ $organization->id }}">{{ $organization->name }}{{ $organization->is_active ? '' : ' (nonaktif)' }}</option>@endforeach</flux:select><flux:error name="ormawa_id" id="profile-ormawa-error" /></div>
                    </div>
                </section>
            @else
                <div class="profile-role-note"><flux:icon.shield-check variant="outline" /><p>Jabatan dan bagian dikelola oleh administrator berwenang melalui Manajemen Pengguna & Hak Akses.</p></div>
            @endif
            <div class="profile-save-bar"><p>Foto opsional dan tidak memengaruhi kelengkapan profil.</p><flux:button variant="primary" type="submit" wire:loading.attr="disabled" wire:target="updateProfileInformation"><span wire:loading.remove wire:target="updateProfileInformation">Simpan perubahan</span><span wire:loading wire:target="updateProfileInformation">Menyimpan…</span></flux:button></div>
        </form>
        @if ($this->showDeleteUser)<livewire:settings.delete-user-form />@endif
    </x-settings.layout>
</section>
