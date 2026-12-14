<section class="av3-panel v4-danger-zone" aria-labelledby="delete-account-title"><h2 id="delete-account-title">Penghapusan akun</h2><p class="av3-muted mt-2">Akun yang mempunyai pengajuan, keputusan, unggahan, audit aktivitas atau relasi historis akan dihapus dengan soft delete. Identitas pada riwayat, dokumen dan audit tetap dipertahankan. Akun yang benar-benar belum digunakan dapat dihapus permanen. Super Admin terakhir tetap dilindungi.</p>
    <details class="v4-danger-disclosure"><summary>HAPUS AKUN</summary><div><p>Akun yang dipilih: <strong>{{ $subject->name }}</strong> ({{ $subject->email }}). Akses dan sesi akun akan dihentikan.</p>
    <form class="av3-form" method="POST" action="{{ route('users.destroy', $subject) }}" data-confirm-message="Hapus akun {{ $subject->name }}? Jika memiliki riwayat, akun dihapus dengan soft delete dan seluruh data historis dipertahankan." data-confirm-danger>@csrf @method('DELETE')
        <flux:input name="confirm_name" label="Ketik nama lengkap akun untuk mengonfirmasi" :value="old('confirm_name')" required autocomplete="off" />
        <label class="av3-confirm"><input name="confirm_change" type="checkbox" value="1" required>Saya memahami dampak penghapusan akun dengan retensi akun {{ $subject->name }}.</label>
        <button class="av3-button v4-button-danger" type="submit">HAPUS AKUN</button>
    </form></div></details>
</section>
