<?php

namespace App\Models;

use Database\Factories\ServiceLogFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceLog extends Model
{
    /** @use HasFactory<ServiceLogFactory> */
    use HasFactory;

    protected $fillable = [
        'vehicle_id', 'service_type_id', 'workshop_id', 'user_id',
        'tipe_riwayat', 'kategori', 'tanggal', 'odometer', 'keterangan', 'status',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'odometer' => 'integer'];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function workshop(): BelongsTo
    {
        return $this->belongsTo(Workshop::class);
    }

    public function serviceType(): BelongsTo
    {
        return $this->belongsTo(ServiceType::class);
    }

    public function costs(): HasMany
    {
        return $this->hasMany(ServiceCost::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(Attachment::class);
    }
}
