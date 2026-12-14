@extends('site.layout')

@php
    $heroFoto = Situs::berkas($site->hero_image);
    $utama = $layanans->first();
    $beritaUtama = $berita->first();
    // Judul besar dari Identitas Website: kata pertama di baris pertama, sisanya di baris kedua (beraksen).
    // Tanda | menentukan sendiri titik pisahnya, mis. "Kecamatan Long Bagun|Mahakam Ulu".
    $judulBesar = trim((string) ($site->welcome_title ?: 'Kecamatan Long Bagun'));
    $pisah = Str::contains($judulBesar, '|') ? '|' : ' ';
    $judulAwal = Str::contains($judulBesar, $pisah) ? trim(Str::before($judulBesar, $pisah)) : '';
    $judulAkhir = Str::contains($judulBesar, $pisah) ? trim(Str::after($judulBesar, $pisah)) : $judulBesar;
    $sumberData = Situs::teks('hero_sumber_data');
@endphp

@section('isi')
    {{-- 1. Gambar utama dengan dua tombol dan angka kunci --}}
    <section class="hero">
        <div class="hphoto" @if ($heroFoto) style="--himg:url('{{ $heroFoto }}')" @endif></div>
        <div class="htint"></div>
        <div class="dots"></div>
        <div class="in">
            <div class="hgrid">
                <div>
                    <span class="pill anim"><i></i>{{ Situs::teks('hero_label') }}</span>
                    <h1 class="anim d2">{{ $judulAwal }}<em>{{ $judulAkhir }}</em></h1>
                    <div class="gl"></div>
                    <p class="sub anim d3">{{ $site->welcome_subtitle ?: 'Syarat layanan, data sebelas kampung, berita, dan dokumen publik Kantor Camat Long Bagun dalam satu tempat.' }}</p>
                    <div class="btns anim d3">
                        <a href="{{ route('layanan.index') }}" class="b1">{{ Situs::teks('beranda_tombol_hero') }} @include('site.partials.ikon', ['n' => 'panah', 's' => 18])</a>
                    </div>
                </div>
                <div class="card-img anim d2">
                    <div class="glow"></div>
                    <div class="fr">
                        @php $fotoCamat = Situs::berkas($camat?->photo); @endphp
                        <div class="ph" @if ($fotoCamat) style="background:linear-gradient(180deg,transparent 55%,rgba(255,255,255,.5)),url('{{ $fotoCamat }}') center/cover" @endif>
                            @if ($fotoCamat)<span></span>@else<span class="phl">[FOTO: Camat Long Bagun]</span>@endif
                            <div class="nm"><b>{!! Situs::isi($camat?->name, 'Nama camat') !!}</b><span>{{ $camat?->position ?: 'Camat Long Bagun' }}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            @if ($kunci->isNotEmpty())
                <div class="stat">
                    @foreach ($kunci as $s)
                        <div>
                            <b>{{ Situs::angka($s->nilai) }}</b>
                            <span>{{ $s->label }}@if ($s->satuan && ! in_array($s->satuan, ['kampung', 'RT'])) ({{ $s->satuan }})@endif</span>
                            <!-- <small>{{ $s->sumber }}@if ($s->tahun), {{ $s->tahun }}@endif</small> -->
                        </div>
                    @endforeach
                </div>
            @endif
            <div class="hcred">@if (filled($site->hero_image_kredit) && $heroFoto)Foto: {{ $site->hero_image_kredit }} · @endif{{ $sumberData }}</div>
        </div>
    </section>

    {{-- 1b. Slider di kiri, daftar agenda di kanan --}}
    <section class="sx sa">
        <div class="in">
            <div class="sagrid">
                <div class="sld" id="slider" aria-roledescription="carousel" aria-label="Slider informasi">
                    <div class="track">
                        @forelse ($sliders as $s)
                            @php $tag = $s->link ? 'a' : 'div'; @endphp
                            <{{ $tag }} class="sl" @if ($s->link) href="{{ $s->link }}" @endif>
                                @include('site.partials.foto', ['path' => $s->file?->storage_path ?? $s->file?->path, 'label' => $s->caption ?: 'Slider', 'alt' => $s->caption ?: 'Slider'])
                            </{{ $tag }}>
                        @empty
                            <div class="sl">@include('site.partials.foto', ['path' => null, 'label' => 'Slider'])</div>
                        @endforelse
                    </div>
                    @if ($sliders->count() > 1)
                        <div class="nav-s">
                            <button type="button" class="prev" aria-label="Slide sebelumnya">@include('site.partials.ikon', ['n' => 'panah', 's' => 16])</button>
                            <div class="dots-s">
                                @foreach ($sliders as $i => $s)
                                    <button type="button" @class(['on' => $i === 0]) aria-label="Slide {{ $i + 1 }}"></button>
                                @endforeach
                            </div>
                            <button type="button" class="next" aria-label="Slide berikutnya">@include('site.partials.ikon', ['n' => 'panah', 's' => 16])</button>
                        </div>
                    @endif
                </div>
                <aside class="side sagenda">
                    <div class="sahead">
                        <h3>@include('site.partials.ikon', ['n' => 'kalender'])Agenda</h3>
                        <a class="more" style="margin:0;font-size:13px" href="{{ route('agenda') }}">Semua @include('site.partials.ikon', ['n' => 'panah', 's' => 14])</a>
                    </div>
                    {{-- Urut waktu: agenda yang sudah lewat di atas, yang mendatang di bawah. --}}
                    <div class="salist">
                        @if ($agendaAdaLagi)
                            <button type="button" class="samuat" data-url="{{ route('agenda.sebelumnya') }}" data-offset="{{ $agendaLalu->count() }}">Muat agenda sebelumnya</button>
                        @endif
                        @include('site.partials.agenda-baris', ['items' => $agendaLalu->reverse(), 'lalu' => true])
                        @include('site.partials.agenda-baris', ['items' => $agenda])
                        @if ($agenda->isEmpty() && $agendaLalu->isEmpty())
                            <div class="empty"><span class="chip">@include('site.partials.ikon', ['n' => 'kalender'])</span>Belum ada agenda kegiatan.</div>
                        @endif
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- 2. Layanan cepat --}}
    <section class="sx alt">
        <div class="in">
            <div class="sh"><span class="tag"><i></i>{{ Situs::teks('beranda_layanan_tag') }}</span><h2>{{ Situs::judul('beranda_layanan_judul') }}</h2><p>{{ Situs::teks('beranda_layanan_lead') }}</p></div>
            <div class="bento">
                @if ($utama)
                    <a href="{{ route('layanan.show', $utama->slug) }}" class="bx big">
                        <span class="orn orn-card" aria-hidden="true"></span>
                        <span class="chip">@include('site.partials.ikon', ['n' => $utama->ikon])</span>
                        <h3>{{ $utama->nama }}</h3>
                        @if ($utama->ringkasan)<p>{{ $utama->ringkasan }}</p>@endif
                        <ul>
                            @forelse (collect($utama->syarat)->take(3) as $syarat)
                                <li>{{ is_array($syarat) ? ($syarat['teks'] ?? '') : $syarat }}</li>
                            @empty
                                <li>{!! Situs::isi(null, 'Syarat') !!}</li>
                            @endforelse
                        </ul>
                        <span class="go">Lihat syarat lengkap @include('site.partials.ikon', ['n' => 'panah', 's' => 16])</span>
                    </a>
                @endif
                @foreach ($layanans->skip(1) as $l)
                    <a href="{{ route('layanan.show', $l->slug) }}" class="bx">
                        <span class="chip">@include('site.partials.ikon', ['n' => $l->ikon])</span>
                        <h3>{{ $l->nama }}</h3>
                        <span class="go">Syarat dan alur</span>
                    </a>
                @endforeach
                <a href="{{ route('layanan.formulir') }}" class="bx">
                    <span class="chip">@include('site.partials.ikon', ['n' => 'unduh'])</span>
                    <h3>{{ Situs::teks('beranda_formulir_judul') }}</h3>
                    <span class="go">Semua formulir</span>
                </a>
                <a href="{{ route('layanan.pengaduan') }}" class="bx wide half">
                    <span class="chip">@include('site.partials.ikon', ['n' => 'pesan'])</span>
                    <div><h3>{{ Situs::teks('beranda_pengaduan_judul') }}</h3><p>{{ Situs::teks('beranda_pengaduan_teks') }}</p></div>
                </a>
                {{-- Link E-SKM diatur di panel: Website Identity → Integrasi & SEO → Survey Kepuasan Masyarakat. --}}
                <a href="{{ $site?->survey_link_url ?: '#' }}" class="bx wide half skm" @if ($site?->survey_link_url) target="_blank" rel="noopener" @endif>
                    <span class="chip">@include('site.partials.ikon', ['n' => 'survei'])</span>
                    <div><h3>{{ Situs::teks('beranda_skm_judul') }}</h3><p>{{ Situs::teks('beranda_skm_teks') }}@unless ($site?->survey_link_url) {!! Situs::isi(null, 'Link E-SKM') !!}@endunless</p></div>
                </a>
            </div>
        </div>
    </section>

    {{-- 3. Berita dan pengumuman --}}
    <section class="sx">
        <div class="in">
            <div class="sh row"><div><span class="tag"><i></i>{{ Situs::teks('beranda_berita_tag') }}</span><h2>{{ Situs::judul('beranda_berita_judul') }}</h2></div><a class="more" style="margin:0" href="{{ route('berita.index') }}">Semua berita @include('site.partials.ikon', ['n' => 'panah', 's' => 16])</a></div>
            <div class="news eq">
                @if ($beritaUtama)
                    <div class="ncol">
                    <a href="{{ route('berita.show', $beritaUtama->slug) }}" class="feat">
                        <div class="img">@include('site.partials.foto', ['path' => $beritaUtama->file?->storage_path ?? $beritaUtama->file?->path, 'label' => Str::limit($beritaUtama->title, 40), 'alt' => $beritaUtama->title])</div>
                        <div class="body">
                            <div class="meta">@if ($beritaUtama->category)<span class="cat">{{ $beritaUtama->category->name }}</span>@endif<span>{{ optional($beritaUtama->published_at)->translatedFormat('j F Y') }}</span></div>
                            <h3>{{ $beritaUtama->title }}</h3>
                            <p>{{ $beritaUtama->ringkasan ?: Str::limit(strip_tags((string) $beritaUtama->content), 180) }}</p>
                        </div>
                    </a>
                    @if ($berita->count() > 1)
                        <div class="nlist">
                            @foreach ($berita->skip(1) as $b)
                                <a href="{{ route('berita.show', $b->slug) }}">
                                    <div class="img">@include('site.partials.foto', ['path' => $b->file?->storage_path ?? $b->file?->path, 'label' => 'Foto', 'alt' => $b->title])</div>
                                    <div>
                                        <div class="meta">@if ($b->category)<span class="cat">{{ $b->category->name }}</span>@endif<span>{{ optional($b->published_at)->translatedFormat('j F Y') }}</span></div>
                                        <h3>{{ $b->title }}</h3>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                    </div>
                @else
                    <div class="side"><div class="empty">Belum ada berita. Berita yang diterbitkan admin tampil di sini.</div></div>
                @endif
                <aside class="side">
                    <h3>@include('site.partials.ikon', ['n' => 'toa'])Pengumuman</h3>
                    <div class="plist">
                        @forelse ($pengumuman as $p)
                            <a class="rowi" href="{{ route('pengumuman.show', $p->slug) }}"><div class="grow"><h3>{{ $p->title }}</h3><span class="small muted">{{ optional($p->published_at)->translatedFormat('j F Y') }}</span></div></a>
                        @empty
                            <div class="empty"><span class="chip">@include('site.partials.ikon', ['n' => 'toa'])</span>Belum ada pengumuman.</div>
                        @endforelse
                    </div>
                    @if ($site?->gpr_widget_status)
                        {{-- Widget GPR Komdigi; diaktifkan di panel: Website Identity → Integrasi & SEO. Tingginya mengikuti kolom berita. --}}
                        <div class="gpr">
                            <div class="gpr-hd">
                                <span class="gpr-logo"><img src="{{ asset('images/logokomdigi.png') }}" alt="Logo Komdigi" width="1160" height="822"></span>
                                <div><b>GPR Komdigi</b><span>Berita pemerintah pusat</span></div>
                            </div>
                            <div class="gpr-bd"><div id="gpr-kominfo-widget-container"></div></div>
                        </div>
                        <script src="https://widget.komdigi.go.id/gpr-widget-kominfo.min.js" defer></script>
                    @endif
                </aside>
            </div>
        </div>
    </section>

    {{-- 3b. Pengumuman gambar (poster), diatur di panel: Beranda → Pengumuman Gambar --}}
    @if ($pengumumanGambar->isNotEmpty())
        <section class="sx alt">
            <div class="in">
                <div class="sh row"><div><span class="tag"><i></i>{{ Situs::teks('beranda_poster_tag') }}</span><h2>{{ Situs::judul('beranda_poster_judul') }}</h2></div>
                    @if ($pengumumanGambar->count() > 1)
                        <div class="pgnav"><button type="button" class="prev" aria-label="Geser ke kiri">@include('site.partials.ikon', ['n' => 'panah', 's' => 16])</button><button type="button" class="next" aria-label="Geser ke kanan">@include('site.partials.ikon', ['n' => 'panah', 's' => 16])</button></div>
                    @endif
                </div>
                <div class="pgstrip" id="pgstrip">
                    @foreach ($pengumumanGambar as $p)
                        @php $gambar = Situs::berkas($p->image); $judul = $p->title ?: 'Pengumuman'; @endphp
                        <a class="pgc" href="{{ $p->link ?: $gambar }}" @if (! $p->link || ! (Str::startsWith($p->link, url('/')) || (Str::startsWith($p->link, '/') && ! Str::startsWith($p->link, '//')))) target="_blank" rel="noopener" @endif>
                            <span class="img"><img src="{{ $gambar }}" alt="{{ $judul }}" loading="lazy" decoding="async"></span>
                            <span class="cap">{{ $judul }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 4. Sebelas kampung dengan peta --}}
    @if ($kampungs->isNotEmpty())
        <section class="sx em" id="kampung">
            <div class="orn orn-med" aria-hidden="true"></div>
            <div class="orn orn-med2" aria-hidden="true"></div>
            <div class="in">
                <div class="sh"><span class="tag"><i></i>{{ Situs::teks('beranda_kampung_tag') }}</span><h2>{{ Situs::judul('beranda_kampung_judul', ['{jumlah}' => $kampungs->count() === 11 ? 'Sebelas' : $kampungs->count()]) }}</h2><p>{{ Situs::teks('beranda_kampung_lead') }}</p></div>
                <div class="kgrid">
                    <div class="kleft">
                        <div class="pills">
                            @foreach ($kampungs as $i => $k)
                                <a href="{{ route('kampung.show', $k->slug) }}" @class(['kp', 'on' => $i === 0]) data-kampung="{{ $k->slug }}"><i style="background:var(--g2)"></i>{{ $k->nama }}</a>
                            @endforeach
                        </div>
                        @foreach ($kampungs as $i => $k)
                            <div class="panel kcard" data-info="{{ $k->slug }}" @if ($i > 0) hidden @endif>
                                <div class="kinfo">
                                    <div class="wide"><span>Kampung · kode wilayah {{ $k->kode_wilayah }}</span><b>{{ $k->nama }}</b></div>
                                    <div><span>Penduduk {{ $k->tahun_data }}</span><b>{{ Situs::angka($k->penduduk) }} jiwa</b></div>
                                    <div><span>Luas</span><b>{{ Situs::angka($k->luas_km2, 2) }} km²</b></div>
                                    <div><span>Jumlah RT</span><b>{{ $k->jumlah_rt }}</b></div>
                                    <div><span>Petinggi</span><b style="font-size:13px;font-weight:600">{!! Situs::isi($k->nama_petinggi, 'Nama petinggi') !!}</b></div>
                                </div>
                                <p class="knote">Sumber angka: {{ $k->sumber_data }}. <a href="{{ route('kampung.show', $k->slug) }}" style="color:var(--g);font-weight:600">Lihat profil {{ $k->nama }}</a></p>
                            </div>
                        @endforeach
                    </div>
                    <div class="panel">
                        <h3>{{ Situs::teks('beranda_peta_judul') }}</h3>
                        <p class="src" style="margin:0 0 12px">{{ Situs::teks('beranda_peta_sumber') }}</p>
                        @include('site.partials.peta', ['kampungs' => $kampungs, 'terpilih' => $kampungs->first()->slug])
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- 5. Tiga destinasi --}}
    @if ($destinasis->isNotEmpty())
        <section class="sx">
            <div class="in">
                <div class="sh row"><div><span class="tag"><i></i>{{ Situs::teks('beranda_wisata_tag') }}</span><h2>{{ Situs::judul('beranda_wisata_judul') }}</h2></div><a class="more" style="margin:0" href="{{ route('wisata.index') }}">Semua destinasi @include('site.partials.ikon', ['n' => 'panah', 's' => 16])</a></div>
                <div class="wis">
                    @foreach ($destinasis as $d)
                        <a href="{{ route('wisata.show', $d->slug) }}" class="wc">
                            <div class="img">@include('site.partials.foto', ['path' => $d->foto_utama, 'label' => $d->nama, 'alt' => $d->foto_alt ?: $d->nama])</div>
                            <div class="body"><span class="jn">{{ $d->jenis_label }}@if ($d->lokasi) · {{ $d->lokasi }}@endif</span><h3>{{ $d->nama }}</h3><p>{{ Str::limit($d->uraian, 120) }}</p></div>
                        </a>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. Media sosial --}}
    @include('site.partials.sosmed', ['visualIg' => $visualIg])
@endsection

@push('skrip')
<script>
// Agenda beranda: agenda sebelumnya ada di atas, jadi daftar dibuka dari agenda mendatang
// dan lima agenda sebelumnya disisipkan di atas tiap kali tombol ditekan.
(function () {
    var list = document.querySelector('.salist');
    if (!list) return;
    var awal = list.querySelector('.rowi:not(.lalu)');
    list.scrollTop = awal ? awal.offsetTop :list.scrollHeight;
    var btn = list.querySelector('.samuat');
    if (!btn) return;
    var teks = btn.textContent;
    btn.addEventListener('click', function () {
        btn.disabled = true;
        btn.textContent = 'Memuat…';
        fetch(btn.dataset.url + '?offset=' + btn.dataset.offset, { headers: { Accept: 'application/json' } })
            .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(function (d) {
                // Jaga posisi gulir supaya baris yang sedang dilihat tidak melompat.
                var tinggi = list.scrollHeight, atas = list.scrollTop;
                btn.insertAdjacentHTML('afterend', d.html);
                btn.dataset.offset = d.offset;
                if (d.habis) btn.remove();
                list.scrollTop = atas + list.scrollHeight - tinggi;
                if (d.habis) return;
                btn.disabled = false;
                btn.textContent = teks;
            })
            .catch(function () { btn.disabled = false; btn.textContent = 'Gagal memuat, coba lagi'; });
    });
})();
</script>
<script>
// Slider beranda: geser dengan tombol, titik, atau usap; berganti sendiri tiap 5 detik.
(function () {
    var el = document.getElementById('slider');
    if (!el) return;
    var track = el.querySelector('.track'), dots = el.querySelectorAll('.dots-s button'), n = track.children.length;
    if (n < 2) return;
    function kini() { return Math.round(track.scrollLeft / track.clientWidth); }
    function ke(i) { track.scrollTo({ left: ((i + n) % n) * track.clientWidth, behavior: 'smooth' }); }
    el.querySelector('.prev').addEventListener('click', function () { ke(kini() - 1); });
    el.querySelector('.next').addEventListener('click', function () { ke(kini() + 1); });
    dots.forEach(function (d, i) { d.addEventListener('click', function () { ke(i); }); });
    track.addEventListener('scroll', function () {
        var k = kini();
        dots.forEach(function (d, i) { d.classList.toggle('on', i === k); });
    }, { passive: true });
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var jeda = false;
    ['mouseenter', 'focusin', 'touchstart'].forEach(function (e) { el.addEventListener(e, function () { jeda = true; }, { passive: true }); });
    ['mouseleave', 'focusout'].forEach(function (e) { el.addEventListener(e, function () { jeda = false; }); });
    setInterval(function () { if (!jeda && !document.hidden) ke(kini() + 1); }, 5000);
})();
</script>
<script>
// Pengumuman gambar: tombol kiri/kanan menggeser deretan poster selebar satu layar.
(function () {
    var strip = document.getElementById('pgstrip');
    if (!strip) return;
    var nav = strip.parentNode.querySelector('.pgnav');
    if (!nav) return;
    function geser(arah) { strip.scrollBy({ left: arah * strip.clientWidth * 0.9, behavior: 'smooth' }); }
    nav.querySelector('.prev').addEventListener('click', function () { geser(-1); });
    nav.querySelector('.next').addEventListener('click', function () { geser(1); });
})();
</script>
<script>
// Pilih kampung dari tombol atau dari peta tanpa pindah halaman.
(function () {
    var sec = document.getElementById('kampung');
    if (!sec) return;
    function pilih(slug) {
        sec.querySelectorAll('[data-kampung]').forEach(function (el) {
            var on = el.getAttribute('data-kampung') === slug;
            (el.querySelector('.ds') || el).classList.toggle('on', on);
        });
        sec.querySelectorAll('[data-info]').forEach(function (el) { el.hidden = el.getAttribute('data-info') !== slug; });
    }
    sec.addEventListener('click', function (e) {
        var el = e.target.closest('[data-kampung]');
        if (!el) return;
        e.preventDefault();
        pilih(el.getAttribute('data-kampung'));
    });
})();
</script>
@endpush
