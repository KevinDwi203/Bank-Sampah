@extends('layouts.app')

@section('title', 'Edit Setoran Nasabah')
@section('pageTitle', 'Edit Setoran Nasabah')

@section('content')
    <div class="card" style="max-width: 900px;">
        <div class="card-header">
            <div class="card-title"><span>✏️</span> Edit Setoran: {{ $selectedNasabah->nama }} ({{ $selectedNasabah->nomor_kartu ?? $selectedNasabah->kode }})</div>
            <a href="{{ route('riwayat.index') }}" class="btn btn-outline btn-sm">← Kembali</a>
        </div>

        <form action="{{ route('riwayat.updateHarian') }}" method="POST">
            @csrf
            @method('PUT')

            @foreach ($oldIds as $oldId)
                <input type="hidden" name="old_ids[]" value="{{ $oldId }}">
            @endforeach

            <div class="grid-3">
                <div class="form-group">
                    <label class="form-label">Nasabah <span style="color:red">*</span></label>
                    <select class="form-control" name="nasabah_id" required>
                        @foreach ($nasabah as $n)
                            @php($kartuLabel = $n->nomor_kartu ? ($n->nomor_kartu . ' / ' . $n->kode) : $n->kode)
                            <option value="{{ $n->id }}" {{ (int) old('nasabah_id', $selectedNasabah->id) === (int) $n->id ? 'selected' : '' }}>
                                {{ $kartuLabel }} — {{ $n->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Tanggal Setor <span style="color:red">*</span></label>
                    <input type="date" class="form-control" name="tanggal" required value="{{ old('tanggal', $tanggal) }}">
                </div>

                <div class="form-group">
                    <label class="form-label">Status</label>
                    <select class="form-control" name="status">
                        <option value="Selesai" {{ old('status', $status) === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                        <option value="Pending" {{ old('status', $status) === 'Pending' ? 'selected' : '' }}>Pending</option>
                        <option value="Dibatalkan" {{ old('status', $status) === 'Dibatalkan' ? 'selected' : '' }}>Dibatalkan</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Berat Jenis Sampah (kg)</label>
                <div class="setor-jenis-grid">
                    @forelse ($jenisSampah as $jenis)
                        @php($beratAwal = old('items.' . $jenis->id . '.berat_kg', $existingByJenis[$jenis->id] ?? ''))
                        <label class="setor-jenis-item">
                            <span class="setor-jenis-code">{{ $jenis->kode ?? strtoupper(substr($jenis->nama, 0, 2)) }}</span>
                            <span class="setor-jenis-name">{{ $jenis->ikon ?? '♻️' }} {{ $jenis->nama }}</span>
                            <span class="setor-jenis-price">{{ formatRupiah($jenis->harga_warga_kg) }}/kg</span>
                            <input type="hidden" name="items[{{ $jenis->id }}][jenis_id]" value="{{ $jenis->id }}">
                            <input type="number" class="form-control setor-jenis-input" name="items[{{ $jenis->id }}][berat_kg]" min="0" step="0.01" placeholder="0" value="{{ $beratAwal !== '' && (float) $beratAwal > 0 ? (float) $beratAwal : '' }}">
                        </label>
                    @empty
                        <div style="grid-column:1/-1; padding:12px 16px; background:#f8fafc; border-radius:8px; font-size:13px; color:var(--text-muted);">
                            Belum ada jenis sampah aktif di Harga Sampah ke Warga.
                        </div>
                    @endforelse
                </div>
            </div>

            @php($editLainnyaRows = old('lainnya_items', !empty($lainnyaItems) ? $lainnyaItems : [['jenis' => '', 'berat_kg' => '', 'harga_kg' => '']]))
            <div class="form-group setor-lainnya">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                    <label class="form-label" style="margin:0;">Lainnya (Opsional — tidak ditambahkan ke Harga Sampah)</label>
                    <button type="button" class="btn btn-outline" style="padding:4px 10px; font-size:12px;" onclick="addLainnyaRow()">＋ Tambah Baris Lainnya</button>
                </div>
                <div id="lainnyaRowsWrap" style="display:flex; flex-direction:column; gap:8px;">
                    @foreach ($editLainnyaRows as $idx => $lRow)
                        <div class="grid-3 lainnya-item-row">
                            <input type="text" class="form-control" name="lainnya_items[{{ $idx }}][jenis]" placeholder="Jenis sampah" value="{{ $lRow['jenis'] ?? '' }}">
                            <input type="number" class="form-control" name="lainnya_items[{{ $idx }}][berat_kg]" min="0" step="0.01" placeholder="Berat (kg)" value="{{ isset($lRow['berat_kg']) && (float) $lRow['berat_kg'] > 0 ? (float) $lRow['berat_kg'] : '' }}">
                            <input type="number" class="form-control" name="lainnya_items[{{ $idx }}][harga_kg]" min="0" step="50" placeholder="Harga/kg (Rp)" value="{{ isset($lRow['harga_kg']) && $lRow['harga_kg'] !== '' ? (float) $lRow['harga_kg'] : '' }}">
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan (opsional)</label>
                <textarea class="form-control" name="catatan" rows="2" placeholder="Tambahkan catatan...">{{ old('catatan', $catatan) }}</textarea>
            </div>

            <div class="modal-footer" style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--border);">
                <a href="{{ route('riwayat.index') }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    let lainnyaIdx = {{ count($editLainnyaRows) }};
    function addLainnyaRow() {
        const wrap = document.getElementById('lainnyaRowsWrap');
        const div = document.createElement('div');
        div.className = 'grid-3 lainnya-item-row';
        div.innerHTML = `
            <input type="text" class="form-control" name="lainnya_items[${lainnyaIdx}][jenis]" placeholder="Jenis sampah">
            <input type="number" class="form-control" name="lainnya_items[${lainnyaIdx}][berat_kg]" min="0" step="0.01" placeholder="Berat (kg)">
            <input type="number" class="form-control" name="lainnya_items[${lainnyaIdx}][harga_kg]" min="0" step="50" placeholder="Harga/kg (Rp)">
        `;
        wrap.appendChild(div);
        lainnyaIdx++;
    }
</script>
@endpush
