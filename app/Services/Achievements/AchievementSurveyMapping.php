<?php

namespace App\Services\Achievements;

use App\Rules\SafeExternalServiceUrl;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;

class AchievementSurveyMapping
{
    public function normalized(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($value))) ?? '');
    }

    /** @return list<string> */
    public function nims(string $value): array
    {
        preg_match_all('/\bC\d{10,12}\b/i', $value, $matches);

        return array_values(array_unique(array_map(AchievementInput::nim(...), $matches[0])));
    }

    /** Only a complete, unambiguous calendar date is converted. */
    public function date(string $value): ?string
    {
        if (is_numeric($value) && (float) $value >= 1 && (float) $value <= 100000) {
            return CarbonImmutable::parse('1899-12-30')->addDays((int) (float) $value)->format('Y-m-d');
        }
        $months = ['januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4, 'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8, 'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12];
        $value = Str::lower($value);
        // A range spanning different named months is left for human completion.
        if (preg_match('/(?:'.implode('|', array_keys($months)).')\s*[-–]/u', $value)) {
            return null;
        }
        if (preg_match('/\b(\d{1,2})(?:\s*[-–]\s*\d{1,2})?\s+('.implode('|', array_keys($months)).')\s+(20\d{2})\b/u', $value, $m)
            && checkdate($months[$m[2]], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $months[$m[2]], $m[1]);
        }

        return null;
    }

    /** @param array<int, array<string, string>> $rows
     * @return list<array<string, mixed>>
     */
    public function map(array $rows): array
    {
        if (($rows[1]['C'] ?? '') !== 'NIM' || ! str_contains($rows[1]['H'] ?? '', 'Nama Kegiatan')) {
            throw new RuntimeException('Format kuesioner tidak dikenali; tidak ada data yang diimpor.');
        }
        $identities = [];
        foreach ($rows as $number => $r) {
            $nims = $this->nims($r['C'] ?? '');
            if ($number > 1 && count($nims) === 1 && filled($r['B'] ?? $r['T'] ?? '')) {
                $identities[$nims[0]] = ['name' => $r['B'] ?? $r['T'], 'study_program' => $r['D'] ?? ''];
            }
        }
        $mapped = [];
        foreach ($rows as $number => $r) {
            if ($number === 1) {
                continue;
            }
            $nims = $this->nims(($r['C'] ?? '').' '.($r['V'] ?? ''));
            if ($nims === [] || blank($r['H'] ?? '')) {
                throw new RuntimeException("NIM atau kegiatan tidak dapat dipetakan pada baris {$number}.");
            }
            $participants = [];
            foreach ($nims as $nim) {
                $name = $identities[$nim]['name'] ?? null;
                if (! $name && preg_match('/(?:^|\n)([^\n]+?)\s*\('.preg_quote($nim, '/').'\)/i', $r['V'] ?? '', $m)) {
                    $name = trim($m[1]);
                }
                if (! $name && count($nims) === 1) {
                    $name = $r['B'] ?? $r['T'] ?? $r['W'] ?? null;
                }
                $participants[] = ['nim' => $nim, 'name' => $name ?: 'Belum dicocokkan', 'study_program' => $identities[$nim]['study_program'] ?? $r['D'] ?? $r['X'] ?? 'Belum dilengkapi'];
            }
            $start = $r['I'] ?? $r['AC'] ?? '';
            $end = $r['J'] ?? $r['AD'] ?? '';
            $date = $this->date($start);
            $endDate = $this->date($end);
            $yearExplicit = preg_match('/\b(20\d{2})\b/', $start.' '.$r['H'], $m) ? (int) $m[1] : null;
            $timestamp = $this->date($r['A'] ?? '');
            $year = $date ? (int) substr($date, 0, 4) : ($yearExplicit ?? ($endDate ? (int) substr($endDate, 0, 4) : ($timestamp ? (int) substr($timestamp, 0, 4) : 2026)));
            $occasion = $endDate && (int) substr($endDate, 0, 4) <= now()->year ? substr($endDate, 0, 4) : (string) $year;
            $sorted = $nims;
            sort($sorted);
            $fingerprint = hash('sha256', implode('|', $sorted).'|'.$this->normalized($r['H']).'|'.$occasion.'|'.$this->normalized($r['O'] ?? $r['AH'] ?? ''));
            $notes = ['Impor kuesioner: belum terverifikasi; lengkapi data sebelum diperiksa.', 'Baris sumber: '.$number.'.', 'Mulai asli: '.$start, 'Selesai asli: '.$end, 'Capaian asli: '.($r['O'] ?? $r['AH'] ?? ''), 'Tingkat asli: '.($r['M'] ?? $r['AF'] ?? ''), 'Jumlah peserta asli (bukan jumlah perguruan tinggi): '.($r['N'] ?? $r['AG'] ?? ''), 'Lokasi asli: '.($r['K'] ?? $r['AE'] ?? '')];
            if (! $date && ! $yearExplicit && ! $endDate) {
                $notes[] = 'Tahun sementara mengikuti tahun pengisian kuesioner; perlu dikonfirmasi.';
            }
            foreach (['B', 'T', 'U', 'V', 'W', 'P', 'Q', 'AI', 'AJ'] as $column) {
                if (filled($r[$column] ?? '')) {
                    $notes[] = $column.': '.$r[$column];
                }
            }
            $mapped[] = ['row' => $number, 'raw' => $r, 'fingerprint' => $fingerprint, 'competition' => $r['H'], 'participants' => $participants,
                'year' => $year, 'activity_date' => $date, 'notes' => implode("\n", $notes),
                'level' => match ($r['M'] ?? $r['AF'] ?? '') {
                    'Internasional' => 'INTERNATIONAL', 'Nasional' => 'NATIONAL', default => 'IMPORT_UNSPECIFIED'
                },
                'rank' => match ($r['O'] ?? $r['AH'] ?? '') {
                    'Juara 1' => 'FIRST', 'Juara 2' => 'SECOND', 'Juara 3' => 'THIRD', default => 'IMPORT_UNSPECIFIED'
                },
                'participation' => ($r['L'] ?? '') === 'Kelompok/Tim' ? 'GROUP' : 'INDIVIDUAL',
                'format' => preg_match('/online|daring/i', $start) ? 'ONLINE' : 'IMPORT_UNSPECIFIED',
                'certificate_url' => $this->url($r['P'] ?? $r['AI'] ?? ''), 'photo_url' => $this->url($r['Q'] ?? $r['AJ'] ?? ''), 'competition_url' => $this->url($r['R'] ?? $r['AK'] ?? ''),
                'adviser' => $r['AL'] ?? $r['AN'] ?? null, 'adviser_identifier' => $r['AM'] ?? $r['AO'] ?? null];
        }

        return $mapped;
    }

    private function url(string $value): ?string
    {
        if (preg_match('~https://[^\s,]+~i', $value, $m) && filter_var($m[0], FILTER_VALIDATE_URL)) {
            $validator = Validator::make(['url' => $m[0]], ['url' => [new SafeExternalServiceUrl]]);

            return $validator->fails() ? null : $m[0];
        }

        return null;
    }
}
