<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\Workshop;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FleetMaintenanceApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_login_and_create_vehicle(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
            'role' => 'admin_armada',
            'status' => true,
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertOk();

        $this->actingAs($admin)->postJson('/api/v1/vehicles', [
            'plat' => 'BK 1234 XX',
            'jenis' => 'Bus',
            'merek' => 'Mercedes',
            'tahun' => 2026,
            'odometer' => 100,
        ])->assertCreated();

        $this->assertDatabaseHas('vehicles', ['plat' => 'BK 1234 XX']);
    }

    public function test_management_cannot_create_vehicle(): void
    {
        $management = User::factory()->create(['role' => 'manajemen']);

        $this->actingAs($management)->postJson('/api/v1/vehicles', [
            'plat' => 'BK 9999 XX',
            'jenis' => 'Bus',
            'merek' => 'Mercedes',
            'tahun' => 2026,
        ])->assertForbidden();
    }

    public function test_repair_log_requires_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin_armada']);
        $vehicle = Vehicle::create([
            'plat' => 'BK 1111 AA',
            'jenis' => 'Bus',
            'merek' => 'Mercedes',
            'tahun' => 2026,
            'odometer' => 100,
        ]);
        $workshop = Workshop::create([
            'nama_bengkel' => 'Bengkel A',
            'status' => true,
        ]);

        $this->actingAs($admin)->postJson('/api/v1/service-logs', [
            'vehicle_id' => $vehicle->id,
            'workshop_id' => $workshop->id,
            'tipe_riwayat' => 'perbaikan',
            'tanggal' => now()->toDateString(),
            'odometer' => 150,
        ])->assertUnprocessable();
    }

    public function test_odometer_cannot_be_lower_than_current_value(): void
    {
        $admin = User::factory()->create(['role' => 'admin_armada']);
        $vehicle = Vehicle::create([
            'plat' => 'BK 2222 BB',
            'jenis' => 'Bus',
            'merek' => 'Mercedes',
            'tahun' => 2026,
            'odometer' => 500,
        ]);
        $workshop = Workshop::create([
            'nama_bengkel' => 'Bengkel B',
            'status' => true,
        ]);

        $this->actingAs($admin)->postJson('/api/v1/service-logs', [
            'vehicle_id' => $vehicle->id,
            'workshop_id' => $workshop->id,
            'tipe_riwayat' => 'kebersihan',
            'tanggal' => now()->toDateString(),
            'odometer' => 400,
        ])->assertUnprocessable();
    }
}
