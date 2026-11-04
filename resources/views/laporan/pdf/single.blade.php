<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan {{ $laporan->kode }} - {{ Setting::get('nama_utama', 'Bank Sampah') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            margin: 0;
            padding: 20px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #2e7d32;
            padding-bottom: 12px;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            color: #2e7d32;
            font-weight: 700;
            letter-spacing: 0.5px;
        }
        .header h2 {
            margin: 4px 0 0;
            font-size: 13px;
            font-weight: normal;
            color: #475569;
        }
        .doc-title {
            text-align: center;
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin: 0 0 16px 0;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-card {
            width: 100%;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 3px 6px;
            vertical-align: top;
            font-size: 11px;
            border: none;
        }
        .meta-label {
            width: 120px;
            color: #64748b;
            font-weight: 600;
        }
        .meta-colon {
            width: 12px;
            color: #64748b;
        }
        .meta-value {
            color: #0f172a;
            font-weight: 600;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            margin: 16px 0 8px;
            color: #166534;
        }
        table.items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.items-table th, table.items-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            font-size: 11px;
        }
        table.items-table th {
            background: #2e7d32;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
        }
        table.items-table tr:nth-child(even) td {
            background: #f8fafc;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .total-row td {
            font-weight: bold;
            background: #e8f5e9 !important;
            border-top: 2px solid #2e7d32;
            color: #166534;
            font-size: 11.5px;
        }
        .note-box {
            border: 1px dashed #cbd5e1;
            background: #fafafa;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 10.5px;
            margin-bottom: 24px;
            color: #475569;
        }
        .sign {
            width: 100%;
            margin-top: 36px;
            border: none;
        }
        .sign td {
            border: none;
            text-align: center;
            width: 33%;
            padding: 0 10px;
            vertical-align: top;
        }
        .sign .title {
            font-size: 11px;
            font-weight: 600;
            color: #334155;
            margin-bottom: 60px;
        }
        .sign .name {
            border-top: 1px solid #334155;
            padding-top: 4px;
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }
        .footer-note {
            font-size: 9px;
            color: #94a3b8;
            margin-top: 28px;
            text-align: right;
            border-top: 1px dotted #e2e8f0;
            padding-top: 4px;
        }
        @page {
            margin: 14mm 12mm;
            size: A4 portrait;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ Setting::get('nama_utama', 'Bank Sampah') }}</h1>
        <h2>{{ Setting::get('subjudul', 'Hijau Lestari') }}</h2>
    </div>

    <div class="doc-title">Laporan Sampah</div>

    <div class="meta-card">
        <table class="meta-table">
            <tr>
                <td class="meta-label">Nomor Laporan</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $laporan->kode }}</td>
                <td class="meta-label">Tanggal</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ formatDate($laporan->tanggal) }}</td>
            </tr>
            <tr>
                <td class="meta-label">Keterangan</td>
                <td class="meta-colon">:</td>
                <td class="meta-value" colspan="4">{{ $laporan->keterangan }}</td>
            </tr>
            <tr>
                <td class="meta-label">Petugas Pencatat</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $laporan->user->nama ?? '-' }}</td>
                <td class="meta-label">Waktu Dibuat</td>
                <td class="meta-colon">:</td>
                <td class="meta-value">{{ $laporan->created_at->format('d/m/Y H:i') }} WIB</td>
            </tr>
        </table>
    </div>

    <div class="section-title">Rincian Jenis Sampah:</div>
    <table class="items-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 35px;">No.</th>
                <th>Jenis Sampah</th>
                <th class="text-right" style="width: 100px;">Berat (Kg)</th>
                <th class="text-right" style="width: 110px;">Harga Satuan</th>
                <th class="text-right" style="width: 120px;">Subtotal Nilai</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($laporan->items as $index => $item)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $item->nama_jenis }}</strong>
                        @if ($item->jenisSampah)
                            <span style="color:#64748b; font-size:10px;">({{ $item->jenisSampah->kode }})</span>
                        @endif
                    </td>
                    <td class="text-right">{{ number_format($item->berat_kg, 2, ',', '.') }} kg</td>
                    <td class="text-right">{{ formatRupiah($item->harga_kg) }}</td>
                    <td class="text-right"><strong>{{ formatRupiah($item->subtotal) }}</strong></td>
                </tr>
            @endforeach
            <tr class="total-row">
                <td colspan="2" class="text-center">TOTAL KESELURUHAN</td>
                <td class="text-right">{{ number_format($laporan->total_berat_kg, 2, ',', '.') }} kg</td>
                <td class="text-right">—</td>
                <td class="text-right">{{ formatRupiah($laporan->total_nilai) }}</td>
            </tr>
        </tbody>
    </table>

    @if ($laporan->catatan)
        <div class="note-box">
            <strong>Catatan:</strong> {{ $laporan->catatan }}
        </div>
    @endif

    <table class="sign">
        <tr>
            <td>
                <div class="title">Petugas Pencatat</div>
                <div class="name">{{ $laporan->user->nama ?? 'Petugas' }}</div>
            </td>
            <td>
                <div class="title">Bendahara</div>
                <div class="name">( ........................................ )</div>
            </td>
            <td>
                <div class="title">Kepala Bank Sampah</div>
                <div class="name">( ........................................ )</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen dicetak pada: {{ now()->locale('id')->isoFormat('dddd, D MMMM YYYY HH:mm') }} WIB &nbsp;|&nbsp; Kode: {{ $laporan->kode }}
    </div>
</body>
</html>
