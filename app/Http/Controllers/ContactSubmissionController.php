<?php

namespace App\Http\Controllers;

use App\Mail\ContactSubmissionInternalAlert;
use App\Mail\ContactSubmissionReceived;
use App\Models\ContactSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactSubmissionController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $payload = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:160'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $submission = ContactSubmission::query()->create($payload);

        Mail::to($submission->email)->send(new ContactSubmissionReceived($submission));

        $supportEmail = (string) config('mail.from.address');
        if ($supportEmail !== '') {
            Mail::to($supportEmail)->send(new ContactSubmissionInternalAlert($submission));
        }

        return redirect()
            ->route('contact')
            ->with('status', 'Thanks, your message has been received. We will reply within one business day.');
    }
}
