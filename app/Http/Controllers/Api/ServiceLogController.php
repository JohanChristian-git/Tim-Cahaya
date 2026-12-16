<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attachment;
use App\Models\ServiceLog;
use App\Models\Vehicle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ServiceLogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $logs = $this->queryLogs($request)->paginate($request->integer('per_page', 15));

        return response()->json($logs);
    }

    public function store(Request $request): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'vehicle_id' => ['required', 'exists:vehicles,id'],
            'service_type_id' => ['nullable', 'exists:service_types,id'],
            'workshop_id' => ['required', 'exists:workshops,id'],
            'tipe_riwayat' => ['required', Rule::in(['perbaikan', 'kebersihan'])],
            'kategori' => ['nullable', 'required_if:tipe_riwayat,perbaikan', Rule::in(['berkala', 'rutin', 'kecelakaan'])],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'odometer' => ['required', 'integer', 'min:0'],
            'keterangan' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::in(['draft', 'selesai'])],
            'costs' => ['sometimes', 'array'],
            'costs.*.kategori' => ['required_with:costs', Rule::in(['jasa', 'suku_cadang', 'lainnya'])],
            'costs.*.deskripsi' => ['required_with:costs', 'string', 'max:255'],
            'costs.*.jumlah' => ['sometimes', 'integer', 'min:1'],
            'costs.*.harga' => ['required_with:costs', 'numeric', 'min:0'],
        ]);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);
        if ($data['odometer'] < $vehicle->odometer) {
            return response()->json([
                'message' => 'Nilai odometer tidak boleh lebih kecil dari catatan sebelumnya.',
                'errors' => ['odometer' => ['Odometer lebih kecil dari nilai terkini.']],
            ], 422);
        }

        $costs = $data['costs'] ?? [];
        unset($data['costs']);
        $data['user_id'] = auth()->id();
        $log = ServiceLog::create($data);

        foreach ($costs as $cost) {
            $log->costs()->create([
                ...$cost,
                'jumlah' => $cost['jumlah'] ?? 1,
            ]);
        }
        $vehicle->update(['odometer' => $data['odometer']]);

        return response()->json([
            'message' => 'Catatan servis berhasil disimpan.',
            'data' => $log->load(['vehicle', 'workshop', 'costs', 'attachments']),
        ], 201);
    }

    public function forVehicle(Request $request, Vehicle $vehicle): JsonResponse
    {
        $logs = $this->queryLogs($request)->where('vehicle_id', $vehicle->id)
            ->paginate($request->integer('per_page', 15));

        return response()->json(['data' => $logs]);
    }

    public function summary(Vehicle $vehicle): JsonResponse
    {
        $logs = $vehicle->serviceLogs();

        return response()->json([
            'data' => [
                'perbaikan' => (clone $logs)->where('tipe_riwayat', 'perbaikan')->count(),
                'kebersihan' => (clone $logs)->where('tipe_riwayat', 'kebersihan')->count(),
                'total' => (clone $logs)->count(),
                'kategori' => [
                    'berkala' => (clone $logs)->where('tipe_riwayat', 'perbaikan')->where('kategori', 'berkala')->count(),
                    'rutin' => (clone $logs)->where('tipe_riwayat', 'perbaikan')->where('kategori', 'rutin')->count(),
                    'kecelakaan' => (clone $logs)->where('tipe_riwayat', 'perbaikan')->where('kategori', 'kecelakaan')->count(),
                ],
            ],
        ]);
    }

    public function storeCost(Request $request, ServiceLog $serviceLog): JsonResponse
    {
        $this->ensureAdmin();
        $data = $request->validate([
            'kategori' => ['required', Rule::in(['jasa', 'suku_cadang', 'lainnya'])],
            'deskripsi' => ['required', 'string', 'max:255'],
            'jumlah' => ['sometimes', 'integer', 'min:1'],
            'harga' => ['required', 'numeric', 'min:0'],
        ]);

        $cost = $serviceLog->costs()->create([
            ...$data,
            'jumlah' => $data['jumlah'] ?? 1,
        ]);

        return response()->json(['message' => 'Rincian biaya berhasil ditambahkan.', 'data' => $cost], 201);
    }

    public function storeAttachment(Request $request, ServiceLog $serviceLog): JsonResponse
    {
        $this->ensureAdmin();
        $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $file = $request->file('file');
        $path = $file->store('service-attachments', 'public');
        $attachment = Attachment::create([
            'service_log_id' => $serviceLog->id,
            'nama_file' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getMimeType(),
        ]);

        return response()->json(['message' => 'Lampiran berhasil diunggah.', 'data' => $attachment], 201);
    }

    private function queryLogs(Request $request)
    {
        return ServiceLog::query()
            ->with(['vehicle', 'workshop', 'serviceType', 'costs', 'attachments'])
            ->when($request->filled('vehicle_id'), fn ($query) => $query->where('vehicle_id', $request->integer('vehicle_id')))
            ->when($request->filled('tipe_riwayat'), fn ($query) => $query->where('tipe_riwayat', $request->string('tipe_riwayat')))
            ->when($request->filled('kategori'), fn ($query) => $query->where('kategori', $request->string('kategori')))
            ->when($request->filled('workshop_id'), fn ($query) => $query->where('workshop_id', $request->integer('workshop_id')))
            ->when($request->filled('from'), fn ($query) => $query->whereDate('tanggal', '>=', $request->string('from')))
            ->when($request->filled('to'), fn ($query) => $query->whereDate('tanggal', '<=', $request->string('to')))
            ->latest('tanggal');
    }

    private function ensureAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'admin_armada', 403, 'Akses khusus admin armada.');
    }
}
