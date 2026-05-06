<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BillingCustomer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClientProfileUpdateController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $payload = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $user?->update([
            'name' => $payload['name'],
        ]);

        $clientEmail = mb_strtolower((string) $user?->email);
        $billingCustomer = BillingCustomer::query()
            ->where('user_id', $user?->id)
            ->orWhereRaw('LOWER(email) = ?', [$clientEmail])
            ->first();

        if ($billingCustomer) {
            $billingCustomer->update([
                'name' => $payload['name'],
                'user_id' => $user?->id,
            ]);
        }

        return redirect()
            ->route('client.portal.index')
            ->with('status', 'Profile updated successfully.');
    }
}
