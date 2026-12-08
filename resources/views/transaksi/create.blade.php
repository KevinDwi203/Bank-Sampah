@extends('layouts.app')

@section('title', 'Tambah Setoran')
@section('pageTitle', 'Tambah Setoran')

@section('content')
    <div class="card" style="max-width: 900px;">
        <div class="card-header">
            <div class="card-title"><span>📦</span> Tambah Setoran Sampah</div>
        </div>

        <form action="{{ route('riwayat.store') }}" method="POST" id="formTambahSetoran">
            @csrf
            @php
                $selectedOldNasabah = old('nasabah_id') ? $nasabah->firstWhere('id', (int) old('nasabah_id')) : null;
                $oldNasabahLabel = $selectedOldNasabah
                    ? (($selectedOldNasabah->nomor_kartu ? ($selectedOldNasabah->nomor_kartu . ' / ' . $selectedOldNasabah->kode) : $selectedOldNasabah->kode) . ' — ' . $selectedOldNasabah->nama . ' [' . $selectedOldNasabah->status . ']')
                    : '';
            @endphp
            <div class="form-group">
                <label class="form-label">Pilih Nasabah <span style="color:red">*</span></label>
                <div class="searchable-select" id="nasabahCombobox">
                    <input type="hidden" name="nasabah_id" id="nasabahSelect" value="{{ old('nasabah_id') }}">
                    <div class="searchable-select-control">
                        <input type="text"
                               class="form-control searchable-select-input"
                               id="nasabahSearchInput"
                               placeholder="— Cari & Pilih Nasabah (Nama / No. Kartu) —"
                               value="{{ $oldNasabahLabel }}"
                               autocomplete="off"
                               aria-haspopup="listbox"
                               aria-expanded="false">
                        <button type="button" class="searchable-select-clear" id="nasabahClearBtn" title="Hapus pilihan" style="display:none;" tabindex="-1">✕</button>
                        <button type="button" class="searchable-select-toggle" id="nasabahToggleBtn" title="Buka daftar nasabah" tabindex="-1">▾</button>
                    </div>
                    <div class="searchable-select-menu" id="nasabahDropdownMenu" role="listbox" style="display:none;">
                        @foreach ($nasabah as $n)
                            @php($kartuLabel = $n->nomor_kartu ? ($n->nomor_kartu . ' / ' . $n->kode) : $n->kode)
                            @php($fullLabel = $kartuLabel . ' — ' . $n->nama . ' [' . $n->status . ']')
                            <button type="button"
                                    class="searchable-select-option {{ (string) old('nasabah_id') === (string) $n->id ? 'is-selected' : '' }}"
                                    role="option"
                                    data-value="{{ $n->id }}"
                                    data-saldo="{{ $n->saldo }}"
                                    data-label="{{ $fullLabel }}"
                                    data-search="{{ strtolower(($n->nomor_kartu ?? '') . ' ' . ($n->kode ?? '') . ' ' . $n->nama) }}">
                                <span class="opt-main">{{ $kartuLabel }} — <strong>{{ $n->nama }}</strong></span>
                                <span class="opt-status">[{{ $n->status }}]</span>
                            </button>
                        @endforeach
                        <div class="searchable-select-empty" id="nasabahEmptyState" style="display:none;">
                            Tidak ada nasabah yang cocok dengan pencarian tersebut.
                        </div>
                    </div>
                </div>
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

<style>
    .searchable-select {
        position: relative;
        width: 100%;
    }
    .searchable-select-control {
        position: relative;
        display: flex;
        align-items: center;
    }
    .searchable-select-input {
        padding-right: 62px;
        cursor: text;
    }
    .searchable-select-clear,
    .searchable-select-toggle {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: transparent;
        border: none;
        color: var(--text-muted);
        cursor: pointer;
        padding: 4px 6px;
        line-height: 1;
        font-size: 13px;
    }
    .searchable-select-clear {
        right: 30px;
    }
    .searchable-select-toggle {
        right: 8px;
        font-size: 14px;
    }
    .searchable-select-clear:hover,
    .searchable-select-toggle:hover {
        color: var(--text);
    }
    .searchable-select-menu {
        position: absolute;
        top: calc(100% + 4px);
        left: 0;
        right: 0;
        z-index: 60;
        background: #fff;
        border: 1px solid var(--border);
        border-radius: 10px;
        box-shadow: 0 10px 25px rgba(15, 23, 42, 0.12);
        max-height: 260px;
        overflow-y: auto;
        padding: 4px;
    }
    .searchable-select-option {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 9px 12px;
        border: none;
        background: transparent;
        border-radius: 7px;
        text-align: left;
        font-size: 13.5px;
        color: var(--text);
        cursor: pointer;
    }
    .searchable-select-option:hover,
    .searchable-select-option.is-active {
        background: #f1f8e9;
    }
    .searchable-select-option.is-selected {
        background: #dcfce7;
        color: #166534;
    }
    .searchable-select-option .opt-status {
        font-size: 12px;
        color: var(--text-muted);
        flex-shrink: 0;
    }
    .searchable-select-empty {
        padding: 12px;
        text-align: center;
        font-size: 13px;
        color: var(--text-muted);
    }
</style>
@endsection

@push('scripts')
<script>
    const combobox = document.getElementById('nasabahCombobox');
    const hiddenInput = document.getElementById('nasabahSelect');
    const searchInput = document.getElementById('nasabahSearchInput');
    const clearBtn = document.getElementById('nasabahClearBtn');
    const toggleBtn = document.getElementById('nasabahToggleBtn');
    const dropdownMenu = document.getElementById('nasabahDropdownMenu');
    const emptyState = document.getElementById('nasabahEmptyState');
    const optionButtons = Array.from(dropdownMenu.querySelectorAll('.searchable-select-option'));
    let activeIndex = -1;

    function openDropdown(showAll = false) {
        dropdownMenu.style.display = 'block';
        searchInput.setAttribute('aria-expanded', 'true');
        filterOptions(showAll ? '' : searchInput.value);
    }

    function closeDropdown() {
        dropdownMenu.style.display = 'none';
        searchInput.setAttribute('aria-expanded', 'false');
        activeIndex = -1;
        optionButtons.forEach(btn => btn.classList.remove('is-active'));
    }

    function filterOptions(rawKeyword) {
        const keyword = (rawKeyword || '').trim().toLowerCase();
        let visibleCount = 0;

        optionButtons.forEach(btn => {
            const haystack = btn.dataset.search || btn.textContent.toLowerCase();
            const matched = !keyword || haystack.includes(keyword);
            btn.style.display = matched ? 'flex' : 'none';
            btn.classList.remove('is-active');
            if (matched) visibleCount++;
        });

        emptyState.style.display = visibleCount === 0 ? 'block' : 'none';
        activeIndex = -1;
    }

    function selectNasabahOption(btn) {
        optionButtons.forEach(b => b.classList.remove('is-selected'));
        btn.classList.add('is-selected');

        hiddenInput.value = btn.dataset.value;
        searchInput.value = btn.dataset.label;
        searchInput.setCustomValidity('');
        clearBtn.style.display = 'inline-flex';
        closeDropdown();
        updateNasabahInfo(btn.dataset.saldo, btn.dataset.label);
    }

    function clearNasabahSelection(keepFocus = true) {
        hiddenInput.value = '';
        searchInput.value = '';
        searchInput.setCustomValidity('');
        clearBtn.style.display = 'none';
        optionButtons.forEach(b => b.classList.remove('is-selected'));
        updateNasabahInfo();
        openDropdown(true);
        if (keepFocus) searchInput.focus();
    }

    function updateNasabahInfo(saldo = null, label = null) {
        const infoBox = document.getElementById('infoNasabah');
        let resolvedSaldo = saldo;
        let resolvedLabel = label;

        if (!hiddenInput.value) {
            infoBox.style.display = 'none';
            clearBtn.style.display = 'none';
            return;
        }

        if (resolvedSaldo === null || resolvedLabel === null) {
            const selectedBtn = optionButtons.find(b => b.dataset.value === hiddenInput.value);
            if (!selectedBtn) {
                infoBox.style.display = 'none';
                return;
            }
            resolvedSaldo = selectedBtn.dataset.saldo;
            resolvedLabel = selectedBtn.dataset.label;
        }

        clearBtn.style.display = 'inline-flex';
        infoBox.style.display = 'block';
        document.getElementById('infNama').textContent = resolvedLabel;
        document.getElementById('infSaldo').textContent = formatRupiah(resolvedSaldo);
    }

    searchInput.addEventListener('focus', () => {
        if (hiddenInput.value) {
            searchInput.select();
            openDropdown(true);
        } else {
            openDropdown(false);
        }
    });

    searchInput.addEventListener('input', () => {
        hiddenInput.value = '';
        searchInput.setCustomValidity('');
        updateNasabahInfo();
        openDropdown(false);
    });

    searchInput.addEventListener('keydown', (e) => {
        const visible = optionButtons.filter(b => b.style.display !== 'none');

        if (e.key === 'ArrowDown') {
            e.preventDefault();
            if (dropdownMenu.style.display === 'none') openDropdown(!hiddenInput.value ? false : true);
            const currentVisible = optionButtons.filter(b => b.style.display !== 'none');
            if (currentVisible.length === 0) return;
            activeIndex = (activeIndex + 1) % currentVisible.length;
            currentVisible.forEach((b, i) => b.classList.toggle('is-active', i === activeIndex));
            currentVisible[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            if (visible.length === 0) return;
            activeIndex = activeIndex <= 0 ? visible.length - 1 : activeIndex - 1;
            visible.forEach((b, i) => b.classList.toggle('is-active', i === activeIndex));
            visible[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (e.key === 'Enter') {
            if (dropdownMenu.style.display !== 'none' && visible.length > 0) {
                e.preventDefault();
                const target = activeIndex >= 0 ? visible[activeIndex] : visible[0];
                if (target) selectNasabahOption(target);
            }
        } else if (e.key === 'Escape') {
            closeDropdown();
        }
    });

    toggleBtn.addEventListener('click', () => {
        if (dropdownMenu.style.display === 'none') {
            openDropdown(true);
            searchInput.focus();
        } else {
            closeDropdown();
        }
    });

    clearBtn.addEventListener('click', () => clearNasabahSelection(true));

    optionButtons.forEach(btn => {
        btn.addEventListener('click', () => selectNasabahOption(btn));
    });

    document.addEventListener('click', (e) => {
        if (!combobox.contains(e.target)) {
            closeDropdown();
        }
    });

    document.getElementById('formTambahSetoran').addEventListener('submit', (e) => {
        if (!hiddenInput.value) {
            e.preventDefault();
            searchInput.setCustomValidity('Silakan pilih nasabah dari daftar terlebih dahulu.');
            searchInput.reportValidity();
            openDropdown(true);
        }
    });

    document.addEventListener('DOMContentLoaded', () => updateNasabahInfo());
</script>
@endpush
