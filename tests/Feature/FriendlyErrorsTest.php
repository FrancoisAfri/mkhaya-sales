<?php

namespace Tests\Feature;

use Illuminate\Foundation\ViteManifestNotFoundException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Every error ends on the branded Mkhaya page, or inside the app on a message,
 * never the bare "Oops! An Error Occurred". Same test in every Mkhaya app.
 */
class FriendlyErrorsTest extends TestCase
{
    public function test_a_missing_build_shows_the_page_that_refreshes_itself(): void
    {
        config(['app.debug' => true]);
        Route::get('/__build-missing', fn () => throw new ViteManifestNotFoundException('Vite manifest not found'));

        $this->get('/__build-missing')->assertStatus(503)->assertHeader('Retry-After', '30')
            ->assertSee('We are updating the system')->assertSee('X-Maintenance-Probe', false);
    }

    public function test_every_error_gets_the_branded_page(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/__no-access', fn () => abort(403, 'Only the practice administrator can do this.'));
        Route::middleware('web')->get('/__gone', fn () => abort(404));
        Route::middleware('web')->get('/__teapot', fn () => abort(418));
        Route::middleware('web')->get('/__boom', fn () => throw new \RuntimeException('boom'));

        $this->get('/__no-access')->assertStatus(403)->assertSee('You do not have access to this')
            ->assertSee('Only the practice administrator can do this.')->assertSee('Go back')->assertDontSee('Oops! An Error Occurred');
        $this->get('/__gone')->assertStatus(404)->assertSee('We could not find that page');
        $this->get('/__teapot')->assertStatus(418)->assertSee('That could not be done');
        $this->get('/__boom')->assertStatus(500)->assertSee('Something went wrong on our side')->assertDontSee('boom');
    }

    public function test_inside_the_app_the_person_stays_on_their_page_and_is_told_why(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/__only-get', fn () => 'x');
        Route::middleware('web')->post('/__save-fails', fn () => throw new \RuntimeException('database down'));

        $this->withHeaders(['X-Inertia' => 'true', 'referer' => url('/somewhere')])->put('/__only-get')
            ->assertRedirect(url('/somewhere'))
            ->assertSessionHas('error', fn ($m) => str_starts_with($m, 'That did not go through'));

        $this->withHeaders(['X-Inertia' => 'true', 'referer' => url('/form')])->post('/__save-fails')
            ->assertRedirect(url('/form'))
            ->assertSessionHas('error', fn ($m) => str_starts_with($m, 'Something went wrong on our side') && ! str_contains($m, 'database'));
    }

    public function test_an_expired_page_is_refreshed(): void
    {
        Route::middleware('web')->post('/__expired', fn () => abort(419));

        $this->withHeaders(['referer' => url('/somewhere')])->post('/__expired')
            ->assertRedirect(url('/somewhere'));
        $this->postJson('/__expired')->assertStatus(419);
    }
}
