<?php

namespace Tests\Feature;

use App\Mail\ContactSubmissionInternalAlert;
use App\Mail\ContactSubmissionReceived;
use App\Models\ContactSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_submission_is_persisted_and_emails_are_sent(): void
    {
        Mail::fake();

        $response = $this->post('/contact', [
            'name' => 'Jordan Elphick',
            'email' => 'jordan@example.com',
            'company' => 'Fluxora',
            'subject' => 'Need launch support',
            'message' => 'Please prepare onboarding and billing setup.',
        ]);

        $response->assertRedirect('/contact');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('contact_submissions', [
            'email' => 'jordan@example.com',
            'subject' => 'Need launch support',
        ]);

        $submission = ContactSubmission::query()->firstOrFail();

        Mail::assertSent(ContactSubmissionReceived::class, function (ContactSubmissionReceived $mail) use ($submission): bool {
            return $mail->submission->is($submission);
        });

        Mail::assertSent(ContactSubmissionInternalAlert::class, function (ContactSubmissionInternalAlert $mail) use ($submission): bool {
            return $mail->submission->is($submission);
        });
    }
}
