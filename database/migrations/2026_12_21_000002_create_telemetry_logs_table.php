<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->string('status')->index();
            $table->decimal('temperature', 5, 2);
            $table->unsignedInteger('good_count')->default(0);
            $table->unsignedInteger('reject_count')->default(0);
            $table->timestamp('recorded_at')->index();
            $table->timestamps();

            // data log bakal banyak, jadi query per mesin + waktu dikasih index gabungan
            $table->index(['machine_id', 'recorded_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telemetry_logs');
    }
};
