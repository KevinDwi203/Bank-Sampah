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
        $perPage = 5; // 5 tanggal pembukuan per halaman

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

        // Ambil daftar tanggal unik yang memiliki transaksi sesuai filter
        $distinctDates = (clone $baseQuery)
            ->select('tanggal')
            ->distinct()
            ->orderByDesc('tanggal')
            ->pluck('tanggal')
            ->map(function ($d) {
                return $d instanceof \Carbon\Carbon ? $d->format('Y-m-d') : (string)$d;
            })
            ->filter()
            ->values();

        $totalDates = $distinctDates->count();
        $currentDates = $distinctDates->forPage($page, $perPage);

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

        $dateTables = [];

        if ($currentDates->isNotEmpty()) {
            // Ambil seluruh transaksi untuk tanggal-tanggal di halaman ini sesuai filter
            $transaksis = (clone $baseQuery)
                ->with(['nasabah', 'jenisSampah'])
                ->where(function ($q) use ($currentDates) {
                    foreach ($currentDates as $d) {
                        $q->orWhereDate('tanggal', $d);
                    }
                })
                ->orderBy('nasabah_id')
                ->get();

            $groupedByDate = $transaksis->groupBy(function ($tr) {
                return $tr->tanggal ? $tr->tanggal->format('Y-m-d') : '';
            });

            foreach ($currentDates as $dateStr) {
                $trForDate = $groupedByDate->get($dateStr, collect());
                if ($trForDate->isEmpty()) continue;

                // Kelompokkan per nasabah di tanggal ini
                $groupedByNasabah = $trForDate->groupBy('nasabah_id');

                $rowsForDate = [];
                $sumKgDate = array_fill_keys($urutanJenis, 0.0);
                $sumLainnyaBeratDate = 0.0;
                $sumLainnyaTotalDate = 0.0;
                $totalBeratDate = 0.0;
                $totalSaldoDate = 0.0;

                foreach ($groupedByNasabah as $nasabahId => $items) {
                    $nasabah = $items->first()->nasabah;
                    $beratPerJenis = array_fill_keys($urutanJenis, 0.0);
                    $lainnyaList = [];
                    $nasabahBerat = 0.0;
                    $nasabahSaldo = 0.0;
                    $ids = [];
                    $cleanItems = [];

                    foreach ($items as $tr) {
                        $ids[] = $tr->id;
                        $berat = (float) $tr->berat_kg;
                        $total = (float) $tr->total;
                        $nasabahBerat += $berat;
                        $nasabahSaldo += $total;

                        $kode = $tr->jenisSampah ? strtoupper(trim($tr->jenisSampah->kode ?? '')) : '';
                        if (!$kode && $tr->jenisSampah) {
                            $kode = $namaMap[$tr->jenisSampah->nama] ?? '';
                        }

                        if ($kode && in_array($kode, $urutanJenis, true)) {
                            $beratPerJenis[$kode] += $berat;
                            $sumKgDate[$kode] += $berat;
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

                    $sumLainnyaBeratDate += $lainnyaBerat;
                    $sumLainnyaTotalDate += $lainnyaTotal;
                    $totalBeratDate += $nasabahBerat;
                    $totalSaldoDate += $nasabahSaldo;

                    $rowsForDate[] = [
                        'nasabah' => $nasabah,
                        'kartu' => $nasabah->nomor_kartu ?? $nasabah->kode ?? '-',
                        'berat' => $beratPerJenis,
                        'lainnya_nama' => $lainnyaNama,
                        'lainnya_berat' => $lainnyaBerat,
                        'lainnya_total' => $lainnyaTotal,
                        'total_berat' => $nasabahBerat,
                        'total_saldo' => $nasabahSaldo,
                        'ids' => $ids,
                        'items' => $cleanItems,
                    ];
                }

                $carbonDate = \Carbon\Carbon::parse($dateStr);
                $dateTables[] = [
                    'tanggal' => $dateStr,
                    'carbon' => $carbonDate,
                    'formatted_date' => $carbonDate->locale('id')->isoFormat('dddd, D MMMM YYYY'),
                    'short_date' => $carbonDate->locale('id')->isoFormat('D MMMM YYYY'),
                    'rows' => $rowsForDate,
                    'nasabah_count' => count($rowsForDate),
                    'sum_kg' => $sumKgDate,
                    'sum_lainnya_berat' => $sumLainnyaBeratDate,
                    'sum_lainnya_total' => $sumLainnyaTotalDate,
                    'total_berat' => $totalBeratDate,
                    'total_saldo' => $totalSaldoDate,
                ];
            }
        }

        $paginatedDates = new LengthAwarePaginator(
            $dateTables,
            $totalDates,
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $transaksi = $paginatedDates;
        $jenisSampah = JenisSampah::aktif()->orderBy('nama')->get();
        $stats = $this->getStatsHariIni();

        return view('transaksi.index', compact(
            'paginatedDates',
            'transaksi',
            'jenisSampah',
            'stats',
            'urutanJenis',
            'totalDates'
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

        $hasLainnyaAny = $request->filled('lainnya.jenis')
            || (float) ($request->input('lainnya.berat_kg') ?? 0) > 0;

        $hasLainnya = $request->filled('lainnya.jenis')
            && $request->filled('lainnya.berat_kg')
            && $request->filled('lainnya.harga_kg')
            && (float) $request->input('lainnya.berat_kg') > 0;

        if ($hasLainnyaAny && !$hasLainnya) {
            return back()
                ->withErrors([
                    'lainnya' => 'Untuk jenis sampah lainnya, isi nama jenis, berat (> 0), dan harga/kg secara lengkap.'
                ])
                ->withInput();
        }

        if ($validItems->isEmpty() && !$hasLainnya) {
            return back()
                ->withErrors([
                    'items' => 'Minimal satu berat harus lebih dari 0'
                ])
                ->withInput();
        }

        $isDummy = auth()->check() ? (bool) auth()->user()->is_dummy : false;

        DB::transaction(function () use ($request, $validItems, $hasLainnya, $isDummy) {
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
                    'is_dummy' => $isDummy,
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
                    'is_dummy' => $isDummy,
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
     * Nomor urut terakhir dari kode TRxxx (lintas dummy & non-dummy agar kode unik tidak bentrok).
     */
    protected function lastSequence(): int
    {
        $codes = Transaksi::withoutGlobalScopes()
            ->where('kode', 'like', 'TR%')
            ->pluck('kode');

        $max = 0;
        foreach ($codes as $code) {
            $num = substr((string) $code, 2);
            if (is_numeric($num)) {
                $max = max($max, (int) $num);
            }
        }

        return $max;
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
            $nasabah = Nasabah::lockForUpdate()->findOrFail($transaksi->nasabah_id);
            $oldStatus = $transaksi->status;
            $newStatus = $request->status;

            $transaksi->update(['status' => $newStatus]);

            if ($oldStatus === 'Selesai' && $newStatus !== 'Selesai') {
                $nasabah->saldo = max(0, (float) $nasabah->saldo - (float) $transaksi->total);
                $nasabah->poin = max(0, (int) $nasabah->poin - (int) $transaksi->poin_dapat);
                $nasabah->save();
                $nasabah->updateStatusOtomatis();
            } elseif ($oldStatus !== 'Selesai' && $newStatus === 'Selesai') {
                $nasabah->increment('saldo', $transaksi->total);
                $nasabah->increment('poin', $transaksi->poin_dapat);
                $nasabah->updateStatusOtomatis();
            }
        });

        return back()->with('success', 'Status transaksi diperbarui');
    }

    public function destroy(Transaksi $transaksi)
    {
        DB::transaction(function () use ($transaksi) {
            $nasabah = Nasabah::lockForUpdate()->findOrFail($transaksi->nasabah_id);
            $wasSelesai = $transaksi->status === 'Selesai';
            $total = (float) $transaksi->total;
            $poin = (int) $transaksi->poin_dapat;

            $transaksi->delete();

            if ($wasSelesai) {
                $nasabah->saldo = max(0, (float) $nasabah->saldo - $total);
                $nasabah->poin = max(0, (int) $nasabah->poin - $poin);
                $nasabah->save();
                $nasabah->updateStatusOtomatis();
            }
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
            $nasabahIds = $transaksis->pluck('nasabah_id')->unique()->filter();
            $nasabahs = Nasabah::lockForUpdate()->whereIn('id', $nasabahIds)->get()->keyBy('id');

            foreach ($transaksis as $tr) {
                if ($tr->status === 'Selesai' && isset($nasabahs[$tr->nasabah_id])) {
                    $n = $nasabahs[$tr->nasabah_id];
                    $n->saldo = max(0, (float) $n->saldo - (float) $tr->total);
                    $n->poin = max(0, (int) $n->poin - (int) $tr->poin_dapat);
                }
            }

            Transaksi::whereIn('id', $request->ids)->delete();

            foreach ($nasabahs as $n) {
                $n->save();
                $n->updateStatusOtomatis();
            }
        });

        return back()->with(
            'success',
            count($request->ids) . ' transaksi dihapus'
        );
    }
}
