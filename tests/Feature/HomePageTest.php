<?php

declare(strict_types=1);

it('renders the Indonesian home page and login link', function (): void {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('lang="id"', false)
        ->assertSee('Klinik Pratama')
        ->assertSee('Masuk menggunakan akun')
        ->assertSee(route('login'));
});

it('uses the Indonesian locale and clinic timezone', function (): void {
    expect(config('app.locale'))->toBe('id')
        ->and(config('app.timezone'))->toBe('Asia/Jakarta');
});
