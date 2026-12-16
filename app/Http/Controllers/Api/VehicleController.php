<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VehicleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $vehicles = Vehicle::query()
            ->when($request->filled('plat'), fn ($query) => $query->where('plat', 'like', "%{$request->string('plat')}%"))
            ->when($request->filled('jenis'), fn ($query) => $query->where('jenis', $request->string('jenis')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($request->boolean('active_only', true), fn ($query) => $query->where('active', true))
            ->paginate($request->integer('per_page', 15));

        return response()->json($vehicles);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'plat' => ['required', 'string', 'max:20', 'unique:vehicles,plat'],
            'jenis' => ['required', 'string', 'max:100'],
            'merek' => ['required', 'string', 'max:100'],
            'tahun' => ['required', 'integer', 'digits:4'],
            'nomor_rangka' => ['nullable', 'string', 'max:100'],
            'nomor_mesin' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['siap_jalan', 'dalam_servis', 'rusak'])],
            'odometer' => ['sometimes', 'integer', 'min:0'],
        ]);

        $vehicle = Vehicle::create($data);

        return response()->json(['message' => 'Kendaraan berhasil ditambahkan.', 'data' => $vehicle], 201);
    }

    public function show(Vehicle $vehicle): JsonResponse
    {
        $vehicle->load(['schedules.serviceType', 'serviceLogs' => fn ($query) => $query->latest('tanggal')->with(['workshop', 'costs', 'attachments'])]);

        return response()->json(['data' => $vehicle]);
    }

    public function update(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'plat' => ['sometimes', 'required', 'string', 'max:20', Rule::unique('vehicles', 'plat')->ignore($vehicle)],
            'jenis' => ['sometimes', 'required', 'string', 'max:100'],
            'merek' => ['sometimes', 'required', 'string', 'max:100'],
            'tahun' => ['sometimes', 'required', 'integer', 'digits:4'],
            'nomor_rangka' => ['nullable', 'string', 'max:100'],
            'nomor_mesin' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::in(['siap_jalan', 'dalam_servis', 'rusak'])],
            'odometer' => ['sometimes', 'integer', 'min:'.$vehicle->odometer],
            'active' => ['sometimes', 'boolean'],
        ]);

        $vehicle->update($data);

        return response()->json(['message' => 'Kendaraan berhasil diperbarui.', 'data' => $vehicle]);
    }

    public function status(Request $request, Vehicle $vehicle): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'status' => ['required', Rule::in(['siap_jalan', 'dalam_servis', 'rusak'])],
        ]);
        $vehicle->update($data);

        return response()->json(['message' => 'Status kendaraan diperbarui.', 'data' => $vehicle]);
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin_armada', 403, 'Akses khusus admin armada.');
    }
}
