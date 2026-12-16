<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('service_costs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_log_id')->constrained()->cascadeOnDelete();
            $table->enum('kategori', ['jasa', 'suku_cadang', 'lainnya']);
            $table->string('deskripsi');
            $table->unsignedInteger('jumlah')->default(1);
            $table->decimal('harga', 15, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_costs');
    }
};
