@extends('layouts.app')

@section('title', 'Riwayat Transaksi')
@section('pageTitle', 'Riwayat Transaksi')

@section('content')
<div class="transaksi-full-layout">
    <!-- STAT MINI -->
    <div class="grid-3" style="margin-bottom:24px;">
        <div class="stat-card green">
            <div class="stat-icon green">📦</div>
            <div class="stat-info">
                <h3>{{ $stats['setoran_hari_ini'] }}</h3>
                <p>Setoran Hari Ini</p>
            </div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-icon yellow">⚖️</div>
            <div class="stat-info">
                <h3>{{ number_format($stats['berat_hari_ini'], 1, ',', '.') }} kg</h3>
                <p>Berat Hari Ini</p>
            </div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon blue">💵</div>
            <div class="stat-info">
                <h3>{{ formatRupiah($stats['nilai_hari_ini']) }}</h3>
                <p>Nilai Hari Ini</p>
            </div>
        </div>
    </div>

    <!-- FILTER & PENCARIAN -->
    <div class="card transaksi-filter-card">
        <div class="card-header" style="flex-wrap: wrap; gap: 12px;">
            <div class="card-title"><span>🔍</span> Filter &amp; Pencarian Riwayat</div>
            <a href="{{ route('riwayat.create') }}" class="btn btn-primary">➕ Transaksi Baru</a>
        </div>

        <div style="padding: 16px 20px;">
            <form method="GET" action="{{ route('riwayat.index') }}" id="filterForm">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; align-items: end;">
                    <!-- Pencarian -->
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 12px;">Cari Nasabah / No. Kartu / Kode</label>
                        <div class="input-group" style="margin: 0;">
                            <span class="input-icon">🔍</span>
                            <input type="text" class="form-control" name="q" id="searchSetor" placeholder="Nama, No. Kartu, Kode..." value="{{ request('q') }}">
                        </div>
                    </div>

                    <!-- Dari Tanggal -->
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 12px;">Dari Tanggal</label>
                        <input type="date" class="form-control" name="dari" id="filterDari" value="{{ request('dari') }}">
                    </div>

                    <!-- Sampai Tanggal -->
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 12px;">Sampai Tanggal</label>
                        <input type="date" class="form-control" name="sampai" id="filterSampai" value="{{ request('sampai') }}">
                    </div>

                    <!-- Jenis Sampah -->
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 12px;">Jenis Sampah</label>
                        <select class="form-control" name="jenis" id="filterJenis">
                            <option value="">Semua Jenis</option>
                            @foreach ($jenisSampah as $j)
                                <option value="{{ $j->nama }}" {{ request('jenis') === $j->nama ? 'selected' : '' }}>
                                    {{ $j->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 12px;">Status</label>
                        <select class="form-control" name="status" id="filterStatus">
                            <option value="">Semua Status</option>
                            <option value="Selesai" {{ request('status') === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                            <option value="Pending" {{ request('status') === 'Pending' ? 'selected' : '' }}>Pending</option>
                            <option value="Dibatalkan" {{ request('status') === 'Dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                        </select>
                    </div>

                    <!-- Tombol Filter -->
                    <div style="display: flex; gap: 8px;">
                        <button type="submit" class="btn btn-primary" style="flex: 1; padding: 9px 16px;">Terapkan</button>
                        <a href="{{ route('riwayat.index') }}" class="btn btn-outline" style="padding: 9px 14px;" title="Reset Filter">Reset</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- TOOLBAR AKSI CEPAT & SUMMARY -->
    <div class="transaksi-toolbar">
        <div>
            <span style="font-weight: 600; color: #1e293b; font-size: 15px;">
                Daftar Riwayat Transaksi per Tanggal
            </span>
            <span style="font-size: 12.5px; color: var(--text-muted); margin-left: 8px;">
                ({{ $transaksi->total() }} total transaksi ditemukan)
            </span>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" class="btn btn-outline" id="btnExpandAll" style="font-size: 12px; padding: 6px 12px;">
                ➕ Buka Semua
            </button>
            <button type="button" class="btn btn-outline" id="btnCollapseAll" style="font-size: 12px; padding: 6px 12px;">
                ➖ Tutup Semua
            </button>
        </div>
    </div>

    <!-- PENGELOMPOKAN TRANSAKSI BERDASARKAN TANGGAL -->
    <div id="transaksiGroupsContainer">
        @forelse ($groupedTransaksi as $tanggalStr => $items)
            @php
                $formattedDate = $tanggalStr !== 'Tanpa Tanggal'
                    ? \Carbon\Carbon::parse($tanggalStr)->locale('id')->isoFormat('dddd, D MMMM YYYY')
                    : 'Tanpa Tanggal';
                $groupTotalKg = $items->sum('berat_kg');
                $groupTotalNilai = $items->sum('total');
                $groupCount = $items->count();
            @endphp

            <div class="transaksi-date-group is-open">
                <!-- ACCORDION HEADER -->
                <div class="date-group-header">
                    <div class="date-group-title-wrap">
                        <div class="date-group-chevron">
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M6 9l6 6 6-6"/>
                            </svg>
                        </div>
                        <div class="date-group-title">
                            <span>📅</span> {{ $formattedDate }}
                        </div>
                        <span class="date-group-count">{{ $groupCount }} Transaksi</span>
                    </div>

                    <div class="date-group-stats">
                        <span class="date-stat-badge weight" title="Total berat sampah pada tanggal ini">
                            <span>⚖️</span> {{ number_format($groupTotalKg, 2, ',', '.') }} kg
                        </span>
                        <span class="date-stat-badge value" title="Total perputaran uang pada tanggal ini">
                            <span>💰</span> {{ formatRupiah($groupTotalNilai) }}
                        </span>
                    </div>
                </div>

                <!-- ACCORDION BODY (TABEL TRANSAKSI TANGGAL INI) -->
                <div class="date-group-body">
                    <div class="transaksi-inner-table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 40px; text-align: center;">No</th>
                                    <th>Kode</th>
                                    <th>No. Kartu</th>
                                    <th>Nama Nasabah</th>
                                    <th>Jenis Sampah</th>
                                    <th style="text-align: right;">Berat (Kg)</th>
                                    <th style="text-align: right;">Harga Warga/Kg</th>
                                    <th style="text-align: right;">Total Nilai</th>
                                    <th style="text-align: center;">Status</th>
                                    <th style="text-align: center; width: 90px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $index => $t)
                                    <tr>
                                        <td style="text-align: center; color: var(--text-muted); font-size: 12px;">{{ $index + 1 }}</td>
                                        <td><strong>{{ $t->kode }}</strong></td>
                                        <td><span style="font-weight: 600; color: #1e40af;">{{ $t->nasabah->kode ?? $t->nasabah->nomor_kartu ?? '-' }}</span></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 8px;">
                                                <span style="display: inline-flex; align-items: center; justify-content: center; width: 26px; height: 26px; background: #e8f5e9; border-radius: 50%; font-size: 13px;">👤</span>
                                                <strong>{{ $t->nasabah->nama ?? 'Nasabah' }}</strong>
                                            </div>
                                        </td>
                                        <td>
                                            @if ($t->jenisSampah)
                                                <span>{{ $t->jenisSampah->ikon ?? '♻️' }} {{ $t->jenisSampah->nama }}</span>
                                            @else
                                                <span style="color: var(--text-muted);">Lainnya</span>
                                            @endif
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: #15803d;">
                                            {{ number_format($t->berat_kg, 2, ',', '.') }} kg
                                        </td>
                                        <td style="text-align: right;">
                                            {{ formatRupiah($t->harga_warga_kg) }}
                                        </td>
                                        <td style="text-align: right; font-weight: 700; color: var(--primary);">
                                            {{ formatRupiah($t->total) }}
                                        </td>
                                        <td style="text-align: center;">
                                            <span class="badge-status {{ $t->status === 'Selesai' ? 'success' : ($t->status === 'Pending' ? 'warning' : 'danger') }}">
                                                ● {{ $t->status }}
                                            </span>
                                        </td>
                                        <td style="text-align: center;">
                                            <a href="{{ route('riwayat.show', $t) }}" class="btn-icon" title="Lihat Detail Transaksi">👁️</a>
                                            <form action="{{ route('riwayat.destroy', $t) }}" method="POST" style="display: inline; margin-left: 6px;" onsubmit="return confirm('Hapus transaksi {{ $t->kode }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-icon" title="Hapus Transaksi" style="background: none; border: none; cursor: pointer;">🗑️</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @empty
            <div class="card" style="text-align: center; padding: 60px 20px;">
                <div style="font-size: 40px; margin-bottom: 12px;">📋</div>
                <h4 style="color: #334155; margin-bottom: 6px;">Tidak ada riwayat transaksi ditemukan</h4>
                <p style="color: var(--text-muted); font-size: 13.5px; margin: 0 0 16px 0;">
                    Cobalah mengubah filter pencarian atau tanggal, atau tambahkan transaksi setoran baru.
                </p>
                <a href="{{ route('riwayat.create') }}" class="btn btn-primary">➕ Tambah Transaksi Sekarang</a>
            </div>
        @endforelse
    </div>

    <!-- VERTICAL SLIDE PAGINATION -->
    <div style="margin-top: 20px;">
        {{ $transaksi->links() }}
    </div>
</div>
@endsection
