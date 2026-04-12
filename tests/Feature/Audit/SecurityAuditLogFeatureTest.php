<?php

namespace Tests\Feature\Audit;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Models\Lead;
use App\Models\SecurityAuditLog;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SecurityAuditLogFeatureTest extends TestCase
{
    public function test_manager_can_view_tenant_scoped_audit_log_page(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
        ]);

        SecurityAuditLog::create([
            'tenant_id' => (string) $tenant->id,
            'user_id' => $manager->id,
            'action' => 'lead.deleted',
            'subject_type' => Lead::class,
            'subject_id' => '1',
            'properties' => ['email' => 'x@example.com'],
            'ip_address' => '127.0.0.1',
        ]);

        $response = $this->actingAs($manager)->get(route('audit-log.index'));
        $response->assertOk();
        $response->assertSee('lead.deleted');
    }

    public function test_sales_rep_cannot_view_audit_log_page(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'sales_rep',
        ]);

        $this->actingAs($user)->get(route('audit-log.index'))->assertForbidden();
    }

    public function test_api_security_audit_returns_entries_for_manager(): void
    {
        $tenant = Tenant::factory()->create();
        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
        ]);

        SecurityAuditLog::create([
            'tenant_id' => (string) $tenant->id,
            'user_id' => $manager->id,
            'action' => 'lead.deleted',
        ]);

        Sanctum::actingAs($manager);
        $this->getJson('/api/v1/security-audit-logs?per_page=5')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonFragment(['action' => 'lead.deleted']);
    }

    public function test_api_security_audit_forbidden_for_sales_rep(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'sales_rep',
        ]);

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/security-audit-logs')->assertForbidden();
    }

    public function test_platform_admin_can_open_security_audit_log(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        SecurityAuditLog::create([
            'tenant_id' => 'any-tenant',
            'user_id' => $admin->id,
            'action' => 'automation_rule.created',
        ]);

        $this->actingAs($admin)->get(route('admin.security-audit-logs'))->assertOk();
    }

    public function test_manager_can_download_tenant_audit_csv(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
        ]);

        SecurityAuditLog::create([
            'tenant_id' => (string) $tenant->id,
            'user_id' => $manager->id,
            'action' => 'lead.deleted',
        ]);

        $response = $this->actingAs($manager)->get(route('audit-log.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('lead.deleted', $response->streamedContent());
    }

    public function test_platform_admin_can_download_audit_csv(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        SecurityAuditLog::create([
            'tenant_id' => 'csv-tenant',
            'user_id' => $admin->id,
            'action' => 'automation_rule.deleted',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.security-audit-logs.export'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('automation_rule.deleted', $response->streamedContent());
    }

    public function test_api_can_download_audit_csv(): void
    {
        $tenant = Tenant::factory()->create();
        $manager = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
        ]);

        SecurityAuditLog::create([
            'tenant_id' => (string) $tenant->id,
            'user_id' => $manager->id,
            'action' => 'lead_import_run.retried',
        ]);

        Sanctum::actingAs($manager);
        $response = $this->get('/api/v1/security-audit-logs/export');
        $response->assertOk();
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('lead_import_run.retried', $response->streamedContent());
    }
}
