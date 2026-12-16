<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ServiceCost;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function costs(Request $request): JsonResponse
    {
        $query = ServiceCost::query()
            ->with(['serviceLog.vehicle', 'serviceLog'])
            ->whereHas('serviceLog', function ($serviceQuery) use ($request): void {
                $serviceQuery
                    ->when($request->filled('from'), fn ($query) => $query->whereDate('tanggal', '>=', $request->string('from')))
                    ->when($request->filled('to'), fn ($query) => $query->whereDate('tanggal', '<=', $request->string('to')))
                    ->when($request->filled('vehicle_id'), fn ($query) => $query->where('vehicle_id', $request->integer('vehicle_id')))
                    ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->string('kategori')));
            });

        $costs = $query->get();
        $total = $costs->sum(fn (ServiceCost $cost): float => (float) $cost->jumlah * (float) $cost->harga);

        $byVehicle = $costs->groupBy(fn (ServiceCost $cost) => $cost->serviceLog->vehicle->plat)
            ->map(fn ($items) => $items->sum(fn (ServiceCost $cost): float => (float) $cost->jumlah * (float) $cost->harga));

        return response()->json([
            'data' => [
                'total' => $total,
                'items' => $costs,
                'per_vehicle' => $byVehicle,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = ServiceCost::query()
            ->with(['serviceLog.vehicle'])
            ->whereHas('serviceLog', function ($serviceQuery) use ($request): void {
                $serviceQuery
                    ->when($request->filled('from'), fn ($query) => $query->whereDate('tanggal', '>=', $request->string('from')))
                    ->when($request->filled('to'), fn ($query) => $query->whereDate('tanggal', '<=', $request->string('to')))
                    ->when($request->filled('vehicle_id'), fn ($query) => $query->where('vehicle_id', $request->integer('vehicle_id')))
                    ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->string('kategori')));
            });

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Tanggal', 'Plat', 'Kategori Catatan', 'Kategori Biaya', 'Deskripsi', 'Jumlah', 'Harga', 'Total']);
            foreach ($query->cursor() as $cost) {
                fputcsv($handle, [
                    $cost->serviceLog->tanggal?->format('Y-m-d'),
                    $cost->serviceLog->vehicle->plat,
                    $cost->serviceLog->kategori,
                    $cost->kategori,
                    $cost->deskripsi,
                    $cost->jumlah,
                    $cost->harga,
                    (float) $cost->jumlah * (float) $cost->harga,
                ]);
            }
            fclose($handle);
        }, 'laporan-biaya.csv', ['Content-Type' => 'text/csv']);
    }
}
