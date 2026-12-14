@extends('site.layout')
@section('judul', 'Permohonan informasi publik · PPID')
@section('deskripsi', 'Ajukan permohonan informasi publik kepada PPID ' . Situs::teks('nama_kantor') . '.')

@section('isi')
    @include('site.partials.phero', ['judul' => 'Permohonan informasi publik', 'lead' => 'Ajukan permintaan informasi yang belum tersedia di daftar dokumen publik. Permohonan Anda diterima PPID kantor camat.', 'crumbs' => [['PPID', route('ppid.index')], ['Permohonan informasi', null]]])
    <div class="page"><div class="in">
        <div class="split">
            <div class="card">
                @if (session('terkirim'))
                    <div class="notice ok" role="status">
                        <b>Permohonan terkirim.</b> Kode permohonan Anda: <b>{{ session('terkirim') }}</b>. Simpan kode ini untuk
                        <a href="{{ route('ppid.status', ['kode' => session('terkirim')]) }}" style="color:inherit;font-weight:700;text-decoration:underline">mengecek status permohonan</a>.
                    </div>
                @endif
                @if ($errors->any())
                    <div class="notice bad" role="alert">Permohonan belum terkirim. Periksa isian yang ditandai di bawah.</div>
                @endif

                <form method="post" action="{{ route('ppid.permohonan.store') }}" novalidate>
                    @csrf
                    <div class="hp" aria-hidden="true"><label for="situs_web">Kosongkan kolom ini</label><input type="text" id="situs_web" name="situs_web" tabindex="-1" autocomplete="off"></div>

                    <h3>Identitas pemohon</h3>
                    <div class="frow">
                        <div class="field">
                            <label for="nama_lengkap">Nama lengkap</label>
                            <input type="text" id="nama_lengkap" name="nama_lengkap" value="{{ old('nama_lengkap') }}" required maxlength="120" autocomplete="name">
                            @error('nama_lengkap')<span class="err">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="nik">NIK (16 digit)</label>
                            <input type="text" id="nik" name="nik" value="{{ old('nik') }}" required maxlength="16" inputmode="numeric" pattern="[0-9]{16}" autocomplete="off">
                            @error('nik')<span class="err">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="email">
                            @error('email')<span class="err">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="no_telepon">Nomor telepon atau WhatsApp</label>
                            <input type="tel" id="no_telepon" name="no_telepon" value="{{ old('no_telepon') }}" required maxlength="30" autocomplete="tel" inputmode="tel">
                            @error('no_telepon')<span class="err">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="pekerjaan">Pekerjaan</label>
                            <input type="text" id="pekerjaan" name="pekerjaan" value="{{ old('pekerjaan') }}" required maxlength="120" autocomplete="organization-title">
                            @error('pekerjaan')<span class="err">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <div class="field">
                        <label for="alamat">Alamat</label>
                        <input type="text" id="alamat" name="alamat" value="{{ old('alamat') }}" required maxlength="500" autocomplete="street-address">
                        @error('alamat')<span class="err">{{ $message }}</span>@enderror
                    </div>

                    <h3 style="margin-top:8px">Informasi yang diminta</h3>
                    <div class="field">
                        <label for="rincian_informasi">Rincian informasi</label>
                        <textarea id="rincian_informasi" name="rincian_informasi" required maxlength="5000" placeholder="Sebutkan informasi atau dokumen yang Anda perlukan, termasuk tahun atau periodenya.">{{ old('rincian_informasi') }}</textarea>
                        @error('rincian_informasi')<span class="err">{{ $message }}</span>@enderror
                    </div>
                    <div class="field">
                        <label for="tujuan_penggunaan">Tujuan penggunaan informasi</label>
                        <textarea id="tujuan_penggunaan" name="tujuan_penggunaan" required maxlength="2000" style="min-height:100px">{{ old('tujuan_penggunaan') }}</textarea>
                        @error('tujuan_penggunaan')<span class="err">{{ $message }}</span>@enderror
                    </div>
                    <div class="frow">
                        <div class="field">
                            <label for="cara_mendapatkan">Cara mendapatkan informasi</label>
                            <select id="cara_mendapatkan" name="cara_mendapatkan" required>
                                <option value="">Pilih cara</option>
                                @foreach ($caraMendapatkan as $nilai => $teks)
                                    <option value="{{ $nilai }}" @selected(old('cara_mendapatkan') === $nilai)>{{ $teks }}</option>
                                @endforeach
                            </select>
                            @error('cara_mendapatkan')<span class="err">{{ $message }}</span>@enderror
                        </div>
                        <div class="field">
                            <label for="cara_memperoleh">Cara memperoleh salinan</label>
                            <select id="cara_memperoleh" name="cara_memperoleh" required>
                                <option value="">Pilih cara</option>
                                @foreach ($caraMemperoleh as $nilai => $teks)
                                    <option value="{{ $nilai }}" @selected(old('cara_memperoleh') === $nilai)>{{ $teks }}</option>
                                @endforeach
                            </select>
                            @error('cara_memperoleh')<span class="err">{{ $message }}</span>@enderror
                        </div>
                    </div>
                    <button class="btn" type="submit">Kirim permohonan</button>
                </form>
            </div>
            <aside class="grid" style="gap:20px">
                <div class="card em">
                    <h3>Sebelum mengajukan</h3>
                    <p class="small" style="margin:0 0 12px">Periksa dulu daftar dokumen publik. Informasi yang sudah tersedia bisa langsung diunduh tanpa permohonan.</p>
                    <a class="more" href="{{ route('ppid.index') }}">Lihat dokumen publik</a>
                </div>
                <div class="card">
                    <h3>Data pribadi Anda</h3>
                    <p class="small muted" style="margin:0">Identitas pemohon wajib menurut UU 14/2008 tentang Keterbukaan Informasi Publik. Data hanya dipakai untuk memproses permohonan dan tidak ditampilkan ke publik.</p>
                </div>
                <div class="card">
                    <h3>Sudah mengajukan?</h3>
                    <p class="small muted" style="margin:0 0 12px">Lihat status dan tanggapan dengan kode permohonan dan email Anda.</p>
                    <a class="more" href="{{ route('ppid.status') }}">Cek status permohonan</a>
                </div>
            </aside>
        </div>
    </div></div>
@endsection
