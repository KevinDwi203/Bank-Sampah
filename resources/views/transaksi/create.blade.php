@extends('layouts.app')

@section('title', 'Tambah Setoran')
@section('pageTitle', 'Tambah Setoran')

@section('content')
    <div class="card" style="max-width: 900px;">
        <div class="card-header">
            <div class="card-title"><span>📦</span> Tambah Setoran Sampah</div>
        </div>

        <form action="{{ route('riwayat.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label class="form-label">Pilih Nasabah <span style="color:red">*</span></label>
                <div class="input-group" style="margin-bottom: 8px;">
                    <span class="input-icon">🔍</span>
                    <input type="text"
                           class="form-control"
                           id="searchNasabahSetor"
                           placeholder="Cari nama nasabah atau nomor kartu..."
                           oninput="filterNasabahOptions()"
                           autocomplete="off">
                </div>
                <select class="form-control" name="nasabah_id" id="nasabahSelect" required onchange="updateNasabahInfo()">
                    <option value="">— Pilih Nasabah (Urut Nomor Kartu) —</option>
                    @foreach ($nasabah as $n)
                        @php($kartuLabel = $n->nomor_kartu ? ($n->nomor_kartu . ' / ' . $n->kode) : $n->kode)
                        <option value="{{ $n->id }}"
                                data-saldo="{{ $n->saldo }}"
                                data-search="{{ strtolower(($n->nomor_kartu ?? '') . ' ' . ($n->kode ?? '') . ' ' . $n->nama) }}"
                                {{ (string) old('nasabah_id') === (string) $n->id ? 'selected' : '' }}>
                            {{ $kartuLabel }} — {{ $n->nama }} [{{ $n->status }}]
                        </option>
                    @endforeach
                </select>
                <small id="nasabahMatchInfo" style="display:none; color:var(--text-muted); font-size:12px; margin-top:4px;"></small>
            </div>

            <div id="infoNasabah" style="display:none; background:#f1f8e9; padding:12px 16px; border-radius:8px; margin-bottom:16px; font-size:13px; border-left:3px solid var(--primary);">
                <strong id="infNama">—</strong> &nbsp;|&nbsp;
                <span>Saldo: <strong id="infSaldo">—</strong></span>
            </div>

            <div class="form-group">
                <label class="form-label">Tanggal <span style="color:red">*</span></label>
                <input type="date" class="form-control" name="tanggal" required value="{{ old('tanggal', now()->format('Y-m-d')) }}">
            </div>

            <div class="form-group">
                <label class="form-label">Berat Jenis Sampah (kg)</label>
                <div class="setor-jenis-grid" id="jenisInputs">
                    @forelse ($jenisSampah as $jenis)
                        <label class="setor-jenis-item">
                            <span class="setor-jenis-code">{{ $jenis->kode ?? strtoupper(substr($jenis->nama, 0, 2)) }}</span>
                            <span class="setor-jenis-name">{{ $jenis->ikon ?? '♻️' }} {{ $jenis->nama }}</span>
                            <span class="setor-jenis-price">{{ formatRupiah($jenis->harga_warga_kg) }}/kg</span>
                            <input type="hidden" name="items[{{ $jenis->id }}][jenis_id]" value="{{ $jenis->id }}">
                            <input type="number" class="form-control setor-jenis-input" name="items[{{ $jenis->id }}][berat_kg]" min="0" step="0.01" placeholder="0" data-jenis-id="{{ $jenis->id }}" value="{{ old('items.' . $jenis->id . '.berat_kg') }}">
                        </label>
                    @empty
                        <div style="grid-column:1/-1; padding:14px 16px; background:#fffbeb; border:1px dashed #f59e0b; border-radius:8px; font-size:13px; color:#92400e;">
                            Belum ada jenis sampah aktif. Anda dapat menambahkannya di menu <strong>Harga Sampah</strong> atau langsung isi bagian <strong>Lainnya</strong> di bawah.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="form-group setor-lainnya">
                <label class="form-label">Lainnya (Opsional — tidak ditambahkan ke daftar Harga Sampah)</label>
                <div class="grid-3">
                    <input type="text" class="form-control" name="lainnya[jenis]" id="lainnyaJenis" placeholder="Jenis sampah" value="{{ old('lainnya.jenis') }}">
                    <input type="number" class="form-control" name="lainnya[berat_kg]" id="lainnyaBerat" min="0" step="0.01" placeholder="Berat (kg)" value="{{ old('lainnya.berat_kg') }}">
                    <input type="number" class="form-control" name="lainnya[harga_kg]" id="lainnyaTotal" min="0" step="50" placeholder="Harga/kg (Rp)" value="{{ old('lainnya.harga_kg') }}">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan (opsional)</label>
                <textarea class="form-control" name="catatan" rows="2" placeholder="Tambahkan catatan...">{{ old('catatan') }}</textarea>
            </div>

            <div class="modal-footer" style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--border);">
                <a href="{{ route('riwayat.index') }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">💾 Submit Setoran</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
<script>
    const allNasabahOptions = Array.from(document.querySelectorAll('#nasabahSelect option[value!=""]'));

    function filterNasabahOptions() {
        const keyword = document.getElementById('searchNasabahSetor').value.trim().toLowerCase();
        const select = document.getElementById('nasabahSelect');
        const currentValue = select.value;
        const matchInfo = document.getElementById('nasabahMatchInfo');

        // Pertahankan placeholder pertama
        const placeholder = select.options[0];
        select.innerHTML = '';
        select.appendChild(placeholder);

        let matchedCount = 0;
        let firstMatchValue = '';

        allNasabahOptions.forEach(opt => {
            const haystack = opt.getAttribute('data-search') || opt.textContent.toLowerCase();
            if (!keyword || haystack.includes(keyword)) {
                select.appendChild(opt);
                matchedCount++;
                if (!firstMatchValue) firstMatchValue = opt.value;
            }
        });

        if (keyword && matchedCount === 1) {
            select.value = firstMatchValue;
        } else if (Array.from(select.options).some(o => o.value === currentValue)) {
            select.value = currentValue;
        } else {
            select.value = '';
        }

        if (keyword) {
            matchInfo.style.display = 'block';
            matchInfo.textContent = matchedCount > 0
                ? `${matchedCount} nasabah ditemukan.`
                : 'Tidak ada nasabah yang cocok dengan pencarian tersebut.';
        } else {
            matchInfo.style.display = 'none';
        }

        updateNasabahInfo();
    }

    function updateNasabahInfo() {
        const select = document.getElementById('nasabahSelect');
        const option = select.options[select.selectedIndex];
        const infoBox = document.getElementById('infoNasabah');

        if (!option || !option.value) {
            infoBox.style.display = 'none';
            return;
        }

        infoBox.style.display = 'block';
        document.getElementById('infNama').textContent = option.text;
        document.getElementById('infSaldo').textContent = formatRupiah(option.dataset.saldo);
    }

    document.addEventListener('DOMContentLoaded', updateNasabahInfo);
</script>
@endpush
