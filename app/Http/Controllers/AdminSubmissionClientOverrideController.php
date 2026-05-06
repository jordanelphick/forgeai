<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Models\BriefSubmission;
use App\Services\AdminAuditLogger;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AdminSubmissionClientOverrideController extends Controller
{
    public function __invoke(Request $request, string $submissionId, AdminAuditLogger $auditLogger, ClientLifecycleNotifier $notifier): RedirectResponse
    {
        $actorRole = (string) (Auth::user()?->role ?? '');
        if ($actorRole !== 'admin') {
            abort(403, 'Only admin users can apply payment overrides.');
        }

        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $payload = $request->validate([
            'payment_override_reason' => ['required', 'string', 'min:20', 'max:4000'],
            'override_acknowledged' => ['accepted'],
        ]);
        $requiresSecondApproval = (bool) config('admin.payment_override_requires_second_approval', false);

        $clientEmail = trim((string) $submission->client_email);
        if ($clientEmail === '') {
            return redirect()
                ->route('admin.submissions.show', ['submissionId' => $submissionId])
                ->withErrors(['payment_override_reason' => 'Submission has no client email; cannot create managed client record.']);
        }

        $existing = BillingCustomer::query()
            ->whereRaw('LOWER(email) = ?', [Str::lower($clientEmail)])
            ->first();

        $beforeState = $existing ? [
            'payment_override_enabled' => (bool) $existing->payment_override_enabled,
            'payment_override_reason' => $existing->payment_override_reason,
            'account_status' => $existing->account_status,
            'current_stage_month' => $existing->current_stage_month,
            'service_stage_label' => $existing->service_stage_label,
        ] : [];

        if ($existing) {
            $existing->update([
                'name' => $existing->name ?: (string) $submission->business_name,
                'account_status' => $requiresSecondApproval ? $existing->account_status : 'active',
                'current_stage_month' => $existing->current_stage_month ?? 1,
                'service_stage_label' => $existing->service_stage_label ?: 'Launch',
                'payment_override_enabled' => ! $requiresSecondApproval,
                'payment_override_reason' => trim((string) $payload['payment_override_reason']),
                'payment_override_status' => $requiresSecondApproval ? 'pending_approval' : 'approved',
                'payment_override_requested_by_user_id' => Auth::id(),
                'payment_override_requested_at' => now(),
                'payment_override_approved_by_user_id' => $requiresSecondApproval ? null : Auth::id(),
                'payment_override_approved_at' => $requiresSecondApproval ? null : now(),
            ]);
            $targetCustomer = $existing;
        } else {
            $targetCustomer = BillingCustomer::query()->create([
                'email' => $clientEmail,
                'name' => (string) $submission->business_name,
                'stripe_customer_id' => 'manual_override_'.Str::lower($submissionId),
                'account_status' => $requiresSecondApproval ? 'at_risk' : 'active',
                'current_stage_month' => 1,
                'service_stage_label' => 'Launch',
                'account_notes' => 'Created from admin submission override.',
                'payment_override_enabled' => ! $requiresSecondApproval,
                'payment_override_reason' => trim((string) $payload['payment_override_reason']),
                'payment_override_status' => $requiresSecondApproval ? 'pending_approval' : 'approved',
                'payment_override_requested_by_user_id' => Auth::id(),
                'payment_override_requested_at' => now(),
                'payment_override_approved_by_user_id' => $requiresSecondApproval ? null : Auth::id(),
                'payment_override_approved_at' => $requiresSecondApproval ? null : now(),
            ]);
        }

        $auditLogger->log(
            'admin.client.payment_override.applied',
            $targetCustomer,
            $beforeState,
            [
                'payment_override_enabled' => (bool) $targetCustomer->payment_override_enabled,
                'payment_override_reason' => $targetCustomer->payment_override_reason,
                'account_status' => $targetCustomer->account_status,
                'current_stage_month' => $targetCustomer->current_stage_month,
                'service_stage_label' => $targetCustomer->service_stage_label,
            ],
            [
                'submission_id' => $submission->submission_id,
                'submission_email' => $submission->client_email,
                'requires_second_approval' => $requiresSecondApproval,
            ]
        );

        if ((bool) $targetCustomer->payment_override_enabled) {
            $notifier->sendOnboarding($targetCustomer);
        }

        return redirect()
            ->route('admin.clients.index')
            ->with('status', $requiresSecondApproval
                ? 'Payment override requested. A second admin approval is required.'
                : 'Submission promoted to managed client with payment override enabled.');
    }
}
