<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Nasabah;
use App\Models\JenisSampah;
use App\Models\Setting;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            JenisSampahSeeder::class,
            SettingSeeder::class,
        ]);
    }
}

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['username' => 'admin', 'nama' => 'Admin Utama', 'role' => 'Administrator', 'password' => 'admin123', 'is_dummy' => false],
            ['username' => 'petugas', 'nama' => 'Budi Santoso', 'role' => 'Petugas', 'password' => 'petugas123', 'is_dummy' => false],
            // Akun Pengujian
            ['username' => 'testadmin', 'nama' => 'Admin Penguji', 'role' => 'Administrator', 'password' => 'admin123', 'is_dummy' => true],
            ['username' => 'testpetugas', 'nama' => 'Petugas Penguji', 'role' => 'Petugas', 'password' => 'petugas123', 'is_dummy' => true],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['username' => $userData['username']],
                [
                    'nama' => $userData['nama'],
                    'role' => $userData['role'],
                    'password' => $userData['password'],
                    'aktif' => true,
                    'is_dummy' => $userData['is_dummy'],
                ]
            );
        }
    }
}

class JenisSampahSeeder extends Seeder
{
    public function run(): void
    {
        // Dikosongkan agar admin menginput jenis dan harga sampah secara manual.
    }
}

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'nama_utama', 'value' => 'Bank Sampah', 'type' => 'string', 'group' => 'identitas', 'description' => 'Nama utama bank sampah'],
            ['key' => 'subjudul', 'value' => 'Hijau Lestari', 'type' => 'string', 'group' => 'identitas', 'description' => 'Subjudul/Tagline'],
            ['key' => 'title_kecil', 'value' => '', 'type' => 'string', 'group' => 'identitas', 'description' => 'Tulisan kecil di header'],
            ['key' => 'alamat', 'value' => 'Jl. Raya No. 123, Desa Sukamaju', 'type' => 'string', 'group' => 'identitas', 'description' => 'Alamat lengkap'],
            ['key' => 'telepon', 'value' => '0812-3456-7890', 'type' => 'string', 'group' => 'identitas', 'description' => 'Nomor telepon'],
            ['key' => 'email', 'value' => 'banksampah@example.com', 'type' => 'string', 'group' => 'identitas', 'description' => 'Email'],
            ['key' => 'nomor_rekening', 'value' => '', 'type' => 'string', 'group' => 'identitas', 'description' => 'Nomor rekening bank'],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}