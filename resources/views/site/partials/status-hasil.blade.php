{{-- Hasil cek status pengaduan atau permohonan PPID. Hanya tanggapan publik yang ditampilkan, bukan catatan internal admin. --}}
<div class="card stres" role="status">
    <div class="sthd">
        <div><small>{{ $jenis }}</small><b>{{ $kode }}</b></div>
        <span class="badge {{ $warna }}">{{ $status }}</span>
    </div>
    <dl class="facts">
        <div><dt>Diterima</dt><dd>{{ $masuk?->translatedFormat('j F Y, H:i') }}</dd></div>
        @if ($ditangani)
            <div><dt>Terakhir ditanggapi</dt><dd>{{ $ditangani->translatedFormat('j F Y, H:i') }}</dd></div>
        @endif
        @if (filled($ringkasan ?? null))
            <div><dt>Ringkasan</dt><dd>{{ Str::limit($ringkasan, 120) }}</dd></div>
        @endif
    </dl>
    <h3 style="margin-top:18px">Tanggapan petugas</h3>
    @if (filled($tanggapan))
        <div class="sttg">{!! nl2br(e($tanggapan)) !!}</div>
    @else
        <p class="small muted" style="margin:0">Belum ada tanggapan tertulis. Petugas akan menanggapi setelah {{ Str::lower($jenis) }} ini diperiksa.</p>
    @endif
</div>
