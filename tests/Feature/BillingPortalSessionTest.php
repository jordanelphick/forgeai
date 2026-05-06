<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class BillingPortalSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_user_can_create_billing_portal_session(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        BillingCustomer::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'name' => $user->name,
            'stripe_customer_id' => 'cus_portal_1',
        ]);

        config()->set('services.stripe.secret', 'sk_test_123');

        Http::fake([
            'https://api.stripe.com/v1/billing_portal/sessions' => Http::response([
                'url' => 'https://billing.stripe.com/p/session_123',
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/billing/portal-session', [
            'return_url' => 'https://fluxora.test/account',
        ]);

        $response->assertOk()->assertJson([
            'portal_url' => 'https://billing.stripe.com/p/session_123',
        ]);
    }
}
