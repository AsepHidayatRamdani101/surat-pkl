<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Jangan menghapus data saat deployment/migrate. Jadwal lama tetap
        // dipertahankan agar data produksi tidak hilang tanpa konfirmasi.
    }

    public function down(): void
    {
        // Tidak ada perubahan data yang perlu dibatalkan.
    }
};
