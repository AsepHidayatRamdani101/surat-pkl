<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_return_checklists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tempat_pkl_id')->unique()->constrained('tempat_pkl')->cascadeOnDelete();
            $table->boolean('monitoring_1_sppd')->default(false);
            $table->date('monitoring_1_received_at')->nullable();
            $table->boolean('monitoring_2_sppd')->default(false);
            $table->boolean('monitoring_2_sertifikat')->default(false);
            $table->date('monitoring_2_received_at')->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_return_checklists');
    }
};
