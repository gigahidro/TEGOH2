<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SubjectSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $subjects = [
            ['name' => 'Matematika SMA', 'category' => 'SMA'],
            ['name' => 'Fisika SMA', 'category' => 'SMA'],
            ['name' => 'Kimia SMA', 'category' => 'SMA'],
            ['name' => 'Biologi SMA', 'category' => 'SMA'],
            ['name' => 'Bahasa Inggris SMA', 'category' => 'SMA'],
            ['name' => 'Bahasa Indonesia SMA', 'category' => 'SMA'],
            ['name' => 'Ekonomi SMA', 'category' => 'SMA'],
            ['name' => 'Geografi SMA', 'category' => 'SMA'],
            ['name' => 'Sosiologi SMA', 'category' => 'SMA'],
            ['name' => 'Sejarah SMA', 'category' => 'SMA'],
            ['name' => 'Informatika SMA', 'category' => 'SMA'],
            ['name' => 'Persiapan UTBK/SNBT', 'category' => 'UTBK'],
        ];

        foreach ($subjects as $s) {
            Subject::firstOrCreate(
                ['slug' => Str::slug($s['name'])],
                [
                    'name' => $s['name'],
                    'category' => $s['category'],
                    'is_active' => true,
                ]
            );
        }
    }
}
