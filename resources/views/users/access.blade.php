<x-layouts::app title="Hak Akses per Role">
<div class="dashboard-page av3-page mx-auto max-w-7xl space-y-6">
    <header class="v4-intro"><div><p class="av3-eyebrow">Empat role resmi</p><x-dashboard-heading>Hak Akses per Role</x-dashboard-heading><p class="av3-muted mt-2">Periksa kemampuan setiap role. Permission adalah izin awal; policy, bagian, kepemilikan, kerahasiaan dan tahap workflow tetap menentukan akses akhir.</p></div><x-management-illustration /></header>
    @include('users.navigation') @include('service-master.feedback')
    <p class="av3-notice">Perubahan berlaku untuk seluruh akun dengan role terkait. Izin sensitif ditandai “Penting”. Mengubah permission memerlukan izin mengelola pengguna dan pengaturan sistem, serta konfirmasi dan audit. Tidak ada izin yang diberikan otomatis.</p>
    <div class="av3-role-grid">
    @foreach($roles as $role)
    <section class="av3-panel v4-role-card"><header><span class="v4-service-icon"><flux:icon.shield-check class="size-6" /></span><h2>{{ str_replace('_', ' ', ucfirst($role->name)) }}</h2><p class="av3-muted">{{ $role->permissions->count() }} izin tersimpan</p></header>
        <form class="av3-form" method="POST" action="{{ route('users.permissions', $role->name) }}" data-confirm-message="Ubah hak akses role {{ str_replace('_', ' ', $role->name) }} untuk seluruh akun terkait? Lingkup policy tetap berlaku." data-confirm-danger>@csrf @method('PUT')
        @foreach($groups as $group => $permissions)
            <fieldset class="v4-permission-group"><legend>{{ $group }}</legend>
                @foreach($permissions as $permission)<label><input type="checkbox" name="permissions[]" value="{{ $permission['name'] }}" @checked($role->permissions->contains('name', $permission['name'])) @disabled(!auth()->user()->can('manage-settings'))><span>{{ $permission['label'] }}@if($permission['important'])<small>Penting</small>@endif</span></label>@endforeach
            </fieldset>
        @endforeach
        @if(auth()->user()->can('manage-settings'))<label class="av3-confirm"><input type="checkbox" name="confirm_change" value="1" required>Saya memahami dampaknya pada seluruh akun dengan role ini.</label><button type="submit" class="av3-button">Simpan hak akses</button>@else<p class="av3-muted">Tampilan baca saja. Izin pengaturan sistem diperlukan untuk mengubah hak akses.</p>@endif
        </form>
    </section>
    @endforeach
    </div>
</div></x-layouts::app>
