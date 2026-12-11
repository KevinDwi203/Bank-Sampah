<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use App\Models\Transaksi;
use App\Models\Penarikan;
use App\Models\JenisSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        Nasabah::perbaruiStatusJikaPerlu();
        $tahun = (int) $request->get('tahun', now()->year);
        $stats = $this->getDashboardStats();
        $grafikBulanan = $this->getGrafikBulanan($tahun);
        $komposisiJenis = $this->getKomposisiJenis();

        $years = Transaksi::selesai()
            ->pluck('tanggal')
            ->filter()
            ->map(fn($d) => (int) $d->format('Y'))
            ->push(now()->year)
            ->push(now()->year - 1)
            ->push($tahun)
            ->unique()
            ->sortDesc()
            ->values();

        return view('dashboard', compact(
            'stats',
            'grafikBulanan',
            'komposisiJenis',
            'tahun',
            'years'
        ));
    }

    protected function getDashboardStats(): array
    {
        $totalNasabahAktif = Nasabah::aktif()->count();
        $totalNasabah = Nasabah::count();
        $totalSampahSemua = Transaksi::selesai()->sum('berat_kg');
        $totalSampahBulanIni = Transaksi::selesai()->bulanIni()->sum('berat_kg');
        $totalSampahMingguIni = Transaksi::selesai()->mingguIni()->sum('berat_kg');
        $transaksiMingguIni = Transaksi::selesai()->mingguIni()->count();
        $totalNilaiBulanIni = Transaksi::selesai()->bulanIni()->sum('total');
        $totalSaldo = Nasabah::sum('saldo');
        $nasabahBaruBulanIni = Nasabah::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)->count();
        $nasabahTidakAktif = Nasabah::tidakAktif()->count();

        return [
            'total_nasabah' => $totalNasabah,
            'total_nasabah_aktif' => $totalNasabahAktif,
            'total_sampah_semua' => $totalSampahSemua,
            'total_sampah_bulan_ini' => $totalSampahBulanIni,
            'total_sampah_minggu_ini' => $totalSampahMingguIni,
            'transaksi_minggu_ini' => $transaksiMingguIni,
            'total_nilai_bulan_ini' => $totalNilaiBulanIni,
            'total_saldo' => $totalSaldo,
            'nasabah_baru_bulan_ini' => $nasabahBaruBulanIni,
            'nasabah_tidak_aktif' => $nasabahTidakAktif,
        ];
    }

    protected function getGrafikBulanan(int $tahun): array
    {
        $rows = Transaksi::selesai()
            ->whereYear('tanggal', $tahun)
            ->get(['tanggal', 'berat_kg']);

        $kgPerBulan = array_fill(1, 12, 0.0);
        foreach ($rows as $row) {
            if ($row->tanggal) {
                $bulan = (int) $row->tanggal->format('n');
                $kgPerBulan[$bulan] += (float) $row->berat_kg;
            }
        }

        $result = [];
        for ($i = 1; $i <= 12; $i++) {
            $result[] = [
                'bulan' => str_pad((string)$i, 2, '0', STR_PAD_LEFT),
                'kg' => round($kgPerBulan[$i], 2),
            ];
        }
        return $result;
    }

    protected function getKomposisiJenis(): array
    {
        $jenisWarga = JenisSampah::aktif()
            ->warga()
            ->orderBy('nama')
            ->get();

        if ($jenisWarga->isEmpty()) {
            return [];
        }

        $totalsByJenis = Transaksi::selesai()
            ->whereIn('jenis_id', $jenisWarga->pluck('id'))
            ->selectRaw('jenis_id, COALESCE(SUM(berat_kg), 0) as kg, COALESCE(SUM(total), 0) as nilai')
            ->groupBy('jenis_id')
            ->get()
            ->keyBy('jenis_id');

        return $jenisWarga->map(function (JenisSampah $jenis) use ($totalsByJenis) {
            $agg = $totalsByJenis->get($jenis->id);

            return [
                'nama' => $jenis->nama,
                'ikon' => $jenis->ikon ?: '♻️',
                'kategori' => $jenis->kategori ?: $jenis->nama,
                'kg' => (float) ($agg?->kg ?? 0),
                'nilai' => (float) ($agg?->nilai ?? 0),
            ];
        })
        ->sort(function (array $a, array $b) {
            if ($a['kg'] !== $b['kg']) {
                return $b['kg'] <=> $a['kg'];
            }
            return strcasecmp($a['nama'], $b['nama']);
        })
        ->values()
        ->toArray();
    }

}