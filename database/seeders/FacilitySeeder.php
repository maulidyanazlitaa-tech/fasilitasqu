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
        $facilitiesByCategory = [
            'Toilet dan Saluran Air' => [
                [
                    'name' => 'Toilet Contoh',
                    'building' => 'Gedung Contoh',
                    'description' => 'Data fasilitas contoh untuk pengujian sistem.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Saluran Air Gedung A',
                    'building' => 'Gedung A',
                    'description' => 'Saluran air di Gedung A perlu diperiksa secara berkala.',
                    'condition_status' => 'dalam_perbaikan',
                ],
            ],
            'Meja dan Kursi' => [
                [
                    'name' => 'Meja Kelas 101',
                    'building' => 'Gedung A',
                    'description' => 'Meja belajar untuk ruang kelas 101.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Kursi Kelas 102',
                    'building' => 'Gedung A',
                    'description' => 'Kursi belajar untuk ruang kelas 102.',
                    'condition_status' => 'rusak',
                ],
            ],
            'Jaringan Internet dan Wi-Fi' => [
                [
                    'name' => 'Access Point Perpustakaan',
                    'building' => 'Gedung B',
                    'description' => 'Access point untuk menyediakan koneksi Wi-Fi di perpustakaan.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Router Laboratorium Komputer',
                    'building' => 'Gedung B',
                    'description' => 'Router jaringan untuk laboratorium komputer.',
                    'condition_status' => 'dalam_perbaikan',
                ],
            ],
            'Listrik dan Penerangan' => [
                [
                    'name' => 'Lampu Koridor Lantai 1',
                    'building' => 'Gedung A',
                    'description' => 'Lampu penerangan pada koridor lantai 1.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Panel Listrik Ruang Kelas',
                    'building' => 'Gedung A',
                    'description' => 'Panel distribusi listrik untuk ruang-ruang kelas.',
                    'condition_status' => 'rusak',
                ],
            ],
            'Pendingin Ruangan' => [
                [
                    'name' => 'AC Ruang Dosen',
                    'building' => 'Gedung B',
                    'description' => 'Unit pendingin ruangan untuk ruang dosen.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Kipas Angin Ruang Kelas 201',
                    'building' => 'Gedung B',
                    'description' => 'Kipas angin untuk membantu sirkulasi udara di ruang kelas 201.',
                    'condition_status' => 'dalam_perbaikan',
                ],
            ],
            'Proyektor dan Peralatan Kelas' => [
                [
                    'name' => 'Proyektor Kelas 301',
                    'building' => 'Gedung C',
                    'description' => 'Proyektor untuk mendukung kegiatan belajar di kelas 301.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Papan Tulis Kelas 302',
                    'building' => 'Gedung C',
                    'description' => 'Papan tulis untuk kegiatan belajar di kelas 302.',
                    'condition_status' => 'rusak',
                ],
            ],
            'Fasilitas Umum Lainnya' => [
                [
                    'name' => 'Tempat Sampah Halaman',
                    'building' => 'Area Umum',
                    'description' => 'Tempat penampungan sampah di area halaman kampus.',
                    'condition_status' => 'baik',
                ],
                [
                    'name' => 'Bangku Taman',
                    'building' => 'Area Umum',
                    'description' => 'Bangku untuk pengunjung di area taman kampus.',
                    'condition_status' => 'baik',
                ],
            ],
        ];

        foreach ($facilitiesByCategory as $categoryName => $facilities) {
            $category = Kategori::where('name', $categoryName)->first();

            if (!$category) {
                throw new RuntimeException(
                    "Category '{$categoryName}' not found. Run CategorySeeder before FacilitySeeder."
                );
            }

            foreach ($facilities as $facility) {
                Fasilitas::firstOrCreate(
                    [
                        'name' => $facility['name'],
                        'building' => $facility['building'],
                    ],
                    [
                        'category_id' => $category->id,
                        'description' => $facility['description'],
                        'latitude' => null,
                        'longitude' => null,
                        'condition_status' => $facility['condition_status'],
                    ]
                );
            }
        }
    }
}
