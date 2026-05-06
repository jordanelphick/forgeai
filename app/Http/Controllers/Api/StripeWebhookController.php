<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessStripeWebhookEvent;
use App\Models\BillingWebhookEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StripeWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $payload = (string) $request->getContent();
        $signatureHeader = (string) $request->header('Stripe-Signature', '');
        $signingSecret = (string) config('services.stripe.webhook_secret');

        if (! $this->isValidSignature($payload, $signatureHeader, $signingSecret)) {
            return response()->json(['message' => 'Invalid Stripe signature.'], 401);
        }

        $event = json_decode($payload, true);
        if (! is_array($event) || ! isset($event['id'], $event['type'])) {
            return response()->json(['message' => 'Invalid webhook payload.'], 422);
        }

        if (BillingWebhookEvent::query()->where('event_id', $event['id'])->exists()) {
            return response()->json(['status' => 'duplicate_ignored']);
        }

        $logRecord = BillingWebhookEvent::query()->create([
            'provider' => 'stripe',
            'event_id' => (string) $event['id'],
            'event_type' => (string) $event['type'],
            'payload' => $event,
        ]);

        ProcessStripeWebhookEvent::dispatch($logRecord->id);

        return response()->json([
            'status' => 'accepted',
            'event_id' => $logRecord->event_id,
        ], 202);
    }

    private function isValidSignature(string $payload, string $signatureHeader, string $secret): bool
    {
        if ($secret === '' || $signatureHeader === '') {
            return false;
        }

        $segments = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key !== null && $value !== null) {
                $segments[$key][] = $value;
            }
        }

        $timestamp = $segments['t'][0] ?? null;
        $signatures = $segments['v1'] ?? [];

        if (! is_string($timestamp) || $timestamp === '' || $signatures === []) {
            return false;
        }

        $signedPayload = $timestamp.'.'.$payload;
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        foreach ($signatures as $candidate) {
            if (hash_equals($expected, (string) $candidate)) {
                return true;
            }
        }

        return false;
    }
}
