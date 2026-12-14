@if(in_array($role ?? app(\App\Services\Achievements\AchievementAccess::class)->role(auth()->user()), ['admin', 'pmb'], true))
@if($record->trashed())
<details class="ach-recovery"><summary>Pulihkan Prestasi</summary>
<form method="POST" action="{{ route('achievements.removal', [$record, 'recover']) }}" class="ach-settings-form">@csrf
<input type="hidden" name="revision" value="{{ $record->revision }}">
<p>Status terakhir dipertahankan; poin diperiksa kembali. Bukti lama tetap tersimpan.</p>
<label>Alasan pemulihan<textarea name="reason" rows="2" maxlength="2000" required></textarea></label>
<label class="ach-check"><input name="confirmed" type="checkbox" value="1" required>Saya mengonfirmasi pemulihan prestasi ini.</label>
<button class="ach-button" type="submit">Pulihkan Prestasi</button></form></details>
@else
<button class="ach-delete-trigger" type="button" data-ach-delete-open="ach-delete-{{ $record->id }}"><flux:icon.trash class="size-4"/> Hapus Prestasi</button>
<dialog id="ach-delete-{{ $record->id }}" class="ach-delete-dialog" aria-labelledby="ach-delete-title-{{ $record->id }}">
<h2 id="ach-delete-title-{{ $record->id }}">Yakin ingin menghapus prestasi ini?</h2>
<dl><dt>Kompetisi</dt><dd>{{ $record->competition }}</dd><dt>Peserta / pemilik</dt><dd>{{ $record->participants->pluck('name')->implode(', ') }}</dd><dt>Status terakhir</dt><dd>{{ $record->status === 'VERIFIED' ? 'Terverifikasi' : ($record->correction_required ? 'Perlu Perbaikan' : 'Belum Diverifikasi') }}</dd></dl>
<p>Poin dan leaderboard akan diperbarui. Bukti privat dan riwayat dipertahankan untuk pemulihan.</p>
<form method="POST" action="{{ route('achievements.removal', [$record, 'delete']) }}" class="ach-settings-form">@csrf
<input type="hidden" name="revision" value="{{ $record->revision }}"><input type="hidden" name="confirmed" value="1">
<label>Alasan penghapusan{{ $record->status === 'VERIFIED' ? ' (wajib)' : ' (opsional)' }}<textarea name="reason" rows="2" maxlength="2000" @required($record->status === 'VERIFIED')></textarea></label>
<div class="ach-actions"><button class="ach-button" type="button" data-ach-delete-close>Batal</button><button class="ach-button ach-danger" type="submit">Ya, Hapus Prestasi</button></div>
</form></dialog>
@endif
@endif
