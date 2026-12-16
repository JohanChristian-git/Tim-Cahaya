<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->ensureAdmin();

        $users = User::query()
            ->when($request->string('search')->toString(), function ($query, string $search): void {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })
            ->paginate($request->integer('per_page', 15));

        return response()->json($users);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['admin_armada', 'manajemen'])],
            'status' => ['sometimes', 'boolean'],
        ]);

        $user = User::create($data);

        return response()->json(['message' => 'Pengguna berhasil ditambahkan.', 'data' => $user], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $this->ensureAdmin();

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
            'role' => ['sometimes', 'required', Rule::in(['admin_armada', 'manajemen'])],
            'status' => ['sometimes', 'boolean'],
        ]);

        $user->update($data);

        return response()->json(['message' => 'Pengguna berhasil diperbarui.', 'data' => $user]);
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin_armada', 403, 'Akses khusus admin armada.');
    }
}
