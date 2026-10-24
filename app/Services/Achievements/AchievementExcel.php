<?php

namespace App\Services\Achievements;

use App\Models\Achievement;
use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class AchievementExcel
{
    /** @param array<string, mixed> $filters */
    public function download(User $actor, array $filters): BinaryFileResponse
    {
        Gate::forUser($actor)->authorize('report', Achievement::class);
        $path = tempnam(sys_get_temp_dir(), 'lpka-achievement-');
        if ($path === false) {
            throw new \RuntimeException('Ekspor tidak dapat disiapkan.');
        }
        $sheet = tmpfile();
        $zip = new ZipArchive;
        $opened = false;
        try {
            if ($sheet === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Ekspor tidak dapat disiapkan.');
            }
            $opened = true;
            $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
            $zip->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
            $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Rekap Prestasi" sheetId="1" r:id="rId1"/></sheets></workbook>');
            $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
            fwrite($sheet, '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews><sheetData>');
            $number = 1;
            fwrite($sheet, $this->row($number++, ['ID', 'Kompetisi', 'Cabang', 'Penyelenggara', 'Tahun', 'Tanggal', 'Level', 'Kategori', 'Peringkat', 'Kepesertaan', 'Bentuk', 'Jumlah PT', 'NIM', 'Nama', 'Program Studi', 'Dosen', 'NIDN/NUPTK', 'Surat Tugas', 'Verifikasi', 'Pelaporan', 'URL Kompetisi', 'Sertifikat', 'Foto UPP', 'Undangan', 'Detail Bukti Privat', 'Penginput', 'Sumber', 'Tanggal Sertifikat', 'Capaian Asli', 'Tahun Ajaran', 'Poin Internal LPKA per Anggota (bukan skor SIMKATMAWA)']));
            foreach (app(AchievementQuery::class)->withPoints(app(AchievementQuery::class)->records($actor, $filters))->with(['participants', 'advisers', 'level', 'category', 'rank', 'participation', 'format', 'entrant', 'academicYear'])->orderBy('id')->lazyById(100) as $record) {
                fwrite($sheet, $this->row($number++, [$record->id, $record->competition, $record->field, $record->organizer, $record->year, $record->activity_date?->format('Y-m-d'), $record->level->name, $record->category->name, $record->rank->name, $record->participation->name, $record->format->name, $record->getAttribute('university_count'), $record->participants->pluck('nim')->implode('; '), $record->participants->pluck('name')->implode('; '), $record->participants->pluck('study_program')->implode('; '), $record->advisers->pluck('name')->implode('; '), $record->advisers->pluck('identifier')->implode('; '), $record->advisers->pluck('assignment_url')->filter()->implode('; '), $record->status === 'VERIFIED' ? 'TERVERIFIKASI' : 'BELUM DIVERIFIKASI', $record->is_reported ? 'Sudah dilaporkan' : 'Belum dilaporkan', $record->getAttribute('competition_url'), $record->getAttribute('certificate_url'), $record->getAttribute('photo_url'), $record->getAttribute('invitation_url'), route('achievements.show', $record), $record->entrant?->name, $record->source, $record->certificate_date?->format('Y-m-d'), $record->award_subtype ?: $record->rank->name, $record->academicYear?->name, number_format(($record->getAttribute('member_points_cents') ?? 0) / 100, 2, '.', '')]));
            }
            fwrite($sheet, '</sheetData></worksheet>');
            $sheetPath = stream_get_meta_data($sheet)['uri'] ?? null;
            if (! is_string($sheetPath)) {
                throw new \RuntimeException('Ekspor tidak dapat disiapkan.');
            }
            $zip->addFile($sheetPath, 'xl/worksheets/sheet1.xml');
            $zip->close();
            $opened = false;
            app(AuditRecorder::class)->record('ACHIEVEMENT_EXPORTED', $actor);

            return response()->download($path, 'rekap-prestasi-'.($filters['year'] ?? 'semua-tahun').'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'])->deleteFileAfterSend(true);
        } catch (\Throwable $exception) {
            if ($opened) {
                $zip->close();
            }
            if (is_file($path)) {
                unlink($path);
            }
            throw $exception;
        } finally {
            if (is_resource($sheet)) {
                fclose($sheet);
            }
        }
    }

    /** @param array<mixed> $values */
    private function row(int $number, array $values): string
    {
        $xml = '<row r="'.$number.'">';
        foreach ($values as $value) {
            $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '';
            $xml .= '<c t="inlineStr"><is><t xml:space="preserve">'.htmlspecialchars(mb_substr($text, 0, 32767), ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
        }

        return $xml.'</row>';
    }
}
