<?php

namespace App\Services\Reporting;

use App\Models\User;
use App\Services\Audit\AuditRecorder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportCsvExport
{
    public function __construct(private ReportStatisticsQuery $query, private AuditRecorder $audit) {}

    /** @param array<string, mixed> $filters */
    public function execute(User $user, array $filters): StreamedResponse
    {
        $data = $this->query->execute($user, $filters);
        $this->audit->record('SYSTEM_REPORT_EXPORTED', $user, divisionId: $user->hasRole('kepala_bagian') ? $user->division_id : ($filters['division_id'] ?? null));
        $code = $user->hasRole('kepala_bagian') ? $user->division?->code : 'lpka';
        $code = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $code ?? 'lpka'));

        return response()->streamDownload(function () use ($user, $filters, $data): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }
            fwrite($output, "\xEF\xBB\xBF");
            $write = function (array $row) use ($output): void {
                fputcsv($output, array_map($this->cell(...), $row), ',', '"', '');
            };
            $write(['Kelompok', 'Kategori', 'Jumlah', 'Mulai', 'Selesai']);
            $write(['Total pengajuan', 'Semua', $data['total'], $filters['date_from'], $filters['date_to']]);
            foreach ($data['statuses'] as $status => $total) {
                $write(['Status', $status, $total]);
            }
            foreach (['division' => 'Bagian', 'service' => 'Layanan nonrahasia'] as $dimension => $label) {
                foreach ($this->query->breakdown($user, $filters, $dimension)->cursor() as $row) {
                    $write([$label, $row->name, $row->total]);
                }
            }
            foreach ($data['months'] as $month) {
                $write(['Bulan pengajuan', $month->getAttribute('month'), $month->getAttribute('total')]);
            }
            foreach ($data['decisions'] as $decision => $total) {
                $write(['Keputusan pada periode', $decision, $total]);
            }
            if ($data['questionnaireTotals'] !== null) {
                $write(['Kuesioner', 'Aktif saat ini', $data['questionnaireTotals']['active']]);
                $write(['Kuesioner', 'Respons pada periode', $data['questionnaireTotals']['responses']]);
            }
            fclose($output);
        }, 'laporan-pengajuan-'.$code.'-'.$filters['date_from'].'-'.$filters['date_to'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    private function cell(mixed $value): string
    {
        $text = (string) $value;

        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $text) === 1 || preg_match('/^[\t\r\n]/', $text) === 1 ? "'".$text : $text;
    }
}
