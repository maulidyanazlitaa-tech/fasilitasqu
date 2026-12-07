<?php

namespace Database\Seeders;

use App\Models\Fasilitas;
use App\Models\Kategori;
use Illuminate\Database\Seeder;
use RuntimeException;

class FacilitySeeder extends Seeder
{
    public function run(): void
    {
        $category = Kategori::where(
            'name',
            'Toilet dan Saluran Air'
        )->first();

        if (!$category) {
            throw new RuntimeException(
                'Run CategorySeeder before FacilitySeeder.'
            );
        }

        Fasilitas::firstOrCreate(
            [
                'name' => 'Toilet Contoh',
                'building' => 'Gedung Contoh',
            ],
            [
                'category_id' => $category->id,
                'description' => 'Data fasilitas contoh untuk pengujian sistem.',
                'latitude' => null,
                'longitude' => null,
                'condition_status' => 'baik',
            ]
        );
    }
}
