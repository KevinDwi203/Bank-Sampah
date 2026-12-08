<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JenisSampah extends Model
{
    use HasFactory;

    protected $table = 'jenis_sampah';

    public const MATRIX_KODES = ['GP', 'BP', 'KD', 'KL', 'GB', 'BE1', 'BE2', 'DP', 'HVS', 'KB', 'BU', 'PK', 'AL'];

    /**
     * Memetakan kode/nama jenis sampah ke salah satu kode kolom matriks standar (GP..AL).
     */
    public static function resolveMatrixKode(?string $kode, ?string $nama): ?string
    {
        $compactKode = strtoupper((string) preg_replace('/[^a-zA-Z0-9]/', '', (string) $kode));
        $kodeAliases = [
            'GP' => 'GP',
            'BP' => 'BP',
            'KD' => 'KD',
            'KL' => 'KL',
            'GB' => 'GB',
            'BE1' => 'BE1', 'B1' => 'BE1', 'BS1' => 'BE1', 'BESI1' => 'BE1', 'BEI' => 'BE1',
            'BE2' => 'BE2', 'B2' => 'BE2', 'BS2' => 'BE2', 'BESI2' => 'BE2', 'BEII' => 'BE2',
            'DP' => 'DP',
            'HVS' => 'HVS',
            'KB' => 'KB',
            'BU' => 'BU',
            'PK' => 'PK',
            'AL' => 'AL',
        ];

        if ($compactKode !== '' && isset($kodeAliases[$compactKode])) {
            return $kodeAliases[$compactKode];
        }

        $cleanNama = strtolower(trim((string) preg_replace('/\s+/', ' ', (string) $nama)));
        $compactNama = (string) preg_replace('/[^a-z0-9]/', '', $cleanNama);

        $namaAliases = [
            'gelas plastik' => 'GP', 'gelasplastik' => 'GP',
            'botol plastik' => 'BP', 'botolplastik' => 'BP',
            'kardus' => 'KD',
            'kaleng' => 'KL',
            'gebrus' => 'GB',
            'besi 1' => 'BE1', 'besi1' => 'BE1', 'besi i' => 'BE1', 'besisatu' => 'BE1', 'besi satu' => 'BE1',
            'besi 2' => 'BE2', 'besi2' => 'BE2', 'besi ii' => 'BE2', 'besidua' => 'BE2', 'besi dua' => 'BE2',
            'duplek' => 'DP', 'dupleks' => 'DP', 'duplex' => 'DP',
            'kertas hvs' => 'HVS', 'kertashvs' => 'HVS', 'hvs' => 'HVS',
            'kertas buram' => 'KB', 'kertasburam' => 'KB', 'buram' => 'KB',
            'buku' => 'BU',
            'plastik keras' => 'PK', 'plastikkeras' => 'PK',
            'aluminium' => 'AL', 'alumunium' => 'AL',
        ];

        return $namaAliases[$cleanNama] ?? $namaAliases[$compactNama] ?? null;
    }

    protected $fillable = [
        'tipe',
        'nama',
        'kode',
        'ikon',
        'kategori',
        'harga_asli_kg',
        'harga_warga_kg',
        'poin_kg',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'harga_asli_kg' => 'decimal:2',
            'harga_warga_kg' => 'decimal:2',
            'poin_kg' => 'integer',
            'aktif' => 'boolean',
        ];
    }

    public function transaksi(): HasMany
    {
        return $this->hasMany(Transaksi::class, 'jenis_id');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function scopeWarga($query)
    {
        return $query->where('tipe', 'warga');
    }

    public function scopeAsli($query)
    {
        return $query->where('tipe', 'asli');
    }

    public function scopeKategori($query, string $kategori)
    {
        return $query->where('kategori', $kategori);
    }

    public function getHargaAsliFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_asli_kg, 0, ',', '.');
    }

    public function getHargaWargaFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->harga_warga_kg, 0, ',', '.');
    }
}