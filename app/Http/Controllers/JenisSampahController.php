<?php

namespace App\Http\Controllers;

use App\Models\JenisSampah;
use App\Models\LaporanItem;
use Illuminate\Http\Request;

class JenisSampahController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'warga');
        if (!in_array($tab, ['warga', 'asli'], true)) {
            $tab = 'warga';
        }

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
        $tab = $request->get('tab', 'warga');
        if (!in_array($tab, ['warga', 'asli'], true)) {
            $tab = 'warga';
        }

        return view('jenis-sampah.create', compact('tab'));
    }

    public function store(Request $request)
    {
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
            'harga_asli_kg' => (float) ($request->harga_asli_kg ?? 0),
            'harga_warga_kg' => (float) ($request->harga_warga_kg ?? 0),
            'poin_kg' => 1,
            'aktif' => $request->boolean('aktif'),
        ]);

        $tab = $request->input('tab', 'warga');
        if (!in_array($tab, ['warga', 'asli'], true)) {
            $tab = 'warga';
        }

        return redirect()->route('jenis-sampah.index', ['tab' => $tab])
            ->with('success', 'Jenis sampah berhasil ditambahkan');
    }

    public function edit(Request $request, JenisSampah $jenisSampah)
    {
        $tab = $request->get('tab', 'warga');
        if (!in_array($tab, ['warga', 'asli'], true)) {
            $tab = 'warga';
        }

        return view('jenis-sampah.edit', compact('jenisSampah', 'tab'));
    }

    public function update(Request $request, JenisSampah $jenisSampah)
    {
        $request->validate([
            'nama' => 'required|string|max:100|unique:jenis_sampah,nama,' . $jenisSampah->id,
            'kode' => 'nullable|string|max:20|unique:jenis_sampah,kode,' . $jenisSampah->id,
            'ikon' => 'nullable|string|max:10',
            'kategori' => 'required|string|max:50',
            'harga_asli_kg' => 'nullable|numeric|min:0',
            'harga_warga_kg' => 'nullable|numeric|min:0',
            'aktif' => 'boolean',
        ]);

        $jenisSampah->update([
            'nama' => $request->nama,
            'kode' => $request->kode,
            'ikon' => $request->ikon ?: '♻️',
            'kategori' => $request->kategori,
            'harga_asli_kg' => (float) ($request->harga_asli_kg ?? 0),
            'harga_warga_kg' => (float) ($request->harga_warga_kg ?? 0),
            'aktif' => $request->boolean('aktif'),
        ]);

        $tab = $request->input('tab', 'warga');
        if (!in_array($tab, ['warga', 'asli'], true)) {
            $tab = 'warga';
        }

        return redirect()->route('jenis-sampah.index', ['tab' => $tab])
            ->with('success', 'Jenis sampah berhasil diperbarui');
    }

    public function updateHarga(Request $request, JenisSampah $jenisSampah)
    {
        $request->validate([
            'field' => 'required|in:harga_warga_kg,harga_asli_kg',
            'harga' => 'required|numeric|min:0',
        ]);

        $field = $request->field;
        $tab = $field === 'harga_asli_kg' ? 'asli' : 'warga';

        $jenisSampah->update([
            $field => (float) $request->harga,
        ]);

        $label = $field === 'harga_asli_kg' ? 'Harga Asli' : 'Harga ke Warga';

        return redirect()->route('jenis-sampah.index', array_filter([
            'tab' => $tab,
            'q' => $request->input('q'),
            'status' => $request->input('status'),
        ]))->with('success', "{$label} untuk {$jenisSampah->nama} berhasil diperbarui menjadi " . formatRupiah($request->harga) . '/kg');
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
}
