<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $types = ServiceType::query()
            ->when($request->boolean('active_only', true), fn ($query) => $query->where('status', true))
            ->paginate($request->integer('per_page', 15));

        return response()->json($types);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'nama_servis' => ['required', 'string', 'max:255'],
            'interval_km' => ['nullable', 'integer', 'min:1'],
            'interval_bulan' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $type = ServiceType::create($data);

        return response()->json(['message' => 'Jenis servis berhasil ditambahkan.', 'data' => $type], 201);
    }

    public function update(Request $request, ServiceType $serviceType): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'nama_servis' => ['sometimes', 'required', 'string', 'max:255'],
            'interval_km' => ['nullable', 'integer', 'min:1'],
            'interval_bulan' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $serviceType->update($data);

        return response()->json(['message' => 'Jenis servis berhasil diperbarui.', 'data' => $serviceType]);
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin_armada', 403, 'Akses khusus admin armada.');
    }
}
