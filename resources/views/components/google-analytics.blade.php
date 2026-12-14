{{-- Google Analytics 4. ID dari Identitas Website → Integrasi & SEO; bila kosong, dari GOOGLE_ANALYTICS_ID di .env (format G-XXXXXXXXXX). --}}
@php($gaId = trim((string) (data_get(\App\Support\Situs::pengaturan()->seo, 'google_analytics_id') ?: config('services.google_analytics.id'))))
@if ($gaId)
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}" data-navigate-once></script>
    <script data-navigate-once>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', @js($gaId));

        // Halaman yang dibuka lewat wire:navigate tidak reload, jadi page view dikirim manual.
        // Event pertama dilewati karena sudah tercatat oleh gtag('config') di atas.
        (function () {
            let first = true;
            document.addEventListener('livewire:navigated', function () {
                if (first) { first = false; return; }
                gtag('event', 'page_view', {
                    page_location: window.location.href,
                    page_title: document.title,
                });
            });
        })();
    </script>
@endif
