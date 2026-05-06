<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\BillingWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OperationalReadinessSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_check_creates_actionable_alerts_for_critical_failures(): void
    {
        config()->set('operations.alerts.queue_lag_minutes', 1);
        config()->set('operations.alerts.billing_at_risk_threshold', 1);

        DB::table('jobs')->insert([
            'queue' => 'default',
            'payload' => json_encode(['job' => 'ExampleJob']),
            'attempts' => 0,
            'reserved_at' => null,
            'available_at' => now()->subMinutes(10)->timestamp,
            'created_at' => now()->subMinutes(10)->timestamp,
        ]);

        BillingWebhookEvent::query()->create([
            'provider' => 'stripe',
            'event_id' => 'evt_ops_failure_1',
            'event_type' => 'invoice.payment_failed',
            'payload' => ['id' => 'evt_ops_failure_1'],
            'failed_at' => now(),
        ]);

        DB::table('failed_jobs')->insert([
            'uuid' => (string) fake()->uuid(),
            'connection' => 'database',
            'queue' => 'mail',
            'payload' => json_encode(['displayName' => 'Illuminate\\Mail\\SendQueuedMailable']),
            'exception' => 'Mail transport unavailable',
            'failed_at' => now(),
        ]);

        BillingCustomer::query()->create([
            'email' => 'risk@example.com',
            'name' => 'Risk Client',
            'stripe_customer_id' => 'cus_ops_risk',
            'account_status' => 'at_risk',
            'dunning_status' => 'at_risk',
            'grace_period_ends_at' => now()->subDay(),
        ]);

        $this->artisan('ops:health-check')
            ->expectsOutputToContain('Operational health check complete')
            ->assertSuccessful();

        $this->assertDatabaseHas('operational_alerts', [
            'alert_type' => 'queue_lag',
            'severity' => 'critical',
            'resolved_at' => null,
        ]);
        $this->assertDatabaseHas('operational_alerts', [
            'alert_type' => 'webhook_failures',
            'severity' => 'critical',
            'resolved_at' => null,
        ]);
        $this->assertDatabaseHas('operational_alerts', [
            'alert_type' => 'mail_failures',
            'severity' => 'warning',
            'resolved_at' => null,
        ]);
        $this->assertDatabaseHas('operational_alerts', [
            'alert_type' => 'billing_anomaly',
            'severity' => 'warning',
            'resolved_at' => null,
        ]);
    }

    public function test_backup_and_restore_verification_workflow_passes(): void
    {
        Storage::fake('local');

        BillingCustomer::query()->create([
            'email' => 'backup@example.com',
            'name' => 'Backup Client',
            'stripe_customer_id' => 'cus_ops_backup',
            'account_status' => 'active',
        ]);

        $this->artisan('ops:backup-snapshot')
            ->expectsOutputToContain('Backup snapshot created:')
            ->assertSuccessful();

        $backupPath = collect(Storage::disk('local')->files('backups'))
            ->first(fn ($file) => str_contains($file, 'ops-snapshot-'));

        $this->assertNotNull($backupPath);

        $this->artisan('ops:verify-backup-restore', ['--path' => $backupPath])
            ->expectsOutputToContain('Backup verification passed')
            ->assertSuccessful();
    }
}
