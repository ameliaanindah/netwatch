<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Location;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'building' => 'Head Office PT SMART Tbk',
                'floor' => 'Lantai 1',
                'room' => 'Ruang Network',
                'description' => 'Switch Distribusi Kantor Pusat',
            ],
            [
                'building' => 'Head Office PT SMART Tbk',
                'floor' => 'Lantai 2',
                'room' => 'Ruang Server',
                'description' => 'Core Switch Data Center',
            ],
            [
                'building' => 'Pabrik Produksi',
                'floor' => 'Lantai 1',
                'room' => 'Control Room',
                'description' => 'Switch Monitoring Produksi',
            ],
            [
                'building' => 'Pabrik Produksi',
                'floor' => 'Lantai 2',
                'room' => 'Ruang IT',
                'description' => 'Switch Jaringan Internal Pabrik',
            ],
            [
                'building' => 'Gudang Logistik',
                'floor' => 'Lantai 1',
                'room' => 'Ruang Server',
                'description' => 'Switch Sistem Logistik & Inventori',
            ],
            [
                'building' => 'Data Center',
                'floor' => 'Lantai 1',
                'room' => 'Server Room A',
                'description' => 'Core Network Switch',
            ],
        ];

        Location::insert($locations);
    }
}
