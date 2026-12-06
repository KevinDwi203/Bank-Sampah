<?php

namespace App\Http\Controllers;

use App\Models\ArusKas;
use App\Models\Nasabah;
use App\Models\Penarikan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PenarikanController extends Controller
{
    public function index(Request $request)
    {
        $query = Penarikan::with('nasabah');

        if ($request->filled('q')) {
            $search = trim($request->q);
            $query->where(function ($q) use ($search) {
                $q->where('kode', 'like', "%{$search}%")
                    ->orWhereHas('nasabah', function ($qn) use ($search) {
                        $qn->where('nama', 'like', "%{$search}%")
                            ->orWhere('kode', 'like', "%{$search}%")
                            ->orWhere('nomor_kartu', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('dari')) {
            $query->whereDate('tanggal', '>=', $request->dari);
        }

        if ($request->filled('sampai')) {
            $query->whereDate('tanggal', '<=', $request->sampai);
        }

        $penarikan = $query->latest('tanggal')->latest('id')->paginate(20)->withQueryString();

        $stats = [
            'bulan_ini' => Penarikan::selesai()->bulanIni()->count(),
            'total_nominal' => Penarikan::selesai()->bulanIni()->sum('jumlah'),
            'pending' => Penarikan::pending()->count(),
        ];

        return view('penarikan.index', compact('penarikan', 'stats'));
    }

    public function create()
    {
        Nasabah::perbaruiStatusJikaPerlu();
        $nasabah = Nasabah::where('saldo', '>', 0)->orderBy('nama')->get();
        return view('penarikan.create', compact('nasabah'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nasabah_id' => 'required|exists:nasabah,id',
            'jumlah' => 'required|numeric|min:1000',
            'metode' => 'required|in:Tunai,Transfer Bank',
            'catatan' => 'nullable|string',
            'tanggal' => 'required|date',
        ]);

        $error = null;

        DB::transaction(function () use ($request, &$error) {
            $nasabah = Nasabah::lockForUpdate()->findOrFail($request->nasabah_id);

            if ($nasabah->saldo < $request->jumlah) {
                $error = 'Saldo tidak mencukupi. Saldo saat ini: Rp ' . number_format($nasabah->saldo, 0, ',', '.');
                return;
            }

            $codes = Penarikan::withoutGlobalScopes()
                ->where('kode', 'like', 'WD%')
                ->pluck('kode');
            $lastNo = 0;
            foreach ($codes as $code) {
                $num = substr((string) $code, 2);
                if (is_numeric($num)) {
                    $lastNo = max($lastNo, (int) $num);
                }
            }
            $kode = 'WD' . str_pad((string) ($lastNo + 1), 3, '0', STR_PAD_LEFT);
            $isDummy = auth()->check() ? (bool) auth()->user()->is_dummy : false;

            $penarikan = Penarikan::create([
                'kode' => $kode,
                'nasabah_id' => $nasabah->id,
                'jumlah' => $request->jumlah,
                'metode' => $request->metode,
                'catatan' => $request->catatan,
                'tanggal' => $request->tanggal,
                'status' => 'Selesai',
                'is_dummy' => $isDummy,
            ]);

            $nasabah->decrement('saldo', $request->jumlah);
            $this->syncArusKasForPenarikan($penarikan, $nasabah);
        });

        if ($error) {
            return back()->withErrors(['jumlah' => $error])->withInput();
        }

        return redirect()->route('penarikan.index')->with('success', 'Penarikan berhasil diproses');
    }

    public function show(Penarikan $penarikan)
    {
        $penarikan->load('nasabah');
        return view('penarikan.show', compact('penarikan'));
    }

    public function updateStatus(Request $request, Penarikan $penarikan)
    {
        $request->validate([
            'status' => 'required|in:Pending,Selesai,Dibatalkan',
        ]);

        $error = null;

        DB::transaction(function () use ($penarikan, $request, &$error) {
            $nasabah = Nasabah::lockForUpdate()->findOrFail($penarikan->nasabah_id);
            $oldStatus = $penarikan->status;
            $newStatus = $request->status;

            if ($oldStatus === 'Selesai' && $newStatus !== 'Selesai') {
                $nasabah->increment('saldo', $penarikan->jumlah);
            } elseif ($oldStatus !== 'Selesai' && $newStatus === 'Selesai') {
                if ((float) $nasabah->saldo < (float) $penarikan->jumlah) {
                    $error = 'Saldo tidak mencukupi untuk menyelesaikan penarikan';
                    return;
                }
                $nasabah->decrement('saldo', $penarikan->jumlah);
            }

            $penarikan->update(['status' => $newStatus]);
            $this->syncArusKasForPenarikan($penarikan->fresh(), $nasabah);
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return back()->with('success', 'Status penarikan diperbarui');
    }

    public function destroy(Penarikan $penarikan)
    {
        if ($penarikan->status === 'Selesai') {
            return back()->with('error', 'Penarikan yang sudah selesai tidak bisa dihapus. Batalkan terlebih dahulu.');
        }

        $tanggal = $penarikan->tanggal ? $penarikan->tanggal->format('Y-m-d') : now()->format('Y-m-d');

        DB::transaction(function () use ($penarikan, $tanggal) {
            ArusKas::withoutGlobalScopes()->where('penarikan_id', $penarikan->id)->delete();
            $penarikan->delete();
            ArusKas::recalculateSaldoFromDate($tanggal);
        });

        return back()->with('success', 'Penarikan dihapus');
    }

    /**
     * Sinkronkan penarikan ke tabel Arus Kas ketika status = 'Selesai'.
     */
    protected function syncArusKasForPenarikan(Penarikan $penarikan, Nasabah $nasabah): void
    {
        $tanggal = $penarikan->tanggal ? $penarikan->tanggal->format('Y-m-d') : now()->format('Y-m-d');

        if ($penarikan->status === 'Selesai') {
            ArusKas::withoutGlobalScopes()->updateOrCreate(
                ['penarikan_id' => $penarikan->id],
                [
                    'tanggal' => $tanggal,
                    'kategori' => 'pembayaran_nasabah',
                    'keterangan' => "{$nasabah->nama} ({$nasabah->kode})",
                    'catatan' => $penarikan->metode,
                    'masuk' => 0,
                    'keluar' => $penarikan->jumlah,
                    'saldo' => 0,
                    'user_id' => auth()->id(),
                    'is_dummy' => (bool) $penarikan->is_dummy,
                ]
            );
        } else {
            ArusKas::withoutGlobalScopes()->where('penarikan_id', $penarikan->id)->delete();
        }

        ArusKas::recalculateSaldoFromDate($tanggal);
    }
}
