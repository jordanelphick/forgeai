<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_the_innovative_pricing_page_returns_a_successful_response(): void
    {
        $response = $this->get('/innovative-pricing');

        $response->assertStatus(200);
        $response->assertSee('Every client starts at Launch, then pays less over time.');
    }

    public function test_the_contact_page_returns_a_successful_response(): void
    {
        $response = $this->get('/contact');

        $response->assertStatus(200);
        $response->assertSee('Contact Fluxora');
    }
}
