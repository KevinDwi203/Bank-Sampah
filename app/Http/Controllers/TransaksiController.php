<?php

namespace App\Http\Controllers;

use App\Models\Nasabah;
use App\Models\Transaksi;
use App\Models\JenisSampah;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;

class TransaksiController extends Controller
{
    public function index(Request $request)
    {
        $page = (int) $request->get('page', 1);
        $perPage = 25;

        // Base query transaksi dengan filter
        $baseQuery = Transaksi::query();

        if ($request->filled('q')) {
            $search = trim($request->q);

            $baseQuery->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhereHas('nasabah', function ($qn) use ($search) {
                        $qn->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('nomor_kartu', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('jenis')) {
            $baseQuery->whereHas('jenisSampah', fn($q) => $q->where('nama', $request->jenis));
        }

        if ($request->filled('status')) {
            $baseQuery->where('status', $request->status);
        }

        if ($request->filled('dari')) {
            $baseQuery->whereDate('tanggal', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $baseQuery->whereDate('tanggal', '<=', $request->sampai);
        }

        // Ambil kunjungan unik: pasangan (tanggal, nasabah_id)
        $distinctVisits = (clone $baseQuery)
            ->select('tanggal', 'nasabah_id')
            ->distinct()
            ->orderByDesc('tanggal')
            ->orderByDesc('nasabah_id')
            ->get();

        $totalVisits = $distinctVisits->count();
        $currentVisits = $distinctVisits->forPage($page, $perPage);

        $urutanJenis = ['GP', 'BP', 'KD', 'KL', 'GB', 'BE1', 'BE2', 'DP', 'HVS', 'KB', 'BU', 'PK', 'AL'];
        $namaMap = [
            'Gelas Plastik' => 'GP',
            'Botol Plastik' => 'BP',
            'Kardus' => 'KD',
            'Kaleng' => 'KL',
            'Gebrus' => 'GB',
            'Besi 1' => 'BE1',
            'Besi 2' => 'BE2',
            'Duplek' => 'DP',
            'Kertas HVS' => 'HVS',
            'Kertas Buram' => 'KB',
            'Buku' => 'BU',
            'Plastik Keras' => 'PK',
            'Aluminium' => 'AL',
        ];

        $rows = [];
        if ($currentVisits->isNotEmpty()) {
            $dates = $currentVisits->map(function ($v) {
                return $v->tanggal instanceof \Carbon\Carbon ? $v->tanggal->format('Y-m-d') : (string)$v->tanggal;
            })->unique()->values();
            $nasabahIds = $currentVisits->pluck('nasabah_id')->unique()->values();

            $transaksis = Transaksi::with(['nasabah', 'jenisSampah'])
                ->whereIn('tanggal', $dates)
                ->whereIn('nasabah_id', $nasabahIds)
                ->get();

            $groupedTr = $transaksis->groupBy(function ($tr) {
                $t = $tr->tanggal ? $tr->tanggal->format('Y-m-d') : '';
                return "{$t}|{$tr->nasabah_id}";
            });

            foreach ($currentVisits as $visit) {
                $tStr = $visit->tanggal instanceof \Carbon\Carbon ? $visit->tanggal->format('Y-m-d') : (string)$visit->tanggal;
                $key = "{$tStr}|{$visit->nasabah_id}";
                $items = $groupedTr->get($key, collect());

                if ($items->isEmpty()) continue;

                $nasabah = $items->first()->nasabah;
                $beratPerJenis = array_fill_keys($urutanJenis, 0.0);
                $lainnyaList = [];
                $totalBerat = 0.0;
                $totalSaldo = 0.0;
                $ids = [];
                $cleanItems = [];

                foreach ($items as $tr) {
                    $ids[] = $tr->id;
                    $berat = (float) $tr->berat_kg;
                    $total = (float) $tr->total;
                    $totalBerat += $berat;
                    $totalSaldo += $total;

                    $kode = $tr->jenisSampah ? strtoupper(trim($tr->jenisSampah->kode ?? '')) : '';
                    if (!$kode && $tr->jenisSampah) {
                        $kode = $namaMap[$tr->jenisSampah->nama] ?? '';
                    }

                    if ($kode && in_array($kode, $urutanJenis, true)) {
                        $beratPerJenis[$kode] += $berat;
                    } else {
                        $lainnyaList[] = [
                            'nama' => $tr->jenisSampah->nama ?? 'Lainnya',
                            'berat' => $berat,
                            'total' => $total,
                        ];
                    }

                    $cleanItems[] = [
                        'id' => $tr->id,
                        'kode' => $tr->kode,
                        'nama_jenis' => $tr->jenisSampah->nama ?? 'Lainnya',
                        'ikon' => $tr->jenisSampah->ikon ?? '♻️',
                        'berat_kg' => $berat,
                        'harga_warga_kg' => (float) $tr->harga_warga_kg,
                        'total' => $total,
                        'poin_dapat' => (int) $tr->poin_dapat,
                        'catatan' => $tr->catatan,
                        'status' => $tr->status,
                    ];
                }

                $lainnyaNama = collect($lainnyaList)->pluck('nama')->unique()->implode(', ');
                $lainnyaBerat = (float) collect($lainnyaList)->sum('berat');
                $lainnyaTotal = (float) collect($lainnyaList)->sum('total');

                $rows[] = [
                    'tanggal' => $visit->tanggal,
                    'nasabah' => $nasabah,
                    'berat' => $beratPerJenis,
                    'lainnya_nama' => $lainnyaNama,
                    'lainnya_berat' => $lainnyaBerat,
                    'lainnya_total' => $lainnyaTotal,
                    'total_berat' => $totalBerat,
                    'total_saldo' => $totalSaldo,
                    'ids' => $ids,
                    'items' => $cleanItems,
                ];
            }
        }

        $paginatedRows = new LengthAwarePaginator(
            $rows,
            $totalVisits,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $transaksi = $paginatedRows;
        $jenisSampah = JenisSampah::aktif()->orderBy('nama')->get();
        $stats = $this->getStatsHariIni();

        return view('transaksi.index', compact(
            'paginatedRows',
            'transaksi',
            'jenisSampah',
            'stats',
            'urutanJenis',
            'totalVisits'
        ));
    }

    protected function getStatsHariIni(): array
    {
        $today = now()->format('Y-m-d');

        return [
            'setoran_hari_ini' => Transaksi::selesai()->whereDate('tanggal', $today)->count(),
            'berat_hari_ini' => Transaksi::selesai()->whereDate('tanggal', $today)->sum('berat_kg'),
            'nilai_hari_ini' => Transaksi::selesai()->whereDate('tanggal', $today)->sum('total'),
        ];
    }

    public function create()
    {
        Nasabah::perbaruiStatusJikaPerlu();
        $nasabah = Nasabah::orderBy('nama')->get();
        $jenisSampah = JenisSampah::aktif()->orderBy('kategori')->orderBy('nama')->get();

        return view('transaksi.create', compact('nasabah', 'jenisSampah'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nasabah_id' => 'required|exists:nasabah,id',
            'tanggal' => 'required|date',
            'catatan' => 'nullable|string',

            'items' => 'nullable|array',
            'items.*.jenis_id' => 'required|exists:jenis_sampah,id',
            'items.*.berat_kg' => 'nullable|numeric|min:0',

            'lainnya' => 'nullable|array',
            'lainnya.jenis' => 'nullable|string|max:100',
            'lainnya.berat_kg' => 'nullable|numeric|min:0',
            'lainnya.harga_kg' => 'nullable|numeric|min:0',
        ]);

        $validItems = collect($request->input('items', []))
            ->filter(function ($item) {
                return isset($item['berat_kg'])
                    && is_numeric($item['berat_kg'])
                    && (float) $item['berat_kg'] > 0;
            })
            ->map(function ($item) {
                return [
                    'jenis_id' => $item['jenis_id'],
                    'berat_kg' => (float) $item['berat_kg'],
                ];
            })
            ->values();

        $hasLainnya = $request->filled('lainnya.jenis')
            && $request->filled('lainnya.berat_kg')
            && $request->filled('lainnya.harga_kg')
            && (float) $request->input('lainnya.berat_kg') > 0;

        if ($validItems->isEmpty() && !$hasLainnya) {
            return back()
                ->withErrors([
                    'items' => 'Minimal satu berat harus lebih dari 0'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($request, $validItems, $hasLainnya) {
            $nasabah = Nasabah::lockForUpdate()->findOrFail($request->nasabah_id);

            $totalSaldo = 0;
            $sequence = $this->lastSequence();
            $totalPoin = 0;

            foreach ($validItems as $item) {
                $jenis = JenisSampah::findOrFail($item['jenis_id']);

                $total = $item['berat_kg'] * $jenis->harga_warga_kg;
                $poinDapat = floor($jenis->poin_kg * $item['berat_kg']);

                $kode = 'TR' . str_pad(
                    (string) (++$sequence),
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                Transaksi::create([
                    'kode' => $kode,
                    'nasabah_id' => $nasabah->id,
                    'jenis_id' => $jenis->id,
                    'berat_kg' => $item['berat_kg'],
                    'harga_asli_kg' => $jenis->harga_asli_kg,
                    'harga_warga_kg' => $jenis->harga_warga_kg,
                    'total' => $total,
                    'poin_dapat' => $poinDapat,
                    'catatan' => $request->catatan,
                    'tanggal' => $request->tanggal,
                    'status' => 'Selesai',
                ]);

                $totalSaldo += $total;
                $totalPoin += $poinDapat;
            }

            if ($hasLainnya) {
                $lainnya = $request->lainnya;

                $hargaWarga = (float) $lainnya['harga_kg'];
                $beratLainnya = (float) $lainnya['berat_kg'];

                $total = $beratLainnya * $hargaWarga;
                $poinDapat = floor($beratLainnya);

                $kode = 'TR' . str_pad(
                    (string) (++$sequence),
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                $jenisLainnya = JenisSampah::firstOrCreate(
                    ['nama' => $lainnya['jenis']],
                    [
                        'kode' => Str::upper(Str::slug($lainnya['jenis'])),
                        'ikon' => '♻️',
                        'kategori' => 'Lainnya',
                        'harga_asli_kg' => $hargaWarga,
                        'harga_warga_kg' => $hargaWarga,
                        'poin_kg' => 1,
                        'aktif' => true,
                    ]
                );

                if (!$jenisLainnya->wasRecentlyCreated) {
                    $jenisLainnya->update([
                        'harga_asli_kg' => $hargaWarga,
                        'harga_warga_kg' => $hargaWarga,
                        'aktif' => true,
                    ]);
                }

                Transaksi::create([
                    'kode' => $kode,
                    'nasabah_id' => $nasabah->id,
                    'jenis_id' => $jenisLainnya->id,
                    'berat_kg' => $beratLainnya,
                    'harga_asli_kg' => $hargaWarga,
                    'harga_warga_kg' => $hargaWarga,
                    'total' => $total,
                    'poin_dapat' => $poinDapat,
                    'catatan' => $request->catatan,
                    'tanggal' => $request->tanggal,
                    'status' => 'Selesai',
                ]);

                $totalSaldo += $total;
                $totalPoin += $poinDapat;
            }

            $nasabah->increment('saldo', $totalSaldo);
            $nasabah->increment('poin', (int) $totalPoin);
            $nasabah->updateStatusOtomatis();
        });

        return redirect()
            ->route('riwayat.index')
            ->with('success', 'Setoran berhasil disimpan');
    }

    /**
     * Nomor urut terakhir dari kode TRxxx.
     */
    protected function lastSequence(): int
    {
        return (int) (
            Transaksi::where('kode', 'like', 'TR%')
                ->selectRaw('MAX(CAST(SUBSTRING(kode, 3) AS UNSIGNED)) as maks')
                ->value('maks') ?? 0
        );
    }

    public function show(Transaksi $transaksi)
    {
        $transaksi->load(['nasabah', 'jenisSampah']);

        return view('transaksi.show', compact('transaksi'));
    }

    public function updateStatus(Request $request, Transaksi $transaksi)
    {
        $request->validate([
            'status' => 'required|in:Pending,Selesai,Dibatalkan',
        ]);

        DB::transaction(function () use ($transaksi, $request) {
            $oldStatus = $transaksi->status;
            $newStatus = $request->status;

            $transaksi->update(['status' => $newStatus]);

            if ($oldStatus === 'Selesai' && $newStatus !== 'Selesai') {
                $transaksi->nasabah->decrement('saldo', $transaksi->total);
                $transaksi->nasabah->decrement('poin', $transaksi->poin_dapat);
                $transaksi->nasabah->updateStatusOtomatis();
            } elseif ($oldStatus !== 'Selesai' && $newStatus === 'Selesai') {
                $transaksi->nasabah->increment('saldo', $transaksi->total);
                $transaksi->nasabah->increment('poin', $transaksi->poin_dapat);
                $transaksi->nasabah->updateStatusOtomatis();
            }
        });

        return back()->with('success', 'Status transaksi diperbarui');
    }

    public function destroy(Transaksi $transaksi)
    {
        DB::transaction(function () use ($transaksi) {
            if ($transaksi->status === 'Selesai') {
                $transaksi->nasabah->decrement('saldo', $transaksi->total);
                $transaksi->nasabah->decrement('poin', $transaksi->poin_dapat);
                $transaksi->nasabah->updateStatusOtomatis();
            }

            $transaksi->delete();
        });

        return back()->with('success', 'Transaksi dihapus');
    }

    public function destroyBatch(Request $request)
    {
        $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'exists:transaksi,id',
        ]);

        DB::transaction(function () use ($request) {
            $transaksis = Transaksi::whereIn('id', $request->ids)->get();

            foreach ($transaksis as $tr) {
                if ($tr->status === 'Selesai') {
                    $tr->nasabah->decrement('saldo', $tr->total);
                    $tr->nasabah->decrement('poin', $tr->poin_dapat);
                }
            }

            Transaksi::whereIn('id', $request->ids)->delete();

            foreach ($transaksis as $tr) {
                $tr->nasabah->updateStatusOtomatis();
            }
        });

        return back()->with(
            'success',
            count($request->ids) . ' transaksi dihapus'
        );
    }
}
