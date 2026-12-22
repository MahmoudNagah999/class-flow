<?php

use App\Enums\StudentStatus;
use App\Filament\Widgets\DashboardStats;
use App\Models\Student;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

it('switches the dashboard locale and stores it in the session', function (): void {
    $response = $this->post('/locale/ar');

    $response->assertRedirect();
    $response->assertSessionHas('locale', 'ar');
});

it('rejects unsupported dashboard locales', function (): void {
    $this->post('/locale/fr')->assertNotFound();
});

it('shows tenant-scoped active student metrics', function (): void {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    app(TenantContext::class)->setCurrent($user->tenant);
    Student::factory()->create(['status' => StudentStatus::Active]);
    Student::factory()->create(['status' => StudentStatus::Left]);

    app(TenantContext::class)->setCurrent($otherUser->tenant);
    Student::factory()->count(3)->create(['status' => StudentStatus::Active]);

    app(TenantContext::class)->setCurrent($user->tenant);

    $this->actingAs($user)
        ->get('/admin')
        ->assertOk()
        ->assertSee('EN')
        ->assertSee('AR');

    Livewire::test(DashboardStats::class)
        ->assertSee(__('dashboard.active_students'))
        ->assertSee('1');
});
