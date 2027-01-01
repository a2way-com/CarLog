<?php

it('serves the app shell without setting cookies', function () {
    $response = $this->get('/');

    $response->assertOk()
        ->assertSee('<title>CarLog</title>', false)
        ->assertSee('rel="manifest" href="/manifest.webmanifest"', false)
        ->assertSee('name="theme-color" content="#17130f"', false)
        ->assertSee('id="carName"', false)
        ->assertSee('id="carSwitchBtn"', false)
        ->assertSee('id="editCarBtn"', false)
        ->assertSee('id="carsDialog"', false)
        ->assertSee('id="addCarForm"', false)
        ->assertSee('id="newCarName"', false)
        ->assertSee('id="carDialog"', false)
        ->assertSee('id="entryCarName"', false)
        ->assertSee('id="pager"', false)
        ->assertSee('id="entryDialog"', false)
        ->assertSee('src="/app.js"', false);

    expect($response->headers->has('Set-Cookie'))->toBeFalse();
});

it('serves an installable manifest with icons and phone shortcuts', function () {
    $response = $this->get('/manifest.webmanifest');

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json; charset=utf-8');

    $manifest = json_decode($response->getContent(), true);

    expect($manifest['name'])->toBe('CarLog')
        ->and($manifest['short_name'])->toBe('CarLog')
        ->and($manifest['display'])->toBe('standalone')
        ->and($manifest['start_url'])->toBe('/')
        ->and($manifest['scope'])->toBe('/')
        ->and(array_column($manifest['icons'], 'purpose'))->toContain('any', 'maskable')
        ->and(array_column($manifest['shortcuts'], 'url'))->toBe([
            '/?add=refuel',
            '/?add=service',
            '/?add=tyre_change',
            '/?add=tyre_inflate',
        ]);

    foreach ($manifest['icons'] as $icon) {
        expect(is_file(public_path(ltrim($icon['src'], '/'))))->toBeTrue("Missing icon {$icon['src']}");
    }
});

it('serves the service worker from the root scope', function () {
    $response = $this->get('/sw.js');

    $response->assertOk()
        ->assertHeader('Content-Type', 'text/javascript; charset=utf-8');

    expect($response->getContent())
        ->toContain("addEventListener('fetch'")
        ->toContain("caches.match('/')")
        ->toContain("url.pathname.startsWith('/api/')");
});

it('ships the PWA assets in public', function () {
    foreach ([
        'app.js',
        'styles.css',
        'manifest.webmanifest',
        'sw.js',
        'icons/icon.svg',
        'icons/icon-maskable.svg',
        'icons/icon-192.png',
        'icons/icon-512.png',
        'icons/icon-maskable-192.png',
        'icons/icon-maskable-512.png',
    ] as $asset) {
        expect(is_file(public_path($asset)))->toBeTrue("Missing public/{$asset}");
    }
});
