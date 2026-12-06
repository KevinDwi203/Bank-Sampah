<?php

namespace App\Http\Controllers;

use App\Models\JenisSampah;
use App\Models\LaporanItem;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JenisSampahController extends Controller
{
    public function index(Request $request)
    {
        $tab = $this->resolveTab($request->get('tab'));

        $jenisSampah = JenisSampah::query()
            ->where('tipe', $tab)
            ->when($request->filled('status'), fn($q) => $q->where('aktif', $request->status === 'aktif'))
            ->when($request->filled('q'), fn($q) => $q->where(function ($sub) use ($request) {
                $s = trim($request->q);
                $sub->where('nama', 'like', "%{$s}%")->orWhere('kode', 'like', "%{$s}%");
            }))
            ->orderByDesc('aktif')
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
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('jenis_sampah', 'nama')->where(fn($q) => $q->where('tipe', $tab)),
            ],
            'kode' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('jenis_sampah', 'kode')->where(fn($q) => $q->where('tipe', $tab)),
            ],
            'ikon' => 'nullable|string|max:10',
            'harga_asli_kg' => 'nullable|numeric|min:0',
            'harga_warga_kg' => 'nullable|numeric|min:0',
            'aktif' => 'boolean',
        ]);

        $kode = $request->filled('kode') ? trim($request->kode) : null;

        JenisSampah::create([
            'tipe' => $tab,
            'nama' => trim($request->nama),
            'kode' => $kode,
            'ikon' => $request->ikon ?: '♻️',
            'kategori' => trim($request->nama),
            'harga_asli_kg' => $tab === 'asli' ? (float) ($request->harga_asli_kg ?? 0) : 0,
            'harga_warga_kg' => $tab === 'warga' ? (float) ($request->harga_warga_kg ?? 0) : 0,
            'poin_kg' => 1,
            'aktif' => $request->boolean('aktif'),
        ]);

        return redirect()->route('jenis-sampah.index', ['tab' => $tab])
            ->with('success', 'Jenis sampah berhasil ditambahkan');
    }

    public function edit(Request $request, JenisSampah $jenisSampah)
    {
        $tab = $jenisSampah->tipe ?: $this->resolveTab($request->get('tab'));

        return view('jenis-sampah.edit', compact('jenisSampah', 'tab'));
    }

    public function update(Request $request, JenisSampah $jenisSampah)
    {
        $tab = $jenisSampah->tipe ?: $this->resolveTab($request->input('tab'));

        $request->validate([
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('jenis_sampah', 'nama')->where(fn($q) => $q->where('tipe', $tab))->ignore($jenisSampah->id),
            ],
            'kode' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('jenis_sampah', 'kode')->where(fn($q) => $q->where('tipe', $tab))->ignore($jenisSampah->id),
            ],
            'ikon' => 'nullable|string|max:10',
            'harga_asli_kg' => 'nullable|numeric|min:0',
            'harga_warga_kg' => 'nullable|numeric|min:0',
            'aktif' => 'boolean',
        ]);

        $kode = $request->filled('kode') ? trim($request->kode) : null;

        $payload = [
            'nama' => trim($request->nama),
            'kode' => $kode,
            'ikon' => $request->ikon ?: '♻️',
            'kategori' => trim($request->nama),
            'aktif' => $request->boolean('aktif'),
        ];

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

        $tab = $jenisSampah->tipe ?: 'warga';
        $jenisSampah->delete();
        return redirect()->route('jenis-sampah.index', ['tab' => $tab])->with('success', 'Jenis sampah berhasil dihapus');
    }

    protected function resolveTab(?string $tab): string
    {
        return in_array($tab, ['warga', 'asli'], true) ? $tab : 'warga';
    }
}
