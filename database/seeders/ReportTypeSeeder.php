<?php

namespace Database\Seeders;

use App\Models\ReportType;
use Illuminate\Database\Seeder;

class ReportTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['MONTHLY' => 'Laporan Bulanan', 'QUARTERLY' => 'Laporan Triwulan', 'SEMESTER' => 'Laporan Semester', 'ANNUAL' => 'Laporan Tahunan', 'ACTIVITY' => 'Laporan Kegiatan', 'EVALUATION' => 'Laporan Evaluasi', 'SERVICES' => 'Laporan Layanan', 'QUESTIONNAIRE' => 'Laporan Kuesioner', 'TRACER' => 'Laporan Tracer Study', 'OTHER' => 'Laporan Lainnya'] as $code => $name) {
            ReportType::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
    }
}
