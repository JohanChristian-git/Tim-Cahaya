<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Schedule;
use App\Models\ServiceCost;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        Schedule::query()->with('vehicle')->get()->each(function (Schedule $schedule): void {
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
            if ($schedule->status !== 'dibatalkan') {
                $schedule->update(['status' => $status]);
            }
        });

        $monthStart = now()->startOfMonth();
        $monthCost = ServiceCost::query()
            ->whereHas('serviceLog', fn ($query) => $query->whereDate('tanggal', '>=', $monthStart))
            ->get()
            ->sum(fn (ServiceCost $cost): float => (float) $cost->jumlah * (float) $cost->harga);

        return response()->json([
            'data' => [
                'kendaraan' => [
                    'total' => Vehicle::where('active', true)->count(),
                    'siap_jalan' => Vehicle::where('active', true)->where('status', 'siap_jalan')->count(),
                    'dalam_servis' => Vehicle::where('active', true)->where('status', 'dalam_servis')->count(),
                    'rusak' => Vehicle::where('active', true)->where('status', 'rusak')->count(),
                ],
                'servis' => [
                    'aman' => Schedule::where('status', 'aman')->count(),
                    'mendekati' => Schedule::where('status', 'mendekati')->count(),
                    'terlambat' => Schedule::where('status', 'terlambat')->count(),
                ],
                'total_biaya_bulan_ini' => $monthCost,
                'jadwal_perhatian' => Schedule::with(['vehicle', 'serviceType'])
                    ->whereIn('status', ['mendekati', 'terlambat'])
                    ->orderByRaw("CASE status WHEN 'terlambat' THEN 1 ELSE 2 END")
                    ->limit(10)
                    ->get(),
            ],
        ]);
    }
}
