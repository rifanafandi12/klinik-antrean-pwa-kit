<?php

declare(strict_types=1);

it('renders the Indonesian bootstrap home page', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('lang="id"', false)
        ->assertSee('Kerangka awal aplikasi antrean telah siap.')
        ->assertSee('Gunakan prosedur pendaftaran manual klinik');
});

it('uses the Indonesian locale and clinic timezone', function (): void {
    expect(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});
