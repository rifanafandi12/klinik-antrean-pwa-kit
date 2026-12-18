<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('[NFR-05] provides an installable Indonesian manifest and 192, 512, and maskable icons', function (): void {
    $manifestContents = file_get_contents(public_path('manifest.webmanifest'));
    expect($manifestContents)->toBeString();
    $manifest = json_decode($manifestContents, true, flags: JSON_THROW_ON_ERROR);

    expect($manifest['lang'])->toBe('id')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['start_url'])->toBe('/')
        ->and($manifest['icons'])->toHaveCount(3);

    foreach ($manifest['icons'] as $icon) {
        $image = getimagesize(public_path(ltrim($icon['src'], '/')));
        expect($image)->not->toBeFalse()
            ->and($image[0])->toBe($icon['sizes'] === '192x192' ? 192 : 512)
            ->and($image[1])->toBe($image[0]);
    }

    expect($manifest['icons'][2]['purpose'])->toBe('maskable');
});

it('[NFR-05/NFR-06] caches only offline content and icons, uses network-first navigation, and clears app cache on logout', function (): void {
    $worker = file_get_contents(public_path('service-worker.js'));
    $applicationScript = file_get_contents(resource_path('js/app.js'));
    $offlinePage = file_get_contents(public_path('offline.html'));

    expect($worker)->toBeString()
        ->toContain("'/offline.html'")
        ->toContain("'/icons/icon-192.png'")
        ->toContain("'/icons/icon-512.png'")
        ->toContain("'/icons/icon-512-maskable.png'")
        ->toContain('`${CACHE_PREFIX}v2`')
        ->toContain('cache.addAll(STATIC_ASSETS)')
        ->toContain("request.mode === 'navigate'")
        ->toContain('fetch(request).catch')
        ->toContain('key.startsWith(CACHE_PREFIX)')
        ->toContain('map((key) => caches.delete(key))')
        ->toContain("event.data?.type !== 'CLEAR_APP_CACHE'")
        ->not->toMatch('/(?:caches|cache)\.put\s*\(/')
        ->and($applicationScript)->toContain("pathname !== '/logout'")->toContain("type: 'CLEAR_APP_CACHE'")->toContain('activeWorker.then')
        ->and($offlinePage)->toContain('Gunakan prosedur manual sementara')->not->toContain('NAMA-PRIBADI-SENTINEL');
});
