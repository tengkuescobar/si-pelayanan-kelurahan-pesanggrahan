<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogBoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_oversize_html_always_returns_to_the_clean_catalog(): void
    {
        $url = '/layanan?q='.str_repeat('a', 101);
        $response = $this->get($url)->assertRedirect('/layanan')->assertSessionHasErrors('q');
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->get('/layanan')->assertOk()->assertSee('Periksa kembali isian Anda')->assertSee('100 karakter');
    }

    public function test_repeated_url_after_invalid_json_does_not_redirect_to_itself(): void
    {
        $url = '/layanan?q='.str_repeat('a', 101);
        $this->get('/layanan')->assertOk();
        $this->getJson($url)->assertUnprocessable()->assertJsonValidationErrors('q');
        $response = $this->withSession(['_previous.url' => url($url)])->get($url)
            ->assertRedirect('/layanan')->assertSessionHasErrors('q');
        $cookie = config('session.cookie');
        $this->withCookie($cookie, $response->getCookie($cookie)->getValue())
            ->get('/layanan')->assertOk()->assertSee('Periksa kembali isian Anda')->assertSee('100 karakter');
        $this->get('/layanan?q='.str_repeat('a', 100))->assertOk();
    }
}
