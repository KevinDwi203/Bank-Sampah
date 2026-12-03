@extends('layouts.app')

@section('title', 'Tambah Jenis Sampah')
@section('pageTitle', 'Tambah Jenis Sampah')

@section('content')
    <div class="card" style="max-width: 600px;">
        <div class="card-header">
            <div class="card-title">
                <span>🏷️</span>
                {{ ($tab ?? 'warga') === 'asli' ? 'Tambah Jenis Sampah (Harga Asli)' : 'Tambah Jenis Sampah (Harga ke Warga)' }}
            </div>
        </div>

        <form action="{{ route('jenis-sampah.store') }}" method="POST">
            @csrf
            <input type="hidden" name="tab" value="{{ $tab ?? 'warga' }}">

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nama Jenis <span style="color:red">*</span></label>
                    <input type="text" class="form-control" name="nama" required placeholder="Contoh: Gelas Plastik" value="{{ old('nama') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Kode</label>
                    <input type="text" class="form-control" name="kode" placeholder="Contoh: GP" value="{{ old('kode') }}">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Ikon</label>
                    <input type="text" class="form-control" name="ikon" placeholder="Contoh: 🥤" value="{{ old('ikon', '♻️') }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Kategori <span style="color:red">*</span></label>
                    <select class="form-control" name="kategori" required>
                        <option value="Plastik" {{ old('kategori') === 'Plastik' ? 'selected' : '' }}>Plastik</option>
                        <option value="Kertas" {{ old('kategori') === 'Kertas' ? 'selected' : '' }}>Kertas</option>
                        <option value="Logam" {{ old('kategori') === 'Logam' ? 'selected' : '' }}>Logam</option>
                        <option value="Kaca" {{ old('kategori') === 'Kaca' ? 'selected' : '' }}>Kaca</option>
                        <option value="Organik" {{ old('kategori') === 'Organik' ? 'selected' : '' }}>Organik</option>
                        <option value="Elektronik" {{ old('kategori') === 'Elektronik' ? 'selected' : '' }}>Elektronik</option>
                        <option value="Anorganik" {{ old('kategori') === 'Anorganik' ? 'selected' : '' }}>Anorganik</option>
                        <option value="Lainnya" {{ old('kategori') === 'Lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                </div>
            </div>

            @if (($tab ?? 'warga') === 'asli')
                <div class="form-group">
                    <label class="form-label">Harga Asli / kg (Rp) <span style="color:red">*</span></label>
                    <div class="input-group">
                        <span class="input-icon">💰</span>
                        <input type="number" class="form-control" name="harga_asli_kg" required min="0" step="50" placeholder="Contoh: 3000" value="{{ old('harga_asli_kg') }}">
                    </div>
                    <small style="color:var(--text-muted); font-size:12px;">Jenis sampah otomatis tampil juga di Daftar Harga ke Warga agar dapat diisi harga warganya.</small>
                </div>
            @else
                <div class="form-group">
                    <label class="form-label">Harga ke Warga / kg (Rp) <span style="color:red">*</span></label>
                    <div class="input-group">
                        <span class="input-icon">👥</span>
                        <input type="number" class="form-control" name="harga_warga_kg" required min="0" step="50" placeholder="Contoh: 1500" value="{{ old('harga_warga_kg') }}">
                    </div>
                    <small style="color:var(--text-muted); font-size:12px;">Jenis sampah otomatis tampil juga di Daftar Harga Asli agar dapat diisi harga aslinya.</small>
                </div>
            @endif

            <div class="form-group">
                <label class="checkbox-wrap">
                    <input type="checkbox" name="aktif" value="1" {{ old('aktif', true) ? 'checked' : '' }}>
                    Aktif
                </label>
            </div>

            <div class="modal-footer" style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--border);">
                <a href="{{ route('jenis-sampah.index', ['tab' => $tab ?? 'warga']) }}" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">💾 Simpan</button>
            </div>
        </form>
    </div>
@endsection
