<?php

namespace App\Http\Middleware;

use App\Models\PageView;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat setiap halaman HTML publik yang berhasil dibuka (status 200).
 * Pencatatan dilakukan di terminate(), setelah respons terkirim, jadi tidak
 * memperlambat pengunjung. Panel admin, aset, bot, dan admin yang sedang
 * login tidak dihitung.
 */
class TrackPageView
{
    /** Awalan path yang bukan halaman publik. */
    private const ABAIKAN = [
        'site-admin', 'livewire', 'filament', 'media', 'storage', 'dokumen-stats',
        'language', 'up', 'build', 'vendor', 'css', 'js', 'images', 'fonts', 'favicon',
    ];

    private const BOT = '/bot|crawl|spider|slurp|curl|wget|python|java\/|go-http|okhttp|axios|node-fetch|headless|lighthouse|pagespeed|gtmetrix|pingdom|uptime|monitor|facebookexternalhit|whatsapp|telegram|preview|scanner|httpclient|php|ruby|perl|semrush|ahrefs|mj12|dotbot|petal|yandex|baidu|bytespider|gptbot|claude|ccbot/i';

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if (! $this->layakDicatat($request, $response)) {
                return;
            }

            $ua = (string) $request->userAgent();

            PageView::create([
                'path' => Str::limit('/'.ltrim($request->path(), '/'), 500, ''),
                'title' => $this->judul($response),
                'route_name' => $request->route()?->getName(),
                'referrer_host' => $this->referrer($request),
                'device' => $this->perangkat($ua),
                'visitor_hash' => hash('sha256', $request->ip().'|'.$ua.'|'.today()->toDateString().'|'.config('app.key')),
                'viewed_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e); // pencatatan statistik tidak boleh mengganggu situs
        }
    }

    private function layakDicatat(Request $request, Response $response): bool
    {
        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200) {
            return false;
        }

        if (! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return false;
        }

        $segmen = strtolower((string) $request->segment(1));
        if (in_array($segmen, self::ABAIKAN, true)) {
            return false;
        }

        // Permintaan prefetch browser bukan kunjungan.
        $purpose = strtolower($request->header('Sec-Purpose', $request->header('Purpose', '')));
        if (str_contains($purpose, 'prefetch')) {
            return false;
        }

        $ua = (string) $request->userAgent();
        if ($ua === '' || preg_match(self::BOT, $ua)) {
            return false;
        }

        // Admin/editor yang sedang login tidak dihitung agar angka tidak membengkak.
        return ! $request->user();
    }

    private function judul(Response $response): ?string
    {
        $html = (string) $response->getContent();

        if (! preg_match('/<title[^>]*>(.*?)<\/title>/si', substr($html, 0, 20000), $m)) {
            return null;
        }

        $judul = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return $judul === '' ? null : Str::limit($judul, 250, '');
    }

    private function referrer(Request $request): ?string
    {
        $host = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST);

        if (! $host || strcasecmp($host, $request->getHost()) === 0) {
            return null; // langsung dibuka atau pindah dari halaman situs sendiri
        }

        return Str::limit(strtolower(preg_replace('/^www\./i', '', $host)), 190, '');
    }

    private function perangkat(string $ua): string
    {
        if (preg_match('/ipad|tablet|kindle|silk|playbook|(android(?!.*mobile))/i', $ua)) {
            return 'tablet';
        }

        return preg_match('/mobi|iphone|ipod|android|blackberry|opera mini|iemobile/i', $ua) ? 'mobile' : 'desktop';
    }
}
