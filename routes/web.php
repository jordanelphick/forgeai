<?php

use App\Http\Controllers\BriefClientReportController;
use App\Http\Controllers\BriefIterationPageController;
use App\Http\Controllers\ClientGeneratedWebsiteController;
use App\Http\Controllers\AdminGeneratedWebsiteController;
use App\Http\Controllers\AdminBriefJobDashboardController;
use App\Http\Controllers\AdminBriefJobRecrawlController;
use App\Http\Controllers\BriefPreviewPageController;
use App\Http\Controllers\AdminBillingReconciliationUpdateController;
use App\Http\Controllers\AdminClientAccountUpdateController;
use App\Http\Controllers\AdminClientDashboardController;
use App\Http\Controllers\AdminClientStageAdvanceController;
use App\Http\Controllers\AdminClientWorkflowItemUpdateController;
use App\Http\Controllers\AdminPaymentOverrideApprovalController;
use App\Http\Controllers\AdminSubmissionClientOverrideController;
use App\Http\Controllers\AdminSubmissionProgressControlController;
use App\Http\Controllers\AdminSubmissionWebsiteGenerationStatusController;
use App\Http\Controllers\Admin\LaunchMetricsController;
use App\Http\Controllers\AdminWebsiteGenerationMetricsController;
use App\Http\Controllers\Client\ClientPortalController;
use App\Http\Controllers\Client\ClientProfileUpdateController;
use App\Http\Controllers\Client\ClientNotificationPreferenceUpdateController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Billing\StripeCheckoutSessionController;
use App\Http\Controllers\Billing\StripeBillingPortalController;
use App\Http\Controllers\AdminSubmissionDashboardController;
use App\Http\Controllers\AdminSubmissionDetailController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\ContactSubmissionController;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;

Route::get('/', function () {
    return view('welcome');
})->name('home');

Route::get('/pricing', function () {
    return view('pricing');
})->name('pricing');

Route::get('/innovative-pricing', function () {
    return view('innovative-pricing');
})->name('innovative-pricing');

Route::get('/workflow', function () {
    return view('workflow');
})->name('workflow');

Route::get('/contact', function () {
    return view('contact');
})->name('contact');

Route::post('/contact', ContactSubmissionController::class)->name('contact.submit');
Route::post('/billing/checkout-session', StripeCheckoutSessionController::class)
    ->middleware('throttle:20,1')
    ->name('billing.checkout-session');
Route::post('/billing/portal-session', StripeBillingPortalController::class)
    ->middleware(['auth', 'verified', 'throttle:20,1'])
    ->name('billing.portal-session');

Route::get('/privacy', fn () => view('legal.privacy'))->name('legal.privacy');
Route::get('/terms', fn () => view('legal.terms'))->name('legal.terms');
Route::get('/cookie-policy', fn () => view('legal.cookie-policy'))->name('legal.cookie-policy');
Route::get('/refund-policy', fn () => view('legal.refund-policy'))->name('legal.refund-policy');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'resetPassword'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:6,1')->name('verification.send');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/client/portal', ClientPortalController::class)->name('client.portal.index');
    Route::post('/client/portal/profile', ClientProfileUpdateController::class)->name('client.portal.profile.update');
    Route::post('/client/portal/notifications', ClientNotificationPreferenceUpdateController::class)->name('client.portal.notifications.update');
});

Route::get('/admin/tools', function () {
    $toolViews = collect(File::files(resource_path('views/tools')))
        ->filter(fn ($file) => Str::endsWith($file->getFilename(), '.blade.php'))
        ->filter(fn ($file) => $file->getFilename() !== 'index.blade.php')
        ->map(function ($file) {
            $slug = Str::before($file->getFilename(), '.blade.php');
            $title = Str::of($slug)->replace('-', ' ')->title()->toString();
            $description = 'Open this tool.';
            $content = File::get($file->getPathname());

            if (preg_match('/<h1[^>]*>(.*?)<\/h1>/is', $content, $headingMatch)) {
                $cleanHeading = trim(strip_tags($headingMatch[1]));
                if ($cleanHeading !== '') {
                    $title = $cleanHeading;
                }
            }

            if (preg_match('/<p[^>]*>(.*?)<\/p>/is', $content, $paragraphMatch)) {
                $cleanParagraph = trim(preg_replace('/\s+/', ' ', strip_tags($paragraphMatch[1])));
                if ($cleanParagraph !== '') {
                    $description = $cleanParagraph;
                }
            }

            return [
                'slug' => $slug,
                'title' => $title,
                'description' => $description,
                'url' => route('tools.show', ['tool' => $slug]),
            ];
        })
        ->sortBy('title')
        ->values();

    return view('tools.index', [
        'tools' => $toolViews,
    ]);
})->middleware(['auth', 'verified', 'admin.access'])->name('tools.index');

Route::get('/briefs/{submissionId}/published', BriefClientReportController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->name('briefs.published');

Route::get('/briefs/{submissionId}/preview', BriefPreviewPageController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->name('briefs.preview');

Route::get('/briefs/{submissionId}/iteration-1', BriefIterationPageController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->name('briefs.iteration-1');

Route::get('/briefs/{submissionId}/generated-website/{version}', ClientGeneratedWebsiteController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->whereNumber('version')
    ->name('briefs.generated-website');

Route::get('/admin/submissions', AdminSubmissionDashboardController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.index');

Route::get('/admin/submissions/{submissionId}', AdminSubmissionDetailController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.show');

Route::post('/admin/submissions/{submissionId}/website-generate', [AdminGeneratedWebsiteController::class, 'generate'])
    ->where('submissionId', '[A-Za-z0-9]+')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.website-generate');

Route::get('/admin/submissions/{submissionId}/website-generation-status', AdminSubmissionWebsiteGenerationStatusController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.website-generation-status');

Route::post('/admin/submissions/{submissionId}/website-delete', [AdminGeneratedWebsiteController::class, 'delete'])
    ->where('submissionId', '[A-Za-z0-9]+')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.website-delete');

Route::get('/admin/submissions/{submissionId}/generated-website/{version}', [AdminGeneratedWebsiteController::class, 'show'])
    ->where('submissionId', '[A-Za-z0-9]+')
    ->whereNumber('version')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.generated-website');

Route::get('/admin/clients', AdminClientDashboardController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.clients.index');

Route::get('/admin/brief-jobs', AdminBriefJobDashboardController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.brief-jobs.index');

Route::post('/admin/brief-jobs/{jobId}/recrawl', AdminBriefJobRecrawlController::class)
    ->where('jobId', '[A-Za-z0-9]+')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.brief-jobs.recrawl');

Route::get('/admin/launch-metrics', LaunchMetricsController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.launch-metrics.index');

Route::get('/admin/website-generation-metrics', AdminWebsiteGenerationMetricsController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.website-generation-metrics.index');

Route::post('/admin/clients/{billingCustomer}', AdminClientAccountUpdateController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.clients.update');

Route::post('/admin/clients/{billingCustomer}/billing-reconciliation', AdminBillingReconciliationUpdateController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.clients.billing-reconciliation.update');

Route::post('/admin/clients/{billingCustomer}/workflow-items/{workflowItem}', AdminClientWorkflowItemUpdateController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.clients.workflow-items.update');

Route::post('/admin/clients/{billingCustomer}/advance-stage', AdminClientStageAdvanceController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.clients.advance-stage');

Route::post('/admin/submissions/{submissionId}/override-client', AdminSubmissionClientOverrideController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.override-client');

Route::post('/admin/submissions/{submissionId}/progress-control', AdminSubmissionProgressControlController::class)
    ->where('submissionId', '[A-Za-z0-9]+')
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.submissions.progress-control');

Route::post('/admin/clients/{billingCustomer}/approve-payment-override', AdminPaymentOverrideApprovalController::class)
    ->middleware(['auth', 'verified', 'admin.access'])
    ->name('admin.clients.payment-override.approve');

Route::get('/admin/tools/{tool}', function (string $tool) {
    $viewName = "tools.$tool";

    if ($tool === 'index' || !View::exists($viewName)) {
        abort(404);
    }

    return view($viewName);
})->where('tool', '[A-Za-z0-9\-]+')->middleware(['auth', 'verified', 'admin.access'])->name('tools.show');

