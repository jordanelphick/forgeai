<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class StripeCheckoutSessionController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->validate([
            'price_id' => ['nullable', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'success_url' => ['required', 'url', 'max:500'],
            'cancel_url' => ['required', 'url', 'max:500'],
        ]);

        $secretKey = (string) config('services.stripe.secret');
        if ($secretKey === '') {
            return response()->json(['message' => 'Stripe secret key is not configured.'], 503);
        }

        $priceId = (string) ($payload['price_id'] ?? config('services.stripe.launch_price_id', ''));
        if ($priceId === '') {
            return response()->json(['message' => 'Stripe launch price is not configured.'], 503);
        }

        $response = Http::asForm()
            ->withBasicAuth($secretKey, '')
            ->timeout(20)
            ->post('https://api.stripe.com/v1/checkout/sessions', [
                'mode' => 'subscription',
                'success_url' => $payload['success_url'],
                'cancel_url' => $payload['cancel_url'],
                'customer_email' => $payload['email'],
                'line_items[0][price]' => $priceId,
                'line_items[0][quantity]' => 1,
            ]);

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Unable to create checkout session.',
                'provider_status' => $response->status(),
                'provider_response' => $response->json(),
            ], 502);
        }

        $session = $response->json();

        return response()->json([
            'checkout_session_id' => $session['id'] ?? null,
            'checkout_url' => $session['url'] ?? null,
        ]);
    }
}
