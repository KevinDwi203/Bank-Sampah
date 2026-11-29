@extends('layouts.app')

@section('title', 'Rekap Semua Bulan')
@section('pageTitle', 'Rekap Semua Bulan')

@section('content')
<div class="rekap-bulan-layout">
    <!-- FILTER PERIODE TAHUN & SUMBER DATA -->
    <div class="card" style="margin-bottom: 24px;">
        <div class="card-header" style="flex-wrap: wrap; gap: 12px;">
            <div class="card-title"><span>📅</span> Filter Rekapitulasi Tahunan</div>
            <a href="{{ route('laporan.index') }}" class="btn btn-outline" style="font-size: 13px;">📝 Buka Laporan Manual</a>
        </div>
        <div style="padding: 16px 20px;">
            <form method="GET" action="{{ route('laporan.semua-bulan') }}" id="filterForm">
                <div style="display: flex; gap: 16px; align-items: end; flex-wrap: wrap;">
                    <!-- Pilih Tahun -->
                    <div class="form-group" style="margin: 0; min-width: 140px;">
                        <label class="form-label" style="font-size: 12px;">Tahun</label>
                        <select class="form-control" name="tahun" id="filterTahun" onchange="document.getElementById('filterForm').submit()">
                            @foreach ($years as $y)
                                <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>
                                    Tahun {{ $y }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Pilih Sumber Data -->
                    <div class="form-group" style="margin: 0; min-width: 220px;">
                        <label class="form-label" style="font-size: 12px;">Sumber Data Rekap</label>
                        <select class="form-control" name="sumber" id="filterSumber" onchange="document.getElementById('filterForm').submit()">
                            <option value="transaksi" {{ $sumber === 'transaksi' ? 'selected' : '' }}>Setoran Sampah (Transaksi Warga)</option>
                            <option value="laporan" {{ $sumber === 'laporan' ? 'selected' : '' }}>Laporan Penjualan Manual</option>
                            <option value="semua" {{ $sumber === 'semua' ? 'selected' : '' }}>Semua Data (Gabungan)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary" style="padding: 9px 18px;">Terapkan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- STAT RINGKASAN TAHUNAN -->
    <div class="grid-3" style="margin-bottom: 24px;">
        <div class="stat-card green">
            <div class="stat-icon green">♻️</div>
            <div class="stat-info">
                <h3>{{ number_format($grandTotalBerat, 2, ',', '.') }} kg</h3>
                <p>Total Berat Seluruh Bulan ({{ $tahun }})</p>
            </div>
        </div>
        <div class="stat-card blue">
            <div class="stat-icon blue">💵</div>
            <div class="stat-info">
                <h3>{{ formatRupiah($grandTotalSaldo) }}</h3>
                <p>Total Nilai Perputaran Uang ({{ $tahun }})</p>
            </div>
        </div>
        <div class="stat-card yellow">
            <div class="stat-icon yellow">🗓️</div>
            <div class="stat-info">
                <h3>{{ $bulanAktifCount }} Bulan</h3>
                <p>Bulan Beroperasi di Tahun {{ $tahun }}</p>
            </div>
        </div>
    </div>

    <!-- TABEL UTAMA REKAPAN SEMUA BULAN (MATRIKS EXCEL STYLE TANPA NASABAH) -->
    <div class="card matrix-table-card" style="margin-bottom: 24px;">
        <div class="card-header" style="flex-wrap: wrap; gap: 12px; background: #f8fafc; border-bottom: 2px solid #86efac;">
            <div class="card-title" style="display: flex; align-items: center; gap: 8px; font-size: 16px; color: #166534;">
                <span style="font-size: 20px;">📊</span>
                <span>Tabel Rekapitulasi Laporan Seluruh Bulan — Tahun <strong>{{ $tahun }}</strong></span>
            </div>
            <div style="font-size: 12.5px; color: var(--text-muted);">
                Sumber: <strong>{{ $sumber === 'laporan' ? 'Laporan Manual' : ($sumber === 'semua' ? 'Gabungan' : 'Setoran Warga') }}</strong>
            </div>
        </div>

        <div class="table-wrapper matrix-table-wrapper">
            <table class="table-matrix">
                <thead>
                    <!-- BARIS 1: HEADER UTAMA (HIJAU) -->
                    <tr class="matrix-head-top">
                        <th rowspan="2" class="th-green col-no">No</th>
                        <th rowspan="2" class="th-green col-bulan">Bulan</th>
                        <th colspan="13" class="th-green-center">Jenis Sampah/Kg</th>
                        <th colspan="3" class="th-green-center">Lainnya</th>
                        <th rowspan="2" class="th-green col-total-berat">Total Berat</th>
                        <th rowspan="2" class="th-green col-jumlah-saldo">Jumlah Saldo</th>
                        <th rowspan="2" class="th-green col-total">TOTAL</th>
                    </tr>
                    <!-- BARIS 2: SUB-HEADER (KUNING & BIRU) -->
                    <tr class="matrix-head-sub">
                        {{-- 13 Kolom Jenis Sampah Standar (Kuning) --}}
                        <th class="th-yellow" title="Gelas Plastik">GP</th>
                        <th class="th-yellow" title="Botol Plastik">BP</th>
                        <th class="th-yellow" title="Kardus">KD</th>
                        <th class="th-yellow" title="Kaleng">KL</th>
                        <th class="th-yellow" title="Gebrus">GB</th>
                        <th class="th-yellow" title="Besi 1">BE1</th>
                        <th class="th-yellow" title="Besi 2">BE2</th>
                        <th class="th-yellow" title="Duplek">DP</th>
                        <th class="th-yellow" title="Kertas HVS">HVS</th>
                        <th class="th-yellow" title="Kertas Buram">KB</th>
                        <th class="th-yellow" title="Buku">BU</th>
                        <th class="th-yellow" title="Plastik Keras">PK</th>
                        <th class="th-yellow" title="Aluminium">AL</th>
                        {{-- 3 Kolom Lainnya (Biru) --}}
                        <th class="th-blue" title="Nama Jenis Lainnya">Jenis</th>
                        <th class="th-blue" title="Berat (Kg) Lainnya">Berat</th>
                        <th class="th-blue" title="Total Nilai (Rp) Lainnya">Total Rp</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($monthlyData as $row)
                        <tr class="matrix-row">
                            <!-- No -->
                            <td class="text-center cell-no">
                                {{ $row['no'] }}
                            </td>

                            <!-- Nama Bulan -->
                            <td class="cell-bulan">
                                <strong>{{ $row['bulan'] }}</strong>
                            </td>

                            <!-- 13 Kolom Jenis Sampah Standar -->
                            @foreach ($urutanJenis as $kode)
                                @php $val = (float) ($row['berat'][$kode] ?? 0); @endphp
                                <td class="text-center cell-num {{ $val > 0 ? 'has-weight-yellow' : 'cell-dash' }}">
                                    {{ $val > 0 ? number_format($val, 2, ',', '.') : '' }}
                                </td>
                            @endforeach

                            <!-- 3 Kolom Kategori Lainnya -->
                            <td class="cell-text {{ $row['lainnya_nama'] ? 'has-weight-blue' : 'cell-dash' }}" title="{{ $row['lainnya_nama'] }}">
                                {{ $row['lainnya_nama'] ?: '' }}
                            </td>
                            <td class="text-center cell-num {{ $row['lainnya_berat'] > 0 ? 'has-weight-blue' : 'cell-dash' }}">
                                {{ $row['lainnya_berat'] > 0 ? number_format($row['lainnya_berat'], 2, ',', '.') : '' }}
                            </td>
                            <td class="text-right cell-rp {{ $row['lainnya_total'] > 0 ? 'has-weight-blue' : 'cell-dash' }}">
                                {{ $row['lainnya_total'] > 0 ? formatRupiah($row['lainnya_total']) : '' }}
                            </td>

                            <!-- Total Berat (kg) -->
                            <td class="text-right cell-total-berat">
                                <strong>{{ $row['total_berat'] > 0 ? number_format($row['total_berat'], 2, ',', '.') : '' }}</strong>
                            </td>

                            <!-- Jumlah Saldo (Rp) -->
                            <td class="text-right cell-jumlah-saldo">
                                <strong>{{ $row['total_saldo'] > 0 ? formatRupiah($row['total_saldo']) : '' }}</strong>
                            </td>

                            <!-- TOTAL (Rp) -->
                            <td class="text-right cell-total-rp">
                                <strong>{{ $row['total_saldo'] > 0 ? formatRupiah($row['total_saldo']) : '' }}</strong>
                            </td>
                        </tr>
                    @endforeach
                </tbody>

                <!-- FOOTER REKAPITULASI TAHUNAN -->
                <tfoot>
                    <tr class="matrix-foot">
                        <td colspan="2" class="text-center foot-label">
                            <strong>TOTAL KESELURUHAN ({{ $tahun }})</strong>
                        </td>
                        @foreach ($urutanJenis as $kode)
                            <td class="text-center foot-val">
                                {{ $grandTotalKg[$kode] > 0 ? number_format($grandTotalKg[$kode], 2, ',', '.') : '-' }}
                            </td>
                        @endforeach
                        <td class="text-center foot-val">-</td>
                        <td class="text-center foot-val">
                            {{ $grandLainnyaBerat > 0 ? number_format($grandLainnyaBerat, 2, ',', '.') : '-' }}
                        </td>
                        <td class="text-right foot-val">
                            {{ $grandLainnyaTotal > 0 ? formatRupiah($grandLainnyaTotal) : '-' }}
                        </td>
                        <td class="text-right foot-total-berat">
                            <strong>{{ number_format($grandTotalBerat, 2, ',', '.') }}</strong>
                        </td>
                        <td class="text-right foot-jumlah-saldo">
                            <strong>{{ formatRupiah($grandTotalSaldo) }}</strong>
                        </td>
                        <td class="text-right foot-total-rp">
                            <strong>{{ formatRupiah($grandTotalSaldo) }}</strong>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<style>
/* ===================================================
   STYLING TABEL MATRIKS REKAP SEMUA BULAN (EXCEL STYLE)
   =================================================== */

.matrix-table-card {
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border);
    overflow: hidden;
}

.matrix-table-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    width: 100%;
}

.table-matrix {
    width: 100%;
    min-width: 1240px;
    border-collapse: collapse;
    font-size: 12.5px;
    background: #fff;
    white-space: nowrap;
}

/* Headers Top */
.table-matrix thead th {
    padding: 8px 6px;
    font-size: 12px;
    line-height: 1.25;
    text-transform: uppercase;
    box-sizing: border-box;
}

/* Header Warna Hijau Sesuai Gambar Excel (#a9d08e) */
.table-matrix th.th-green,
.table-matrix th.th-green-center {
    background-color: #a9d08e !important;
    color: #14360e !important;
    border: 1px solid #70ad47 !important;
    font-weight: 700;
    text-align: center;
    vertical-align: middle;
}

/* Sub-header Jenis Sampah Kuning (#ffe599) */
.table-matrix th.th-yellow {
    background-color: #ffe599 !important;
    color: #7f6000 !important;
    border: 1px solid #d6b656 !important;
    font-weight: 700;
    text-align: center;
    min-width: 52px;
}

/* Sub-header Lainnya Biru Muda (#b4c6e7) */
.table-matrix th.th-blue {
    background-color: #b4c6e7 !important;
    color: #1b365d !important;
    border: 1px solid #8ea9db !important;
    font-weight: 700;
    text-align: center;
    min-width: 65px;
}

/* Lebar Kolom */
.table-matrix .col-no { min-width: 44px; }
.table-matrix .col-bulan { min-width: 130px; }
.table-matrix .col-total-berat { min-width: 95px; }
.table-matrix .col-jumlah-saldo { min-width: 115px; }
.table-matrix .col-total { min-width: 115px; }

/* Table Body Cells */
.table-matrix td {
    padding: 7px 8px;
    border: 1px solid #d1d5db;
    vertical-align: middle;
}

.table-matrix tbody tr:nth-child(even) {
    background-color: #fafbf9;
}

.table-matrix tbody tr:hover {
    background-color: #ecfdf5 !important;
}

.cell-bulan {
    font-size: 13px;
    color: #1e293b;
}

/* Highlight Cell yang berisi angka setoran */
.table-matrix td.has-weight-yellow {
    background-color: #fef9c3 !important;
    color: #854d0e;
    font-weight: 600;
}

.table-matrix td.has-weight-blue {
    background-color: #eff6ff !important;
    color: #1e40af;
    font-weight: 600;
}

.table-matrix td.cell-dash {
    color: #cbd5e1;
}

.table-matrix td.cell-total-berat {
    background-color: #f0fdf4;
    color: #166534;
    font-weight: 700;
}

.table-matrix td.cell-jumlah-saldo,
.table-matrix td.cell-total-rp {
    background-color: #f7fee7;
    color: #15803d;
    font-weight: 700;
}

/* Footer Totals */
.matrix-foot td {
    background-color: #f1f5f9;
    border: 1px solid #94a3b8;
    padding: 9px 6px;
    font-weight: 700;
    font-size: 12px;
}

.matrix-foot .foot-label {
    background-color: #e2e8f0;
    color: #0f172a;
}

.matrix-foot .foot-total-berat,
.matrix-foot .foot-jumlah-saldo,
.matrix-foot .foot-total-rp {
    background-color: #dcfce7;
    color: #166534;
}

/* Utility alignments */
.text-center { text-align: center; }
.text-right { text-align: right; }
</style>
@endsection
