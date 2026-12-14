@extends('site.layout')
@section('judul', 'Cek status pengaduan')
@section('deskripsi', 'Lihat status dan tanggapan atas pengaduan yang sudah Anda kirim ke ' . Situs::teks('nama_kantor') . '.')

@section('isi')
    @include('site.partials.phero', ['judul' => 'Cek status pengaduan', 'lead' => 'Masukkan kode tanda terima dan nomor kontak yang Anda pakai saat mengirim pengaduan.', 'crumbs' => [['Layanan', route('layanan.index')], ['Pengaduan', route('layanan.pengaduan')], ['Cek status', null]]])
    <div class="page"><div class="in">
        <div class="split">
            <div class="grid" style="gap:20px">
                <div class="card">
                    @if ($dicari && ! $aduan && ! $errors->any())
                        <div class="notice bad" role="alert">Pengaduan tidak ditemukan. Pastikan kode dan nomor kontak sama persis dengan yang Anda kirim.</div>
                    @endif
                    <form method="post" action="{{ route('layanan.pengaduan.status') }}" novalidate>
                        @csrf
                        <div class="frow">
                            <div class="field">
                                <label for="kode">Kode tanda terima</label>
                                <input type="text" id="kode" name="kode" value="{{ old('kode', request('kode')) }}" required maxlength="40" autocomplete="off" autocapitalize="characters" spellcheck="false">
                                @error('kode')<span class="err">{{ $message }}</span>@enderror
                            </div>
                            <div class="field">
                                <label for="kontak">Nomor kontak saat melapor</label>
                                <input type="tel" id="kontak" name="kontak" value="{{ old('kontak') }}" required maxlength="60" autocomplete="tel" inputmode="tel">
                                @error('kontak')<span class="err">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <button class="btn" type="submit">Cek status</button>
                    </form>
                </div>
                @if ($aduan)
                    @include('site.partials.status-hasil', [
                        'jenis' => 'Pengaduan',
                        'kode' => $aduan->kode_laporan,
                        'status' => $aduan->status_label,
                        'warna' => ['baru' => 'b', 'diproses' => '', 'selesai' => 'g', 'ditolak' => 'r'][$aduan->status] ?? '',
                        'masuk' => $aduan->created_at,
                        'ditangani' => $aduan->handled_at,
                        'ringkasan' => $aduan->judul_laporan,
                        'tanggapan' => $aduan->respon_publik,
                    ])
                @endif
            </div>
            <aside class="grid" style="gap:20px">
                <div class="card em">
                    <h3>Kenapa perlu nomor kontak?</h3>
                    <p class="small" style="margin:0">Supaya hanya pelapor yang bisa melihat status dan tanggapan pengaduannya. Kode tanda terima muncul setelah pengaduan terkirim.</p>
                </div>
                <div class="card">
                    <h3>Belum pernah melapor?</h3>
                    <p class="small muted" style="margin:0 0 12px">Sampaikan keluhan atau masukan lewat formulir pengaduan.</p>
                    <a class="more" href="{{ route('layanan.pengaduan') }}">Kirim pengaduan</a>
                </div>
            </aside>
        </div>
    </div></div>
@endsection
