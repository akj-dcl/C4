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
        Schema::create('self_service_kiosks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('upt_id')->constrained()->cascadeOnDelete();
            $table->string('mac_address')->index()->nullable();
            $table->string('ip_address')->nullable();
            $table->string('computer_name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->date('last_report_date')->nullable();
            $table->timestamps();
            
            // Unik per UPT dan MAC Address
            // Bisa ada 1 mac address tapi pindah UPT? Harusnya tidak sering, tapi lebih aman upt_id & mac_address
            $table->unique(['upt_id', 'mac_address']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('self_service_kiosks');
    }
};
