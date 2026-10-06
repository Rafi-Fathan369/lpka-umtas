<?php

namespace Database\Seeders;

use App\Models\Division;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DivisionSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'PMB' => 'Penalaran, Minat dan Bakat',
            'KWI' => 'Kewirausahaan dan Inkubator Bisnis',
            'KAL' => 'Konseling dan Alumni',
        ] as $code => $name) {
            Division::firstOrCreate(['code' => $code], [
                'name' => $name,
                'slug' => Str::slug($name),
                'is_active' => true,
            ]);
        }
    }
}
