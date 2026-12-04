<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Organisation;
use App\Models\Quote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_changes_are_automatically_logged_and_regular_users_cannot_view_audit_logs(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'prefix' => 'ORG-A']);

        $regularUserA = User::create([
            'name'                  => 'Medewerker A',
            'email'                 => 'medewerker@audit.test',
            'password'              => bcrypt('password'),
            'organisation_id'       => $orgA->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => false,
        ]);

        $customerA = Customer::create(['organisation_id' => $orgA->id, 'company_name' => 'Klant A']);

        $this->actingAs($regularUserA, backpack_guard_name());

        $quote = Quote::create([
            'organisation_id' => $orgA->id,
            'customer_id'     => $customerA->id,
            'quote_number'    => 'ORG-A-2026-001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        $quote->update(['status' => 'sent']);

        $this->assertDatabaseHas('audit_logs', [
            'organisation_id' => $orgA->id,
            'user_id'         => $regularUserA->id,
            'event'           => 'updated',
            'auditable_type'  => Quote::class,
            'auditable_id'    => $quote->id,
            'subject_label'   => 'ORG-A-2026-001',
        ]);

        $this->get(backpack_url('audit-log'))->assertForbidden();
    }

    public function test_organisation_admin_can_view_own_audit_logs(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'prefix' => 'ORG-A']);

        $adminA = User::create([
            'name'                  => 'Admin A',
            'email'                 => 'admina@audit.test',
            'password'              => bcrypt('password'),
            'organisation_id'       => $orgA->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => true,
        ]);

        $customerA = Customer::create(['organisation_id' => $orgA->id, 'company_name' => 'Klant A']);

        $quote = Quote::create([
            'organisation_id' => $orgA->id,
            'customer_id'     => $customerA->id,
            'quote_number'    => 'ORG-A-2026-001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);
        $quote->update(['status' => 'sent']);

        $this->actingAs($adminA, backpack_guard_name());
        $this->get(backpack_url('audit-log'))->assertOk();
        $this->post(backpack_url('audit-log/search'))->assertOk()->assertSee('ORG-A-2026-001');

        $logEntry = AuditLog::withoutGlobalScopes()
            ->where('subject_label', 'ORG-A-2026-001')
            ->where('event', 'updated')
            ->firstOrFail();

        $this->get(backpack_url("audit-log/{$logEntry->id}/show"))->assertOk()->assertSee('sent');
    }

    public function test_organisation_admin_cannot_view_another_organisations_audit_logs(): void
    {
        $orgA = Organisation::create(['name' => 'Bedrijf A', 'prefix' => 'ORG-A']);
        $orgB = Organisation::create(['name' => 'Bedrijf B', 'prefix' => 'ORG-B']);

        $adminB = User::create([
            'name'                  => 'Admin B',
            'email'                 => 'adminb@audit.test',
            'password'              => bcrypt('password'),
            'organisation_id'       => $orgB->id,
            'is_platform_admin'     => false,
            'is_organisation_admin' => true,
        ]);

        $customerA = Customer::create(['organisation_id' => $orgA->id, 'company_name' => 'Klant A']);

        $quote = Quote::create([
            'organisation_id' => $orgA->id,
            'customer_id'     => $customerA->id,
            'quote_number'    => 'ORG-A-2026-001',
            'quote_date'      => now()->toDateString(),
            'status'          => 'draft',
        ]);

        $logEntry = AuditLog::withoutGlobalScopes()
            ->where('subject_label', 'ORG-A-2026-001')
            ->firstOrFail();

        $this->actingAs($adminB, backpack_guard_name());
        $this->get(backpack_url("audit-log/{$logEntry->id}/show"))->assertNotFound();
    }
}
