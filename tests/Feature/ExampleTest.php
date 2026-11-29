<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_returns_landing_page_for_guest(): void
    {
        $this->get('/')->assertStatus(200);
    }
}
