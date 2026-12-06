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
    <div class="card transaksi-filter-card" style="margin-bottom: 24px;">
        <div class="card-header" style="flex-wrap: wrap; gap: 12px;">
            <div class="card-title"><span>🔍</span> Filter &amp; Pencarian Riwayat</div>
            <a href="{{ route('riwayat.create') }}" class="btn btn-primary">➕ Transaksi Baru</a>
        </div>

        <div style="padding: 16px 20px;">
            <form method="GET" action="{{ route('riwayat.index') }}" id="filterForm">
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; align-items: end;">
                    <!-- Pencarian -->
                    <div class="form-group" style="margin: 0;">
                        <label class="form-label" style="font-size: 12px;">Cari Nasabah / No. Kartu / Kode</label>
                        <div class="input-group" style="margin: 0;">
                            <span class="input-icon">🔍</span>
                            <input type="text" class="form-control" name="q" id="searchSetor" placeholder="Nama, No. Kartu..." value="{{ request('q') }}">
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

    <!-- DAFTAR TABEL SETORAN PER TANGGAL -->
    <div id="transaksiTablesContainer">
        @forelse ($paginatedDates as $table)
            <div class="card matrix-date-card" style="margin-bottom: 24px;">
                <!-- JUDUL TABEL TANGGAL & STAT RINGKASAN -->
                <div class="card-header matrix-date-header" style="flex-wrap: wrap; gap: 12px; background: #f8fafc; border-bottom: 2px solid #86efac;">
                    <div class="card-title" style="display: flex; align-items: center; gap: 8px; font-size: 16px; color: #166534;">
                        <span style="font-size: 20px;">📅</span>
                        <span>Tanggal: <strong>{{ $table['formatted_date'] }}</strong></span>
                    </div>
                    <div class="date-header-badges" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="matrix-badge nasabah-badge" title="Jumlah nasabah yang menyetor pada tanggal ini">
                            <span>👥</span> <strong>{{ $table['nasabah_count'] }}</strong> Nasabah
                        </span>
                        <span class="matrix-badge weight-badge" title="Total berat sampah yang disetor pada tanggal ini">
                            <span>⚖️</span> <strong>{{ number_format($table['total_berat'], 2, ',', '.') }}</strong> kg
                        </span>
                        <span class="matrix-badge value-badge" title="Total perputaran uang setoran pada tanggal ini">
                            <span>💰</span> <strong>{{ formatRupiah($table['total_saldo']) }}</strong>
                        </span>
                    </div>
                </div>

                <!-- TABEL MATRIKS PADA TANGGAL INI (KOLOM TGL DIHAPUS, JADI JUDUL) -->
                <div class="table-wrapper matrix-table-wrapper">
                    <table class="table-matrix">
                        <thead>
                            <!-- BARIS 1: HEADER UTAMA -->
                            <tr class="matrix-head-top">
                                <th rowspan="2" class="th-green col-kartu">No. Kartu</th>
                                <th rowspan="2" class="th-green col-nasabah">Nasabah</th>
                                <th colspan="13" class="th-green-center">Jenis Sampah/Kg</th>
                                <th colspan="3" class="th-green-center">Lainnya</th>
                                <th rowspan="2" class="th-green col-total-berat">Total Berat</th>
                                <th rowspan="2" class="th-green col-jumlah-saldo">Jumlah Saldo</th>
                                <th rowspan="2" class="th-green col-total">TOTAL</th>
                                <th rowspan="2" class="th-green col-aksi">Aksi</th>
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
                            @foreach ($table['rows'] as $row)
                                <tr class="matrix-row">
                                    <!-- No. Kartu -->
                                    <td class="text-center cell-card">
                                        <strong>{{ $row['kartu'] }}</strong>
                                    </td>

                                    <!-- Nama Nasabah -->
                                    <td class="cell-nasabah">
                                        <strong>{{ $row['nasabah']->nama ?? 'Nasabah' }}</strong>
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
                                        <strong>{{ number_format($row['total_berat'], 2, ',', '.') }}</strong>
                                    </td>

                                    <!-- Jumlah Saldo (Rp) -->
                                    <td class="text-right cell-jumlah-saldo">
                                        <strong>{{ formatRupiah($row['total_saldo']) }}</strong>
                                    </td>

                                    <!-- TOTAL (Rp) -->
                                    <td class="text-right cell-total-rp">
                                        <strong>{{ formatRupiah($row['total_saldo']) }}</strong>
                                    </td>

                                    <!-- Aksi -->
                                    <td class="text-center cell-aksi">
                                        <div style="display: inline-flex; align-items: center; gap: 4px;">
                                            <button type="button" class="btn-icon-sm"
                                                data-items='@json($row["items"], JSON_HEX_APOS | JSON_HEX_QUOT)'
                                                data-nama='@json($row["nasabah"]->nama ?? "Nasabah", JSON_HEX_APOS | JSON_HEX_QUOT)'
                                                data-tanggal='@json($table["formatted_date"], JSON_HEX_APOS | JSON_HEX_QUOT)'
                                                data-kartu='@json($row["kartu"], JSON_HEX_APOS | JSON_HEX_QUOT)'
                                                onclick="openMatrixDetailFromBtn(this)"
                                                title="Lihat Rincian Setoran">
                                                👁️
                                            </button>

                                            @if ($row['nasabah'])
                                                <a href="{{ route('riwayat.editHarian', ['nasabah_id' => $row['nasabah']->id, 'tanggal' => $table['tanggal']]) }}"
                                                   class="btn-icon-sm"
                                                   title="Edit Setoran Nasabah Ini"
                                                   style="text-decoration:none;">
                                                    ✏️
                                                </a>
                                            @endif

                                            @if (auth()->user()?->role === 'Administrator')
                                                <form action="{{ route('riwayat.batch.destroy') }}" method="POST" style="display:inline;" onsubmit="return confirm('Hapus seluruh setoran {{ $row['nasabah']->nama ?? 'nasabah' }} pada tanggal ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    @foreach ($row['ids'] as $idTr)
                                                        <input type="hidden" name="ids[]" value="{{ $idTr }}">
                                                    @endforeach
                                                    <button type="submit" class="btn-icon-sm delete-btn" title="Hapus Baris Setoran">
                                                        🗑️
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                        <!-- FOOTER REKAP TANGGAL INI -->
                        <tfoot>
                            <tr class="matrix-foot">
                                <td colspan="2" class="text-center foot-label">
                                    <strong>TOTAL TANGGAL {{ strtoupper($table['short_date']) }}</strong>
                                </td>
                                @foreach ($urutanJenis as $kode)
                                    <td class="text-center foot-val">
                                        {{ $table['sum_kg'][$kode] > 0 ? number_format($table['sum_kg'][$kode], 2, ',', '.') : '-' }}
                                    </td>
                                @endforeach
                                <td class="text-center foot-val">-</td>
                                <td class="text-center foot-val">
                                    {{ $table['sum_lainnya_berat'] > 0 ? number_format($table['sum_lainnya_berat'], 2, ',', '.') : '-' }}
                                </td>
                                <td class="text-right foot-val">
                                    {{ $table['sum_lainnya_total'] > 0 ? formatRupiah($table['sum_lainnya_total']) : '-' }}
                                </td>
                                <td class="text-right foot-total-berat">
                                    <strong>{{ number_format($table['total_berat'], 2, ',', '.') }}</strong>
                                </td>
                                <td class="text-right foot-jumlah-saldo">
                                    <strong>{{ formatRupiah($table['total_saldo']) }}</strong>
                                </td>
                                <td class="text-right foot-total-rp">
                                    <strong>{{ formatRupiah($table['total_saldo']) }}</strong>
                                </td>
                                <td class="text-center foot-val">-</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        @empty
            <div class="card" style="text-align: center; padding: 48px 16px; color: var(--text-muted); margin-bottom: 24px;">
                <div style="font-size: 40px; margin-bottom: 8px;">📋</div>
                <h4 style="color: #475569; margin-bottom: 4px;">Tidak ada riwayat setoran ditemukan</h4>
                <p style="font-size: 13.5px; margin: 0 0 16px 0;">Silakan ubah filter pencarian atau tanggal, atau tambahkan transaksi setoran baru.</p>
                <a href="{{ route('riwayat.create') }}" class="btn btn-primary btn-sm">➕ Tambah Transaksi Baru</a>
            </div>
        @endforelse
    </div>

    <!-- VERTICAL SLIDE PAGINATION & SUMMARY -->
    @if ($paginatedDates->hasPages() || $totalDates > 0)
        <div class="card" style="padding: 16px 20px; display: flex; flex-direction: column; justify-content: center; align-items: center; gap: 10px; margin-top: 8px;">
            <div style="font-size: 13px; color: var(--text-muted); text-align: center;">
                Menampilkan halaman <strong>{{ $paginatedDates->currentPage() }}</strong> dari <strong>{{ $paginatedDates->lastPage() }}</strong> (Total <strong>{{ $totalDates }}</strong> tanggal pembukuan)
            </div>
            <div style="display: flex; justify-content: center; width: 100%;">
                {{ $paginatedDates->links() }}
            </div>
        </div>
    @endif
</div>

<!-- MODAL DETAIL RINCIAN SETORAN -->
<div class="modal-overlay" id="modalMatrixDetail" style="display:none;">
    <div class="modal" style="max-width: 650px; width: 92%;">
        <div class="modal-header" style="border-bottom: 2px solid #86efac; background: #f0fdf4; padding: 14px 20px; border-radius: 12px 12px 0 0;">
            <div class="modal-title" style="color: #166534; font-size: 16px; font-weight: 700;">
                <span>📦</span> Rincian Setoran Sampah
            </div>
            <button class="modal-close" type="button" onclick="closeMatrixDetail()">✕</button>
        </div>

        <div style="padding: 18px 20px;">
            <!-- Info Nasabah & Tanggal -->
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                <div>
                    <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Nasabah</span>
                    <div style="font-size: 15px; font-weight: 700; color: #1e293b;" id="modalNasabahNama">—</div>
                    <div style="font-size: 12px; color: #2563eb;" id="modalNasabahKartu">—</div>
                </div>
                <div style="text-align: right;">
                    <span style="font-size: 11px; text-transform: uppercase; color: var(--text-muted); font-weight: 600;">Tanggal Setor</span>
                    <div style="font-size: 14px; font-weight: 600; color: #1e293b;" id="modalTanggal">—</div>
                </div>
            </div>

            <!-- Tabel Item -->
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; margin-bottom: 16px;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                    <thead>
                        <tr style="background: #f1f5f9; border-bottom: 1px solid #cbd5e1; color: #475569; text-align: left;">
                            <th style="padding: 8px 12px;">Jenis Sampah</th>
                            <th style="padding: 8px 12px; text-align: right;">Berat (Kg)</th>
                            <th style="padding: 8px 12px; text-align: right;">Harga/Kg</th>
                            <th style="padding: 8px 12px; text-align: right;">Total Nilai</th>
                        </tr>
                    </thead>
                    <tbody id="modalItemRows">
                        <!-- Diisi secara dinamis lewat JS -->
                    </tbody>
                    <tfoot style="background: #f8fafc; font-weight: 700; border-top: 2px solid #cbd5e1;">
                        <tr>
                            <td style="padding: 10px 12px;">TOTAL</td>
                            <td style="padding: 10px 12px; text-align: right; color: #15803d;" id="modalTotalBerat">—</td>
                            <td style="padding: 10px 12px;"></td>
                            <td style="padding: 10px 12px; text-align: right; color: #15803d;" id="modalTotalNilai">—</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Catatan jika ada -->
            <div id="modalCatatanWrap" style="display: none; background: #fffbeb; border: 1px solid #fef3c7; border-radius: 6px; padding: 10px 14px; font-size: 12.5px; color: #92400e;">
                <strong>Catatan:</strong> <span id="modalCatatan">—</span>
            </div>
        </div>

        <div class="modal-footer" style="padding: 12px 20px; border-top: 1px solid #e2e8f0; text-align: right; background: #f8fafc; border-radius: 0 0 12px 12px;">
            <button type="button" class="btn btn-outline" onclick="closeMatrixDetail()">Tutup</button>
        </div>
    </div>
</div>

<style>
/* ===================================================
   STYLING TABEL MATRIKS PEMBUKUAN SETORAN PER TANGGAL
   =================================================== */

.matrix-date-card {
    border-radius: 12px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
    border: 1px solid var(--border);
    overflow: hidden;
}

.matrix-date-header {
    padding: 12px 20px;
}

.matrix-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    border: 1px solid transparent;
}

.nasabah-badge {
    background: #e0f2fe;
    color: #0369a1;
    border-color: #bae6fd;
}

.weight-badge {
    background: #fef9c3;
    color: #854d0e;
    border-color: #fef08a;
}

.value-badge {
    background: #dcfce7;
    color: #166534;
    border-color: #bbf7d0;
}

.matrix-table-wrapper {
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
    width: 100%;
}

.table-matrix {
    width: 100%;
    min-width: 1280px;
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
.table-matrix .col-kartu { min-width: 76px; }
.table-matrix .col-nasabah { min-width: 150px; }
.table-matrix .col-total-berat { min-width: 90px; }
.table-matrix .col-jumlah-saldo { min-width: 110px; }
.table-matrix .col-total { min-width: 110px; }
.table-matrix .col-aksi { min-width: 75px; }

/* Table Body Cells */
.table-matrix td {
    padding: 6px 8px;
    border: 1px solid #d1d5db;
    vertical-align: middle;
}

.table-matrix tbody tr:nth-child(even) {
    background-color: #fafbf9;
}

.table-matrix tbody tr:hover {
    background-color: #ecfdf5 !important;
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
    padding: 8px 6px;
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

/* Action buttons */
.btn-icon-sm {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 28px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #fff;
    cursor: pointer;
    font-size: 13px;
    transition: all 0.15s ease;
}

.btn-icon-sm:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
    transform: translateY(-1px);
}

.btn-icon-sm.delete-btn:hover {
    background: #fee2e2;
    border-color: #fca5a5;
}

/* Utility alignments */
.text-center { text-align: center; }
.text-right { text-align: right; }
</style>

@endsection

@push('scripts')
<script>
    function escapeHtml(str) {
        return String(str ?? '').replace(/[&<>"']/g, function(m) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m];
        });
    }

    function openMatrixDetailFromBtn(btn) {
        const items = JSON.parse(btn.getAttribute('data-items') || '[]');
        const nama = JSON.parse(btn.getAttribute('data-nama') || '"Nasabah"');
        const tanggal = JSON.parse(btn.getAttribute('data-tanggal') || '"-"');
        const kartu = JSON.parse(btn.getAttribute('data-kartu') || '"-"');
        showMatrixDetail(items, nama, tanggal, kartu);
    }

    function showMatrixDetail(items, nasabahNama, tanggalStr, noKartu) {
        document.getElementById('modalNasabahNama').textContent = nasabahNama || 'Nasabah';
        document.getElementById('modalNasabahKartu').textContent = 'No. Kartu: ' + (noKartu || '-');
        document.getElementById('modalTanggal').textContent = tanggalStr || '-';

        const tbody = document.getElementById('modalItemRows');
        tbody.innerHTML = '';

        let totalBerat = 0;
        let totalNilai = 0;
        let firstCatatan = '';

        if (items && items.length > 0) {
            items.forEach((it, idx) => {
                const berat = parseFloat(it.berat_kg) || 0;
                const nilai = parseFloat(it.total) || 0;

                totalBerat += berat;
                totalNilai += nilai;

                if (it.catatan && !firstCatatan) {
                    firstCatatan = it.catatan;
                }

                const tr = document.createElement('tr');
                tr.style.borderBottom = '1px solid #e2e8f0';
                tr.innerHTML = `
                    <td style="padding: 8px 12px;">
                        <span style="margin-right: 6px;">${escapeHtml(it.ikon || '♻️')}</span>
                        <strong>${escapeHtml(it.nama_jenis || 'Lainnya')}</strong>
                    </td>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 600;">
                        ${berat.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
                    </td>
                    <td style="padding: 8px 12px; text-align: right;">
                        Rp ${Math.round(it.harga_warga_kg || 0).toLocaleString('id-ID')}
                    </td>
                    <td style="padding: 8px 12px; text-align: right; font-weight: 700; color: #16a34a;">
                        Rp ${Math.round(nilai).toLocaleString('id-ID')}
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } else {
            tbody.innerHTML = '<tr><td colspan="4" style="text-align:center; padding:20px; color:#94a3b8;">Tidak ada rincian item setoran</td></tr>';
        }

        document.getElementById('modalTotalBerat').textContent = totalBerat.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' kg';
        document.getElementById('modalTotalNilai').textContent = 'Rp ' + Math.round(totalNilai).toLocaleString('id-ID');

        const catatanWrap = document.getElementById('modalCatatanWrap');
        if (firstCatatan) {
            document.getElementById('modalCatatan').textContent = firstCatatan;
            catatanWrap.style.display = 'block';
        } else {
            catatanWrap.style.display = 'none';
        }

        document.getElementById('modalMatrixDetail').style.display = 'flex';
    }

    function closeMatrixDetail() {
        document.getElementById('modalMatrixDetail').style.display = 'none';
    }

    // Tutup modal jika klik di luar overlay
    document.addEventListener('click', function(e) {
        const modal = document.getElementById('modalMatrixDetail');
        if (e.target === modal) {
            closeMatrixDetail();
        }
    });
</script>
@endpush
