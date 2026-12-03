@extends('layouts.app')

@section('title', 'Harga Sampah')
@section('pageTitle', 'Harga Sampah')

@section('content')
    <!-- TAB SWITCHER HARGA SAMPAH -->
    <div class="harga-tabs-bar" style="display:flex; gap:10px; margin-bottom:20px; flex-wrap:wrap;">
        <a href="{{ route('jenis-sampah.index', array_filter(['tab' => 'warga', 'q' => request('q'), 'status' => request('status')])) }}"
           class="harga-tab-btn {{ $tab === 'warga' ? 'active' : '' }}">
            <span>👥</span> Daftar Harga ke Warga
        </a>
        <a href="{{ route('jenis-sampah.index', array_filter(['tab' => 'asli', 'q' => request('q'), 'status' => request('status')])) }}"
           class="harga-tab-btn {{ $tab === 'asli' ? 'active' : '' }}">
            <span>💰</span> Daftar Harga Asli
        </a>
    </div>

    <div class="card">
        <div class="card-header" style="flex-wrap:wrap; gap:12px;">
            <div class="card-title">
                @if ($tab === 'asli')
                    <span>💰</span> Daftar Harga Asli (Internal / Penjualan Pengepul)
                @else
                    <span>👥</span> Daftar Harga ke Warga (Setoran Nasabah)
                @endif
            </div>
            <a href="{{ route('jenis-sampah.create', ['tab' => $tab]) }}" class="btn btn-primary">＋ Tambah Jenis</a>
        </div>

        <div class="search-bar" style="flex-wrap:wrap; gap:10px;">
            <div class="search-input-wrap">
                <span class="search-icon">🔍</span>
                <input type="text" id="searchJenis" placeholder="Cari nama atau kode jenis sampah..." value="{{ request('q') }}" onkeydown="if(event.key==='Enter'){applyFilterJenis()}">
            </div>
            <select class="form-control" style="width:auto; padding:8px 12px; font-size:13px;" id="filterStatusJenis" onchange="applyFilterJenis()">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="nonaktif" {{ request('status') === 'nonaktif' ? 'selected' : '' }}>Tidak Aktif</option>
            </select>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Ikon</th>
                        <th>Nama Jenis</th>
                        <th>Kategori</th>
                        <th>{{ $tab === 'asli' ? 'Harga Asli / kg (Rp)' : 'Harga ke Warga / kg (Rp)' }}</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jenisSampah as $j)
                        @php
                            $field = $tab === 'asli' ? 'harga_asli_kg' : 'harga_warga_kg';
                            $hargaSaatIni = (float) $j->{$field};
                        @endphp
                        <tr>
                            <td><strong>{{ $j->kode ?? '-' }}</strong></td>
                            <td style="font-size:20px;">{{ $j->ikon ?? '♻️' }}</td>
                            <td><strong>{{ $j->nama }}</strong></td>
                            <td><span class="trash-tag {{ strtolower(str_replace(' ', '-', $j->kategori ?? 'lainnya')) }}">{{ $j->kategori }}</span></td>
                            <td>
                                <form action="{{ route('jenis-sampah.updateHarga', $j) }}" method="POST" style="display:inline-flex; align-items:center; gap:6px;">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="field" value="{{ $field }}">
                                    <input type="hidden" name="q" value="{{ request('q') }}">
                                    <input type="hidden" name="status" value="{{ request('status') }}">
                                    <input type="number"
                                           name="harga"
                                           class="form-control"
                                           value="{{ (int) $hargaSaatIni == $hargaSaatIni ? (int) $hargaSaatIni : $hargaSaatIni }}"
                                           min="0"
                                           step="50"
                                           style="width:130px; padding:6px 10px; font-size:13px; font-weight:600;"
                                           required>
                                    <button type="submit" class="btn btn-primary" style="padding:6px 10px; font-size:12px;" title="Simpan Harga">💾</button>
                                </form>
                            </td>
                            <td>
                                <span class="badge-status {{ $j->aktif ? 'success' : 'danger' }}">
                                    ● {{ $j->aktif ? 'Aktif' : 'Tidak Aktif' }}
                                </span>
                            </td>
                            <td>
                                <a href="{{ route('jenis-sampah.edit', [$j, 'tab' => $tab]) }}" class="btn-icon" title="Edit Detail">✏️</a>
                                <form action="{{ route('jenis-sampah.destroy', $j) }}" method="POST" style="display:inline; margin-left:8px;" onsubmit="return confirm(@js($j->transaksi()->exists() ? 'Jenis ini memiliki transaksi. Status akan diubah jadi tidak aktif.' : 'Hapus jenis sampah ini?'))">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn-icon" title="Hapus" style="background:none; border:none; cursor:pointer;">🗑️</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" style="text-align:center; padding:44px; color:var(--text-muted);">
                                Belum ada jenis dan harga sampah.<br>
                                <a href="{{ route('jenis-sampah.create', ['tab' => $tab]) }}" class="btn btn-primary" style="margin-top:12px; display:inline-block;">＋ Tambah Jenis Sampah</a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <div class="pagination-info">{{ $jenisSampah->total() }} jenis</div>
            <div class="pagination-btns">
                {{ $jenisSampah->links() }}
            </div>
        </div>
    </div>

    <style>
        .harga-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 18px;
            border-radius: 10px;
            background: #ffffff;
            border: 1px solid var(--border);
            color: var(--text-dark);
            font-weight: 600;
            font-size: 13.5px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }
        .harga-tab-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
        }
        .harga-tab-btn.active {
            background: var(--primary);
            border-color: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(46, 125, 50, 0.25);
        }
    </style>
@endsection

@push('scripts')
<script>
    function applyFilterJenis() {
        const q = document.getElementById('searchJenis').value.trim();
        const status = document.getElementById('filterStatusJenis').value;
        const params = new URLSearchParams();
        params.set('tab', @json($tab));
        if (q) params.set('q', q);
        if (status) params.set('status', status);
        window.location.href = '{{ route('jenis-sampah.index') }}?' + params.toString();
    }
</script>
@endpush
