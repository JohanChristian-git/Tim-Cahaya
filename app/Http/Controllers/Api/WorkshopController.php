<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Workshop;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkshopController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $workshops = Workshop::query()
            ->when($request->filled('search'), fn ($query) => $query->where('nama_bengkel', 'like', "%{$request->string('search')}%"))
            ->when($request->boolean('active_only', true), fn ($query) => $query->where('status', true))
            ->paginate($request->integer('per_page', 15));

        return response()->json($workshops);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'nama_bengkel' => ['required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $workshop = Workshop::create($data);

        return response()->json(['message' => 'Bengkel berhasil ditambahkan.', 'data' => $workshop], 201);
    }

    public function show(Workshop $workshop): JsonResponse
    {
        return response()->json(['data' => $workshop]);
    }

    public function update(Request $request, Workshop $workshop): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'nama_bengkel' => ['sometimes', 'required', 'string', 'max:255'],
            'alamat' => ['nullable', 'string'],
            'kontak' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'boolean'],
        ]);
        $workshop->update($data);

        return response()->json(['message' => 'Bengkel berhasil diperbarui.', 'data' => $workshop]);
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin_armada', 403, 'Akses khusus admin armada.');
    }
}
