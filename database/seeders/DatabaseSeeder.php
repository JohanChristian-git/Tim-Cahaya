<?php

namespace Database\Seeders;

use App\Models\ServiceType;
use App\Models\User;
use App\Models\Workshop;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin Armada',
            'email' => 'admin@jaguar.test',
            'password' => 'password',
            'role' => 'admin_armada',
            'status' => true,
        ]);

        User::factory()->create([
            'name' => 'Manajemen',
            'email' => 'manajemen@jaguar.test',
            'password' => 'password',
            'role' => 'manajemen',
            'status' => true,
        ]);

        Workshop::create([
            'nama_bengkel' => 'Bengkel Utama',
            'alamat' => 'Medan',
            'kontak' => '-',
            'status' => true,
        ]);

        foreach ([
            ['nama_servis' => 'Servis Berkala', 'interval_km' => 5000, 'interval_bulan' => 3],
            ['nama_servis' => 'Ganti Oli', 'interval_km' => 5000, 'interval_bulan' => null],
            ['nama_servis' => 'Perbaikan Rutin', 'interval_km' => null, 'interval_bulan' => null],
        ] as $type) {
            ServiceType::create([...$type, 'status' => true]);
        }
    }
}
