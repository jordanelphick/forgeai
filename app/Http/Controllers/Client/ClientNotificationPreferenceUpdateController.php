<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BillingCustomer;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClientNotificationPreferenceUpdateController extends Controller
{
    public function __invoke(Request $request, ClientLifecycleNotifier $notifier): RedirectResponse
    {
        $user = Auth::user();
        $email = mb_strtolower((string) $user?->email);

        $billingCustomer = BillingCustomer::query()
            ->where('user_id', $user?->id)
            ->orWhereRaw('LOWER(email) = ?', [$email])
            ->latest()
            ->first();

        if (! $billingCustomer) {
            return redirect()->route('client.portal.index')->withErrors([
                'notifications' => 'No linked client account found.',
            ]);
        }

        $payload = $request->validate([
            'preferred_channel' => ['required', Rule::in(['email'])],
            'email_enabled' => ['nullable', 'boolean'],
            'onboarding_enabled' => ['nullable', 'boolean'],
            'monthly_kickoff_enabled' => ['nullable', 'boolean'],
            'milestone_enabled' => ['nullable', 'boolean'],
            'payment_risk_enabled' => ['nullable', 'boolean'],
            'closure_enabled' => ['nullable', 'boolean'],
        ]);

        $preference = $notifier->ensurePreference($billingCustomer);
        $preference->update([
            'preferred_channel' => $payload['preferred_channel'],
            'email_enabled' => $request->boolean('email_enabled'),
            'onboarding_enabled' => $request->boolean('onboarding_enabled'),
            'monthly_kickoff_enabled' => $request->boolean('monthly_kickoff_enabled'),
            'milestone_enabled' => $request->boolean('milestone_enabled'),
            'payment_risk_enabled' => $request->boolean('payment_risk_enabled'),
            'closure_enabled' => $request->boolean('closure_enabled'),
        ]);

        return redirect()->route('client.portal.index')->with('status', 'Notification preferences updated.');
    }
}
