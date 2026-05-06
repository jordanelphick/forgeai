<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\BillingCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class StripeBillingPortalController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $request->validate([
            'return_url' => ['required', 'url', 'max:500'],
        ]);

        $user = Auth::user();
        $clientEmail = mb_strtolower((string) $user?->email);
        $customer = BillingCustomer::query()
            ->where('user_id', $user?->id)
            ->orWhereRaw('LOWER(email) = ?', [$clientEmail])
            ->first();

        if (! $customer) {
            return response()->json(['message' => 'No billing customer linked to this account.'], 404);
        }

        if ((bool) $customer->payment_override_enabled) {
            return response()->json([
                'portal_url' => route('client.portal.index', ['billing_override' => 'active']),
                'mode' => 'override',
                'message' => 'Billing override mode is active. External billing portal is bypassed for operational testing.',
            ]);
        }

        if ($customer->user_id === null && $user) {
            $customer->update(['user_id' => $user->id]);
        }

        $secretKey = (string) config('services.stripe.secret');
        if ($secretKey === '') {
            return response()->json(['message' => 'Stripe secret key is not configured.'], 503);
        }

        $response = Http::asForm()
            ->withBasicAuth($secretKey, '')
            ->timeout(20)
            ->post('https://api.stripe.com/v1/billing_portal/sessions', [
                'customer' => $customer->stripe_customer_id,
                'return_url' => (string) $request->input('return_url'),
            ]);

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Unable to create billing portal session.',
                'provider_status' => $response->status(),
                'provider_response' => $response->json(),
            ], 502);
        }

        return response()->json([
            'portal_url' => $response->json('url'),
        ]);
    }
}
