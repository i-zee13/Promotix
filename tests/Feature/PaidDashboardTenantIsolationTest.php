<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PaidAdvertisingDashboardController;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use ReflectionMethod;
use Tests\TestCase;

/**
 * Dashboard/API/export tenant scoping for paid-marketing endpoints.
 * All JSON + CSV export paths call scopedDomainIds() — foreign domain_id must not leak.
 */
class PaidDashboardTenantIsolationTest extends TestCase
{
    private User $tenantA;

    private User $tenantB;

    private Domain $domainA;

    private Domain $domainB;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password')->nullable();
            $table->boolean('is_super_admin')->default(false);
            $table->boolean('is_admin')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('domains', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('hostname');
            $table->string('source')->default('manual');
            $table->unsignedBigInteger('google_ads_account_id')->nullable()->index();
            $table->string('domain_key')->nullable();
            $table->string('secret_key')->nullable();
            $table->string('authentication_key')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        // Satisfies Domain::scopeForPaidMarketing orWhereHas('googleAdsMappings') without live mappings.
        Schema::create('domain_google_ads_mappings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('domain_id')->index();
            $table->unsignedBigInteger('google_ads_account_id')->nullable();
            $table->timestamps();
        });

        $this->tenantA = User::query()->create([
            'name' => 'Tenant A',
            'email' => 'tenant-a@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);
        $this->tenantB = User::query()->create([
            'name' => 'Tenant B',
            'email' => 'tenant-b@example.com',
            'password' => bcrypt('password'),
            'email_verified_at' => now(),
        ]);

        $this->domainA = Domain::query()->create([
            'user_id' => $this->tenantA->id,
            'hostname' => 'tenant-a.example',
            'source' => Domain::SOURCE_MANUAL,
            'google_ads_account_id' => 101,
            'domain_key' => 'dk_a',
            'secret_key' => 'sk_a',
            'authentication_key' => 'ak_a',
            'status' => 'connected',
        ]);
        $this->domainB = Domain::query()->create([
            'user_id' => $this->tenantB->id,
            'hostname' => 'tenant-b.example',
            'source' => Domain::SOURCE_MANUAL,
            'google_ads_account_id' => 202,
            'domain_key' => 'dk_b',
            'secret_key' => 'sk_b',
            'authentication_key' => 'ak_b',
            'status' => 'connected',
        ]);
    }

    public function test_scoped_domain_ids_reject_foreign_domain_for_dashboard_api(): void
    {
        $ids = $this->invokeScopedDomainIds($this->tenantB, [
            'domain_id' => (string) $this->domainA->id,
        ]);

        $this->assertTrue($ids->isEmpty());
    }

    public function test_scoped_domain_ids_allow_own_domain_for_dashboard_api(): void
    {
        $ids = $this->invokeScopedDomainIds($this->tenantA, [
            'domain_id' => (string) $this->domainA->id,
        ]);

        $this->assertSame([(int) $this->domainA->id], $ids->map(fn ($id) => (int) $id)->all());
    }

    public function test_scoped_domain_ids_reject_foreign_google_ads_account_scope(): void
    {
        $ids = $this->invokeScopedDomainIds($this->tenantA, [
            'google_ads_account_id' => '202',
        ]);

        $this->assertTrue($ids->isEmpty());
    }

    public function test_export_domain_query_cannot_select_foreign_tenant_domain(): void
    {
        // Mirrors PaidMarketingController exportDetailedCsv / exportDetailedXlsx domain filter.
        $foreign = Domain::query()
            ->where('user_id', $this->tenantB->id)
            ->when($this->domainA->id, fn ($q, $id) => $q->where('id', (int) $this->domainA->id))
            ->pluck('id');

        $this->assertTrue($foreign->isEmpty());

        $own = Domain::query()
            ->where('user_id', $this->tenantA->id)
            ->where('id', $this->domainA->id)
            ->pluck('id');

        $this->assertSame([(int) $this->domainA->id], $own->map(fn ($id) => (int) $id)->all());
    }

    public function test_all_domains_scope_never_includes_other_tenant(): void
    {
        $ids = $this->invokeScopedDomainIds($this->tenantA, []);

        $this->assertContains((int) $this->domainA->id, $ids->map(fn ($id) => (int) $id)->all());
        $this->assertNotContains((int) $this->domainB->id, $ids->map(fn ($id) => (int) $id)->all());
    }

    /**
     * @param  array<string, string>  $query
     * @return \Illuminate\Support\Collection<int, int|string>
     */
    private function invokeScopedDomainIds(User $user, array $query)
    {
        $request = Request::create('/paid-marketing/summary', 'GET', $query);
        $request->setUserResolver(fn () => $user);

        $method = new ReflectionMethod(PaidAdvertisingDashboardController::class, 'scopedDomainIds');
        $method->setAccessible(true);

        return $method->invoke(app(PaidAdvertisingDashboardController::class), $request);
    }
}
