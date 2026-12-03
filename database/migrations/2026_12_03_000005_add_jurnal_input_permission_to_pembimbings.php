<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('pembimbings', 'boleh_input_jurnal')) {
            Schema::table('pembimbings', function (Blueprint $table) {
                $table->boolean('boleh_input_jurnal')->default(false)->after('kelas_ids');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pembimbings', 'boleh_input_jurnal')) {
            Schema::table('pembimbings', function (Blueprint $table) {
                $table->dropColumn('boleh_input_jurnal');
            });
        }
    }
};
