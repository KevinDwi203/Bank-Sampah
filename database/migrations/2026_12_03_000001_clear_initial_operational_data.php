<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kosongkan data nasabah, riwayat transaksi, penarikan, dan arus kas bawaan
     * agar admin dapat menginput seluruh data secara manual dari awal.
     */
    public function up(): void
    {
        DB::transaction(function () {
            if (Schema::hasTable('penarikan')) {
                DB::table('penarikan')->delete();
            }
            if (Schema::hasTable('transaksi')) {
                DB::table('transaksi')->delete();
            }
            if (Schema::hasTable('arus_kas')) {
                DB::table('arus_kas')->delete();
            }
            if (Schema::hasTable('users')) {
                DB::table('users')->where('role', 'Nasabah')->delete();
            }
            if (Schema::hasTable('nasabah')) {
                DB::table('nasabah')->delete();
            }
            if (Schema::hasTable('log_aktivitas')) {
                DB::table('log_aktivitas')->delete();
            }
        });
    }

    public function down(): void
    {
        // Data operasional yang sudah dihapus tidak dikembalikan otomatis.
    }
};
