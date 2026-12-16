<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Models\Schedule;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ScheduleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $this->refreshStatuses();

        $schedules = Schedule::query()
            ->with(['vehicle', 'serviceType'])
            ->when($request->filled('vehicle_id'), fn ($query) => $query->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->orderByRaw('tanggal_jatuh_tempo IS NULL')
            ->orderBy('tanggal_jatuh_tempo')
            ->paginate($request->integer('per_page', 15));

        return response()->json($schedules);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_type_id' => ['required', 'exists:service_types,id'],
            'tanggal_jatuh_tempo' => ['nullable', 'required_without:jatuh_tempo_km', 'date'],
            'jatuh_tempo_km' => ['nullable', 'required_without:tanggal_jatuh_tempo', 'integer', 'min:1'],
        ]);

        $schedule = Schedule::create([
            ...$data,
            'status' => 'aman',
        ]);
        $this->refreshStatuses();
        $schedule->refresh();
        $this->createDeadlineNotifications($schedule);

        return response()->json(['message' => 'Jadwal servis berhasil dibuat.', 'data' => $schedule->load(['vehicle', 'serviceType'])], 201);
    }

    public function update(Request $request, Schedule $schedule): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'tanggal_jatuh_tempo' => ['nullable', 'date'],
            'jatuh_tempo_km' => ['nullable', 'integer', 'min:1'],
            'status' => ['sometimes', Rule::in(['aman', 'mendekati', 'terlambat', 'dibatalkan'])],
        ]);
        if (! $schedule->tanggal_jatuh_tempo && ! $schedule->jatuh_tempo_km
            && empty($data['tanggal_jatuh_tempo']) && empty($data['jatuh_tempo_km'])) {
            throw ValidationException::withMessages([
                'tanggal_jatuh_tempo' => ['Jadwal harus memiliki acuan tanggal atau kilometer.'],
            ]);
        }
        $schedule->update($data);

        return response()->json(['message' => 'Jadwal servis berhasil diperbarui.', 'data' => $schedule->load(['vehicle', 'serviceType'])]);
    }

    public function destroy(Schedule $schedule): JsonResponse
    {
        $this->ensureAdmin();
        $schedule->update(['status' => 'dibatalkan']);

        return response()->json(['message' => 'Jadwal servis dibatalkan.']);
    }

    private function refreshStatuses(): void
    {
        Schedule::with('vehicle')->where('status', '!=', 'dibatalkan')->get()->each(function (Schedule $schedule): void {
            $status = 'aman';
            if ($schedule->tanggal_jatuh_tempo) {
                $days = now()->startOfDay()->diffInDays($schedule->tanggal_jatuh_tempo->startOfDay(), false);
                $status = $days < 0 ? 'terlambat' : ($days <= 7 ? 'mendekati' : 'aman');
            }
            if ($schedule->jatuh_tempo_km && $schedule->vehicle) {
                $remainingKm = $schedule->jatuh_tempo_km - $schedule->vehicle->odometer;
                if ($remainingKm < 0) {
                    $status = 'terlambat';
                } elseif ($remainingKm <= 500 && $status !== 'terlambat') {
                    $status = 'mendekati';
                }
            }
            $schedule->update(['status' => $status]);
        });
    }

    private function createDeadlineNotifications(Schedule $schedule): void
    {
        if (! $schedule->tanggal_jatuh_tempo) {
            return;
        }
        $days = now()->startOfDay()->diffInDays($schedule->tanggal_jatuh_tempo->startOfDay(), false);
        if ($days !== 7 && $days !== 1 && $days >= 0) {
            return;
        }

        foreach (User::where('status', true)->where('role', 'admin_armada')->get() as $user) {
            Notification::firstOrCreate([
                'user_id' => $user->id,
                'schedule_id' => $schedule->id,
                'pesan' => "Pengingat servis {$schedule->vehicle->plat}",
            ]);
        }
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin_armada', 403, 'Akses khusus admin armada.');
    }
}
