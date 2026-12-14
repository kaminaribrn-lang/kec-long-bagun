@extends('site.layout')
@section('judul', 'Cek status permohonan · PPID')
@section('deskripsi', 'Lihat status dan tanggapan atas permohonan informasi publik Anda kepada PPID ' . Situs::teks('nama_kantor') . '.')

@section('isi')
    @include('site.partials.phero', ['judul' => 'Cek status permohonan', 'lead' => 'Masukkan kode permohonan dan email yang Anda pakai saat mengajukan permohonan informasi.', 'crumbs' => [['PPID', route('ppid.index')], ['Permohonan informasi', route('ppid.permohonan')], ['Cek status', null]]])
    <div class="page"><div class="in">
        <div class="split">
            <div class="grid" style="gap:20px">
                <div class="card">
                    @if ($dicari && ! $mohon && ! $errors->any())
                        <div class="notice bad" role="alert">Permohonan tidak ditemukan. Pastikan kode dan email sama persis dengan yang Anda kirim.</div>
                    @endif
                    <form method="post" action="{{ route('ppid.status') }}" novalidate>
                        @csrf
                        <div class="frow">
                            <div class="field">
                                <label for="kode">Kode permohonan</label>
                                <input type="text" id="kode" name="kode" value="{{ old('kode', request('kode')) }}" required maxlength="40" placeholder="PPID-{{ now()->format('Y') }}-00000" autocomplete="off" autocapitalize="characters" spellcheck="false">
                                @error('kode')<span class="err">{{ $message }}</span>@enderror
                            </div>
                            <div class="field">
                                <label for="email">Email pemohon</label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email">
                                @error('email')<span class="err">{{ $message }}</span>@enderror
                            </div>
                        </div>
                        <button class="btn" type="submit">Cek status</button>
                    </form>
                </div>
                @if ($mohon)
                    @include('site.partials.status-hasil', [
                        'jenis' => 'Permohonan',
                        'kode' => $mohon->kode_permohonan,
                        'status' => $mohon->status_label,
                        'warna' => ['diajukan' => 'b', 'menunggu' => 'b', 'diproses' => '', 'disetujui' => 'g', 'ditolak' => 'r'][$mohon->status] ?? '',
                        'masuk' => $mohon->created_at,
                        'ditangani' => $mohon->handled_at,
                        'ringkasan' => $mohon->rincian_informasi,
                        'tanggapan' => $mohon->respon_admin,
                    ])
                @endif
            </div>
            <aside class="grid" style="gap:20px">
                <div class="card em">
                    <h3>Jangka waktu</h3>
                    <p class="small" style="margin:0">Menurut UU 14/2008, PPID wajib menanggapi permohonan paling lambat 10 hari kerja, dan dapat diperpanjang 7 hari kerja dengan pemberitahuan.</p>
                </div>
                <div class="card">
                    <h3>Belum mengajukan?</h3>
                    <p class="small muted" style="margin:0 0 12px">Isi formulir permohonan informasi publik.</p>
                    <a class="more" href="{{ route('ppid.permohonan') }}">Ajukan permohonan</a>
                </div>
            </aside>
        </div>
    </div></div>
@endsection
