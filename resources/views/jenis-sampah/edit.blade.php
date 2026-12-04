@extends('layouts.app')

@section('title', 'Edit Jenis Sampah')
@section('pageTitle', 'Edit Jenis Sampah')

@section('content')
    <div class="card" style="max-width: 600px;">
        <div class="card-header">
            <div class="card-title">
                <span>✏️</span>
                {{ ($tab ?? 'warga') === 'asli' ? 'Edit Jenis Sampah (Harga Asli)' : 'Edit Jenis Sampah (Harga ke Warga)' }}
            </div>
        </div>

        <form action="{{ route('jenis-sampah.update', $jenisSampah) }}" method="POST">
            @csrf @method('PUT')
            <input type="hidden" name="tab" value="{{ $tab ?? 'warga' }}">

            <div class="grid-2">
                <div class="form-group">
                    <label class="form-label">Nama Jenis <span style="color:red">*</span></label>
                    <input type="text" class="form-control" name="nama" required placeholder="Contoh: Gelas Plastik" value="{{ old('nama', $jenisSampah->nama) }}">
                </div>
                <div class="form-group">
                    <label class="form-label">Kode</label>
                    <input type="text" class="form-control" name="kode" placeholder="Contoh: GP" value="{{ old('kode', $jenisSampah->kode) }}">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Ikon</label>
                <input type="text" class="form-control" name="ikon" placeholder="Contoh: 🥤" value="{{ old('ikon', $jenisSampah->ikon) }}">
            </div>

            @if (($tab ?? 'warga') === 'asli')
                <div class="form-group">
                    <label class="form-label">Harga Asli / kg (Rp) <span style="color:red">*</span></label>
                    <div class="input-group">
                        <span class="input-icon">💰</span>
                        <input type="number" class="form-control" name="harga_asli_kg" required min="0" step="50" placeholder="0" value="{{ old('harga_asli_kg', $jenisSampah->harga_asli_kg) }}">
                    </div>
                </div>
            @else
                <div class="form-group">
                    <label class="form-label">Harga ke Warga / kg (Rp) <span style="color:red">*</span></label>
                    <div class="input-group">
                        <span class="input-icon">👥</span>
                        <input type="number" class="form-control" name="harga_warga_kg" required min="0" step="50" placeholder="0" value="{{ old('harga_warga_kg', $jenisSampah->harga_warga_kg) }}">
                    </div>
                </div>
            @endif

            <div class="form-group">
                <label class="checkbox-wrap">
                    <input type="checkbox" name="aktif" value="1" {{ old('aktif', $jenisSampah->aktif) ? 'checked' : '' }}>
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
