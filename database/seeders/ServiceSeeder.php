<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $services = [
            [
                'name' => 'Kamar Mandi Only',
                'description' => 'Layanan pembersihan kamar mandi kost/asrama. Termasuk pembersihan toilet, wastafel, shower, dan lantai kamar mandi.',
                'price' => 35000,
                'is_active' => true,
            ],
            [
                'name' => 'FullBersih Kost/Asrama',
                'description' => 'Layanan pembersihan menyeluruh untuk kamar kost/asrama. Termasuk kamar tidur, kamar mandi, dan area umum.',
                'price' => 75000,
                'is_active' => true,
            ],
            [
                'name' => 'FullBersih Kontrakan',
                'description' => 'Layanan pembersihan lengkap untuk kontrakan (1 Kamar Tidur, 1 Kamar Mandi, Ruang Tamu, Dapur). ',
                'price' => 100000,
                'is_active' => true,
            ],
        ];

        foreach ($services as $service) {
            Service::create($service);
        }
    }
}
