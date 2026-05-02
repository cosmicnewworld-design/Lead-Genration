<?php

namespace Tests\Feature\Commands;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class QueueHealthCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_health_check_sends_alert_when_failed_jobs_exceed_threshold(): void
    {
        Notification::fake();

        $admin = User::factory()->create(['role' => 'admin']);

        DB::table('failed_jobs')->insert([
            'uuid' => 'test-job-uuid',
            'connection' => 'database',
            'queue' => 'default',
            'payload' => json_encode(['job' => 'TestJob']),
            'exception' => 'Test exception',
            'failed_at' => now(),
        ]);

        $this->artisan('queue:health-check', ['--threshold' => 0])
            ->assertExitCode(1);

        Notification::assertSentTo(
            [$admin],
            function ($notification) {
                return method_exists($notification, 'toMail');
            }
        );
    }
}
