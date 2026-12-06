<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_homepage_shows_public_landing_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Laporkan Kerusakan');
    }
}
