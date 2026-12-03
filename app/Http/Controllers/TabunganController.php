<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use App\Models\Transaksi;
use App\Models\Penarikan;
use Illuminate\Http\Request;

class TabunganController extends Controller
{
    public function index(Request $request)
    {
        Nasabah::perbaruiStatusJikaPerlu();

        $query = Nasabah::withSum('transaksiSelesai as total_setoran', 'total')
            ->withSum('penarikanSelesai as total_penarikan', 'jumlah');

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('kode', 'like', "%{$search}%")
                    ->orWhere('nomor_kartu', 'like', "%{$search}%")
                    ->orWhere('telepon', 'like', "%{$search}%");
            });
        }

        $nasabah = $query->orderBy('nama')->paginate(20)->withQueryString();

        $stats = [
            'total_saldo' => Nasabah::sum('saldo'),
            'uang_masuk_bulan_ini' => Transaksi::selesai()->bulanIni()->sum('total'),
            'uang_ditarik_bulan_ini' => Penarikan::selesai()->bulanIni()->sum('jumlah'),
            'nasabah_aktif' => Nasabah::aktif()->count(),
            'nasabah_tidak_aktif' => Nasabah::tidakAktif()->count(),
        ];

        return view('tabungan.index', compact('nasabah', 'stats'));
    }

    public function show(Nasabah $nasabah)
    {
        $nasabah->loadSum('transaksiSelesai as total_setoran', 'total')
            ->loadSum('penarikanSelesai as total_penarikan', 'jumlah');

        $transaksi = $nasabah->transaksiSelesai()
            ->with('jenisSampah')
            ->latest('tanggal')
            ->latest('id')
            ->paginate(15, ['*'], 'transaksi_page')
            ->withQueryString();

        $penarikan = $nasabah->penarikanSelesai()
            ->latest('tanggal')
            ->latest('id')
            ->paginate(15, ['*'], 'penarikan_page')
            ->withQueryString();

        return view('tabungan.show', compact('nasabah', 'transaksi', 'penarikan'));
    }
}