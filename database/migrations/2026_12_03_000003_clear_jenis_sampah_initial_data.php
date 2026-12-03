<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kosongkan daftar jenis & harga sampah awal agar admin menginput manual.
     */
    public function up(): void
    {
        if (Schema::hasTable('jenis_sampah')) {
            DB::table('jenis_sampah')->delete();
        }
    }

    public function down(): void
    {
        // Tidak mengembalikan harga dummy lama.
    }
};
