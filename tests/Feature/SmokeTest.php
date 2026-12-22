<?php

use Tests\TestCase;

it('uses the ClassFlow application name', function (): void {
    expect(config('app.name'))->toBe('ClassFlow');
});

it('loads the Filament admin login page', function (): void {
    /** @var TestCase $this */
    $this->get('/admin/login')->assertOk();
});

it('reports application health', function (): void {
    $this->get('/up')->assertOk();
});
