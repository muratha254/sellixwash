<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PwaController extends Controller
{
    public function manifest(): Response
    {
        $scope = rtrim(url('/'), '/') . '/';

        return $this->manifestResponse($scope, $scope, fleet_system_name() . ' point of sale');
    }

    public function portalManifest(Request $request): Response
    {
        $scope = rtrim(url('/'), '/') . '/';
        $slug = $request->route('company');
        $company = is_string($slug) && $slug !== ''
            ? Company::query()->where('slug', $slug)->where('is_active', true)->first()
            : null;
        if (is_string($slug) && $slug !== '' && ! $company) {
            abort(404);
        }
        $start = $company
            ? route('portal.company', ['company' => $company->slug])
            : route('portal.home');

        return $this->manifestResponse($start, $scope, 'Track your laundry and get a notice when it is ready for delivery.', $company ? $company->name : null);
    }

    private function manifestResponse(string $startUrl, string $scope, string $description, ?string $appName = null): Response
    {
        $name = $appName ?: fleet_system_name();
        $short = $appName ?: fleet_system_short_name();
        if (mb_strlen($short) > 12) {
            $short = $appName ? mb_substr($short, 0, 12) : 'Laundry';
        }

        $payload = [
            'id' => $startUrl,
            'name' => $name,
            'short_name' => $short,
            'description' => $description,
            'start_url' => $startUrl,
            'scope' => $scope,
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#1c252b',
            'theme_color' => '#1565C0',
            'lang' => 'en',
            'icons' => [
                [
                    'src' => asset('img/pwa/icon-192.png') . '?v=2',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('img/pwa/icon-512.png') . '?v=2',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => asset('img/pwa/icon-512.png') . '?v=2',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ],
        ];

        return response(json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), 200, [
            'Content-Type' => 'application/manifest+json',
            'Cache-Control' => 'no-cache',
        ]);
    }

    public function serviceWorker(): Response
    {
        $path = public_path('sw.js');
        abort_unless(is_file($path), 404);

        $stamp = $this->appVersionStamp();
        $body = str_replace('__APP_VERSION__', $stamp, file_get_contents($path));
        $body .= "\n// build: " . $stamp . "\n";

        return response($body, 200, [
            'Content-Type' => 'application/javascript; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Service-Worker-Allowed' => $this->serviceWorkerScope(),
        ]);
    }

    public function version()
    {
        return response()->json([
            'version' => $this->appVersionStamp(),
        ], 200, [
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    private function appVersionStamp(): string
    {
        $files = array_merge(
            [
                public_path('sw.js'),
                public_path('js/pwa.js'),
                public_path('css/pwa.css'),
                public_path('css/sellix-app.css'),
                public_path('css/fleet-theme.css'),
            ],
            glob(app_path('Http/Controllers/*.php')) ?: [],
            glob(resource_path('views/layouts/*.blade.php')) ?: []
        );
        $times = [];
        foreach ($files as $file) {
            if (is_file($file)) {
                $times[] = filemtime($file);
            }
        }

        return (string) (max($times) ?: time());
    }

    private function serviceWorkerScope(): string
    {
        $path = parse_url(url('/'), PHP_URL_PATH);

        if (! $path || $path === '/') {
            return '/';
        }

        return rtrim($path, '/') . '/';
    }
}
