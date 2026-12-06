<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Traits\HasDummyScope;

class ArusKas extends Model
{
    use HasFactory, HasDummyScope;

    protected $table = 'arus_kas';

    public const KATEGORI_LIST = [
        'pemasukan_petugas' => 'Pemasukan Petugas',
        'pembayaran_nasabah' => 'Pembayaran Nasabah',
        'pembayaran_pengurus' => 'Pembayaran Pengurus',
        'biaya_operasional' => 'Biaya Operasional',
        'biaya_konsumsi' => 'Biaya Konsumsi',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'tanggal',
        'keterangan',
        'kategori',
        'masuk',
        'keluar',
        'saldo',
        'catatan',
        'user_id',
        'penarikan_id',
        'is_dummy',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'masuk' => 'decimal:2',
            'keluar' => 'decimal:2',
            'saldo' => 'decimal:2',
            'is_dummy' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function penarikan(): BelongsTo
    {
        return $this->belongsTo(Penarikan::class);
    }

    public function scopePeriode($query, $dari, $sampai)
    {
        return $query->whereBetween('tanggal', [$dari, $sampai]);
    }

    public function scopeBulanIni($query)
    {
        return $query->whereMonth('tanggal', now()->month)
            ->whereYear('tanggal', now()->year);
    }

    public function getMasukFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->masuk, 0, ',', '.');
    }

    public function getKeluarFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->keluar, 0, ',', '.');
    }

    public function getSaldoFormattedAttribute(): string
    {
        return 'Rp ' . number_format($this->saldo, 0, ',', '.');
    }

    public function getKategoriLabelAttribute(): string
    {
        if (isset(self::KATEGORI_LIST[$this->kategori])) {
            return self::KATEGORI_LIST[$this->kategori];
        }

        return match ($this->kategori) {
            'pengeluaran_operasional' => 'Biaya Operasional',
            'pembelian_peralatan' => 'Pembelian Peralatan',
            'biaya_transport' => 'Biaya Transport',
            default => $this->kategori,
        };
    }

    /**
     * Hitung ulang kolom saldo beruntun mulai dari tanggal tertentu ke depan.
     */
    public static function recalculateSaldoFromDate(string $dariTanggal): void
    {
        $records = static::whereDate('tanggal', '>=', $dariTanggal)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $saldo = (float) static::whereDate('tanggal', '<', $dariTanggal)->sum('masuk')
            - (float) static::whereDate('tanggal', '<', $dariTanggal)->sum('keluar');

        foreach ($records as $record) {
            $saldo += (float) $record->masuk - (float) $record->keluar;
            $record->update(['saldo' => $saldo]);
        }
    }
}
