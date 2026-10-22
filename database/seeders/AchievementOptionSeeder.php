<?php

namespace Database\Seeders;

use App\Models\AchievementOption;
use Illuminate\Database\Seeder;

class AchievementOptionSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            'level' => ['CITY' => 'Kabupaten/Kota', 'PROVINCE' => 'Provinsi', 'NATIONAL' => 'Nasional', 'INTERNATIONAL' => 'Internasional'],
            'category' => ['STEM' => 'Riset dan Inovasi: STEM', 'SSH' => 'Riset dan Inovasi: SSH', 'ART' => 'Seni dan Budaya', 'SPORT' => 'Olahraga', 'SPECIAL' => 'Minat Khusus'],
            'rank' => ['FIRST' => 'Juara I', 'SECOND' => 'Juara II', 'THIRD' => 'Juara III', 'HOPE_1' => 'Harapan I', 'HOPE_2' => 'Harapan II', 'HOPE_3' => 'Harapan III', 'APPRECIATION' => 'Apresiasi Kejuaraan / Penghargaan Tambahan / Juara Umum', 'PARTICIPANT' => 'Peserta'],
            'participation' => ['INDIVIDUAL' => 'Individu', 'GROUP' => 'Kelompok'],
            'format' => ['OFFLINE' => 'Luring/Hibrida', 'ONLINE' => 'Daring'],
        ];
        foreach ($groups as $group => $options) {
            $order = 0;
            foreach ($options as $code => $name) {
                AchievementOption::firstOrCreate(['group' => $group, 'code' => $code], ['name' => $name, 'classification' => str_starts_with($code, 'HOPE_') ? 'HOPE' : $code, 'sort_order' => $order++]);
            }
        }
    }
}
