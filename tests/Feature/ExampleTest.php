<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\RexarStoreTestSeeder;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $this->seed(RexarStoreTestSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('REXAR');
    }
}
