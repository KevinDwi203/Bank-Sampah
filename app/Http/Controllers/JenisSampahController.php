<?php

namespace App\Http\Controllers;

use App\Models\JenisSampah;
use App\Models\LaporanItem;
use Illuminate\Http\Request;

class JenisSampahController extends Controller
{
    public function index(Request $request)
    {
        $tab = $this->resolveTab($request->get('tab'));

        $jenisSampah = JenisSampah::query()
            ->when($request->filled('status'), fn($q) => $q->where('aktif', $request->status === 'aktif'))
            ->when($request->filled('q'), fn($q) => $q->where(function ($sub) use ($request) {
                $s = trim($request->q);
                $sub->where('nama', 'like', "%{$s}%")->orWhere('kode', 'like', "%{$s}%");
            }))
            ->orderByDesc('aktif')
            ->orderBy('kategori')
            ->orderBy('nama')
            ->paginate(20)->withQueryString();

        return view('jenis-sampah.index', compact('jenisSampah', 'tab'));
    }

    public function create(Request $request)
    {
        $tab = $this->resolveTab($request->get('tab'));

        return view('jenis-sampah.create', compact('tab'));
    }

    public function store(Request $request)
    {
        $tab = $this->resolveTab($request->input('tab'));

        $request->validate([
            'nama' => 'required|string|max:100|unique:jenis_sampah,nama',
            'kode' => 'nullable|string|max:20|unique:jenis_sampah,kode',
            'ikon' => 'nullable|string|max:10',
            'kategori' => 'required|string|max:50',
            'harga_asli_kg' => 'nullable|numeric|min:0',
            'harga_warga_kg' => 'nullable|numeric|min:0',
            'aktif' => 'boolean',
        ]);

        JenisSampah::create([
            'nama' => $request->nama,
            'kode' => $request->kode,
            'ikon' => $request->ikon ?: '♻️',
            'kategori' => $request->kategori,
            'harga_asli_kg' => $tab === 'asli' ? (float) ($request->harga_asli_kg ?? 0) : 0,
            'harga_warga_kg' => $tab === 'warga' ? (float) ($request->harga_warga_kg ?? 0) : 0,
            'poin_kg' => 1,
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()->route('jenis-sampah.index', ['tab' => $tab])
            ->with('success', 'Jenis sampah berhasil ditambahkan dan disinkronkan ke kedua daftar harga');
    }

    public function edit(Request $request, JenisSampah $jenisSampah)
    {
        $tab = $this->resolveTab($request->get('tab'));

        return view('jenis-sampah.edit', compact('jenisSampah', 'tab'));
    }

    public function update(Request $request, JenisSampah $jenisSampah)
    {
        $tab = $this->resolveTab($request->input('tab'));

        $request->validate([
            'nama' => 'required|string|max:100|unique:jenis_sampah,nama,' . $jenisSampah->id,
            'kode' => 'nullable|string|max:20|unique:jenis_sampah,kode,' . $jenisSampah->id,
            'ikon' => 'nullable|string|max:10',
            'kategori' => 'required|string|max:50',
            'harga_asli_kg' => 'nullable|numeric|min:0',
            'harga_warga_kg' => 'nullable|numeric|min:0',
            'aktif' => 'boolean',
        ]);

        $payload = [
            'nama' => $request->nama,
            'kode' => $request->kode,
            'ikon' => $request->ikon ?: '♻️',
            'kategori' => $request->kategori,
            'aktif' => $request->boolean('aktif'),
        ];

        // Pisahkan pembaruan harga sesuai tab agar tidak saling menimpa
        if ($tab === 'asli') {
            $payload['harga_asli_kg'] = (float) ($request->harga_asli_kg ?? 0);
        } else {
            $payload['harga_warga_kg'] = (float) ($request->harga_warga_kg ?? 0);
        }

        $jenisSampah->update($payload);

        return redirect()->route('jenis-sampah.index', ['tab' => $tab])
            ->with('success', 'Data jenis & harga sampah berhasil diperbarui');
    }

    public function destroy(JenisSampah $jenisSampah)
    {
        if ($jenisSampah->transaksi()->exists() || LaporanItem::where('jenis_id', $jenisSampah->id)->exists()) {
            $jenisSampah->update(['aktif' => false]);
            return back()->with('warning', 'Jenis sampah memiliki riwayat transaksi atau laporan. Status diubah menjadi tidak aktif.');
        }

        $jenisSampah->delete();
        return back()->with('success', 'Jenis sampah berhasil dihapus');
    }

    protected function resolveTab(?string $tab): string
    {
        return in_array($tab, ['warga', 'asli'], true) ? $tab : 'warga';
    }
}
