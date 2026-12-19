<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_portal_is_available_to_guests(): void
    {
        foreach (['/', '/layanan', '/masuk', '/daftar', '/lacak', '/panduan'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
