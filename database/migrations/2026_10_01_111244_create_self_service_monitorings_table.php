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
        Schema::create('self_service_monitorings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('kanwil_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('self_service_kiosk_id')->nullable()->constrained('self_service_kiosks')->nullOnDelete();
            
            $table->date('monitoring_date')->index();
            $table->integer('register_count')->default(0);
            $table->integer('reg_succeed_count')->default(0);
            $table->integer('reg_failed_count')->default(0);
            
            $table->integer('matcher_count')->default(0);
            $table->integer('matcher_found_count')->default(0);
            $table->integer('matcher_not_found_count')->default(0);
            $table->integer('matcher_found_double_count')->default(0);
            
            // Backup data asli jika UPT diganti namanya
            $table->string('original_upt_name')->nullable();
            $table->string('source_id')->nullable()->comment('ID_MONITORING_APLIKASI_SELFSERVICE');
            
            $table->timestamps();
            
            // Indeks untuk pencarian yang cepat (berdasarkan tanggal dan UPT)
            $table->index(['upt_id', 'monitoring_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('self_service_monitorings');
    }
};
