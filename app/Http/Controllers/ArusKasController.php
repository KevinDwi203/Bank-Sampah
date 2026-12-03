<?php

namespace App\Http\Controllers;

use App\Models\ArusKas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ArusKasController extends Controller
{
    public function index(Request $request)
    {
        $query = ArusKas::with('user');

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('keterangan', 'like', "%{$search}%")
                    ->orWhere('catatan', 'like', "%{$search}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }

        $arusKas = (clone $query)->latest('tanggal')->latest('id')->paginate(20)->withQueryString();

        $totalMasuk = (float) (clone $query)->sum('masuk');
        $totalKeluar = (float) (clone $query)->sum('keluar');

        // Hitung saldo awal sebelum tanggal 'dari' hanya jika filter 'dari' diisi tanpa filter teks/kategori
        $saldoAwal = 0.0;
        if ($request->filled('dari') && !$request->filled('q') && !$request->filled('kategori')) {
            $saldoAwal = (float) ArusKas::whereDate('tanggal', '<', $request->dari)->sum('masuk')
                - (float) ArusKas::whereDate('tanggal', '<', $request->dari)->sum('keluar');
        }

        $stats = [
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_akhir' => $saldoAwal + $totalMasuk - $totalKeluar,
        ];

        return view('arus-kas.index', compact('arusKas', 'stats'));
    }

    public function create()
    {
        return view('arus-kas.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'keterangan' => 'required|string|max:255',
            'kategori' => 'required|in:pengeluaran_operasional,pembayaran_pengurus,pembelian_peralatan,biaya_transport,biaya_konsumsi,lainnya',
            'masuk' => 'nullable|numeric|min:0',
            'keluar' => 'nullable|numeric|min:0',
            'catatan' => 'nullable|string',
        ]);

        $masuk = (float) ($request->masuk ?? 0);
        $keluar = (float) ($request->keluar ?? 0);

        if ($masuk <= 0 && $keluar <= 0) {
            return back()->withErrors(['masuk' => 'Isi minimal nominal masuk atau keluar lebih dari 0'])->withInput();
        }

        $isDummy = auth()->check() ? (bool) auth()->user()->is_dummy : false;

        DB::transaction(function () use ($request, $masuk, $keluar, $isDummy) {
            ArusKas::create([
                'tanggal' => $request->tanggal,
                'keterangan' => $request->keterangan,
                'kategori' => $request->kategori,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'saldo' => 0,
                'catatan' => $request->catatan,
                'user_id' => auth()->id(),
                'is_dummy' => $isDummy,
            ]);

            $this->updateSaldoBerikutnya($request->tanggal);
        });

        return redirect()->route('arus-kas.index')->with('success', 'Arus kas berhasil ditambahkan');
    }

    public function edit(ArusKas $arusKas)
    {
        return view('arus-kas.edit', compact('arusKas'));
    }

    public function update(Request $request, ArusKas $arusKas)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'keterangan' => 'required|string|max:255',
            'kategori' => 'required|in:pengeluaran_operasional,pembayaran_pengurus,pembelian_peralatan,biaya_transport,biaya_konsumsi,lainnya',
            'masuk' => 'nullable|numeric|min:0',
            'keluar' => 'nullable|numeric|min:0',
            'catatan' => 'nullable|string',
        ]);

        $masuk = (float) ($request->masuk ?? 0);
        $keluar = (float) ($request->keluar ?? 0);

        if ($masuk <= 0 && $keluar <= 0) {
            return back()->withErrors(['masuk' => 'Isi minimal nominal masuk atau keluar lebih dari 0'])->withInput();
        }

        $tanggalLama = $arusKas->tanggal ? $arusKas->tanggal->format('Y-m-d') : $request->tanggal;
        $tanggalBaru = date('Y-m-d', strtotime($request->tanggal));
        $earliest = $tanggalLama < $tanggalBaru ? $tanggalLama : $tanggalBaru;

        DB::transaction(function () use ($request, $arusKas, $masuk, $keluar, $earliest) {
            $arusKas->update([
                'tanggal' => $request->tanggal,
                'keterangan' => $request->keterangan,
                'kategori' => $request->kategori,
                'masuk' => $masuk,
                'keluar' => $keluar,
                'catatan' => $request->catatan,
            ]);

            $this->updateSaldoBerikutnya($earliest);
        });

        return redirect()->route('arus-kas.index')->with('success', 'Arus kas berhasil diperbarui');
    }

    public function destroy(ArusKas $arusKas)
    {
        $tanggal = $arusKas->tanggal ? $arusKas->tanggal->format('Y-m-d') : now()->format('Y-m-d');

        DB::transaction(function () use ($arusKas, $tanggal) {
            $arusKas->delete();
            $this->updateSaldoBerikutnya($tanggal);
        });

        return back()->with('success', 'Arus kas dihapus');
    }

    protected function updateSaldoBerikutnya(string $dariTanggal): void
    {
        $records = ArusKas::whereDate('tanggal', '>=', $dariTanggal)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $saldo = (float) ArusKas::whereDate('tanggal', '<', $dariTanggal)->sum('masuk')
            - (float) ArusKas::whereDate('tanggal', '<', $dariTanggal)->sum('keluar');

        foreach ($records as $record) {
            $saldo += (float) $record->masuk - (float) $record->keluar;
            $record->update(['saldo' => $saldo]);
        }
    }
}
