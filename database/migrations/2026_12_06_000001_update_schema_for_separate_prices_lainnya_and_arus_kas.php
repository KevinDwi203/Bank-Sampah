<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Jenis Sampah: pisahkan katalog 'warga' dan 'asli' agar independen (tidak saling sinkron)
        if (Schema::hasTable('jenis_sampah')) {
            Schema::table('jenis_sampah', function (Blueprint $table) {
                if (!Schema::hasColumn('jenis_sampah', 'tipe')) {
                    $table->string('tipe', 20)->default('warga')->after('id')->index();
                }
            });

            // Ganti unique index tunggal (nama, kode) menjadi komposit per tipe (['tipe', 'nama'], ['tipe', 'kode'])
            try {
                Schema::table('jenis_sampah', function (Blueprint $table) {
                    $table->dropUnique('jenis_sampah_nama_unique');
                });
            } catch (\Throwable $e) {
                // Index mungkin sudah dihapus sebelumnya
            }

            try {
                Schema::table('jenis_sampah', function (Blueprint $table) {
                    $table->dropUnique('jenis_sampah_kode_unique');
                });
            } catch (\Throwable $e) {
                // Index mungkin sudah dihapus sebelumnya
            }

            try {
                Schema::table('jenis_sampah', function (Blueprint $table) {
                    $table->unique(['tipe', 'nama'], 'jenis_sampah_tipe_nama_unique');
                    $table->unique(['tipe', 'kode'], 'jenis_sampah_tipe_kode_unique');
                });
            } catch (\Throwable $e) {
                // Abaikan jika index komposit sudah ada
            }
        }

        // 2. Transaksi: tambah kolom nama_jenis untuk item "Lainnya" tanpa menambah ke master jenis_sampah
        if (Schema::hasTable('transaksi') && !Schema::hasColumn('transaksi', 'nama_jenis')) {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->string('nama_jenis', 100)->nullable()->after('jenis_id');
            });
        }

        // 3. Arus Kas: ubah kategori dari ENUM ke VARCHAR agar mendukung daftar kategori baru + relasi penarikan_id
        if (Schema::hasTable('arus_kas')) {
            if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE arus_kas MODIFY kategori VARCHAR(60) NOT NULL DEFAULT 'biaya_operasional'");
            }

            if (!Schema::hasColumn('arus_kas', 'penarikan_id')) {
                Schema::table('arus_kas', function (Blueprint $table) {
                    $table->foreignId('penarikan_id')->nullable()->after('user_id')->constrained('penarikan')->cascadeOnDelete();
                });
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('arus_kas') && Schema::hasColumn('arus_kas', 'penarikan_id')) {
            Schema::table('arus_kas', function (Blueprint $table) {
                $table->dropConstrainedForeignId('penarikan_id');
            });
        }

        if (Schema::hasTable('transaksi') && Schema::hasColumn('transaksi', 'nama_jenis')) {
            Schema::table('transaksi', function (Blueprint $table) {
                $table->dropColumn('nama_jenis');
            });
        }
    }
};
