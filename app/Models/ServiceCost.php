<?php

namespace App\Models;

use Database\Factories\ServiceCostFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceCost extends Model
{
    /** @use HasFactory<ServiceCostFactory> */
    use HasFactory;

    protected $fillable = ['service_log_id', 'kategori', 'deskripsi', 'jumlah', 'harga'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'harga' => 'decimal:2'];
    }

    public function serviceLog(): BelongsTo
    {
        return $this->belongsTo(ServiceLog::class);
    }
}
