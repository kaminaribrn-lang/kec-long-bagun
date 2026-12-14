<x-filament-widgets::widget>
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:1.5rem">
        @foreach ([['Sumber pengunjung', 'Situs asal sebelum membuka halaman ini', $sumber], ['Perangkat', 'Jenis perangkat yang dipakai', $perangkat]] as [$judul, $keterangan, $baris])
            <x-filament::section :heading="$judul" :description="$keterangan">
                @forelse ($baris as $r)
                    <div style="margin-bottom:.85rem">
                        <div style="display:flex;justify-content:space-between;gap:1rem;font-size:.875rem">
                            <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">{{ $r['label'] }}</span>
                            <span style="white-space:nowrap;font-weight:600">{{ number_format($r['jumlah'], 0, ',', '.') }} <span style="opacity:.6;font-weight:400">({{ $r['persen'] }}%)</span></span>
                        </div>
                        <div style="height:6px;border-radius:999px;background:rgba(148,163,184,.25);margin-top:4px;overflow:hidden">
                            <div style="height:100%;width:{{ $r['persen'] }}%;background:#059669;border-radius:999px"></div>
                        </div>
                    </div>
                @empty
                    <p style="font-size:.875rem;opacity:.7">Belum ada data pada periode ini.</p>
                @endforelse
            </x-filament::section>
        @endforeach
    </div>
</x-filament-widgets::widget>
