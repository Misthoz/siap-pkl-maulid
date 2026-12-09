<?php

namespace Tests\Feature;

use Database\Seeders\BidangSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_loads_successfully_with_bidangs(): void
    {
        $this->seed(BidangSeeder::class);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('SIAP PKL');
        $response->assertSee('Bidang Perumahan');
    }
}
