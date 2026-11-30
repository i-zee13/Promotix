<?php

namespace Tests\Feature;

use App\Models\ClickTrackerEvent;
use App\Support\TransparentClickTracker;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ClickTrackerIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('click_tracker_events', function (Blueprint $table): void {
            $table->id();
            $table->string('cxtrk_id', 32)->unique();
            $table->unsignedBigInteger('domain_id')->nullable()->index();
            $table->unsignedBigInteger('landing_visit_id')->nullable()->index();
            $table->string('click_id', 255)->nullable()->index();
            $table->string('click_id_type', 16)->nullable();
            $table->text('landing_url');
            $table->string('ip', 64)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->string('cx_account', 128)->nullable();
            $table->string('cx_campaign', 128)->nullable();
            $table->string('cx_adgroup', 128)->nullable();
            $table->string('cx_creative', 128)->nullable();
            $table->string('cx_keyword', 255)->nullable();
            $table->json('cx_registry')->nullable();
            $table->timestamp('tracked_at')->nullable();
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();
        });

        Schema::create('visits', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('domain_id');
            $table->string('ip', 64)->nullable();
            $table->string('url', 2048)->nullable();
            $table->timestamp('visited_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_same_tenant_cxtrk_joins_successfully(): void
    {
        $domainId = 10;
        $visitId = $this->insertVisit($domainId);
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_AAAAAAAAAAAAAAA1',
            'domain_id' => $domainId,
            'landing_url' => 'https://a.example/',
            'tracked_at' => now(),
        ]);

        TransparentClickTracker::joinLandingVisit($domainId, $visitId, [
            'cxtrk' => 'CXTRK_AAAAAAAAAAAAAAA1',
        ]);

        $event->refresh();
        $this->assertSame($visitId, (int) $event->landing_visit_id);
        $this->assertSame($domainId, (int) $event->domain_id);
        $this->assertNotNull($event->joined_at);
    }

    public function test_tenant_b_cannot_claim_tenant_a_event_via_cxtrk(): void
    {
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_BBBBBBBBBBBBBBBB',
            'domain_id' => 1,
            'landing_url' => 'https://a.example/',
            'tracked_at' => now(),
        ]);
        $visitB = $this->insertVisit(2);

        TransparentClickTracker::joinLandingVisit(2, $visitB, [
            'cxtrk' => 'CXTRK_BBBBBBBBBBBBBBBB',
        ]);

        $event->refresh();
        $this->assertNull($event->landing_visit_id);
        $this->assertSame(1, (int) $event->domain_id);
    }

    public function test_identical_gclid_across_tenants_does_not_cross_join(): void
    {
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_CCCCCCCCCCCCCCCC',
            'domain_id' => 1,
            'click_id' => 'shared-gclid',
            'click_id_type' => 'gclid',
            'landing_url' => 'https://a.example/',
            'tracked_at' => now(),
        ]);
        $visitB = $this->insertVisit(2);

        TransparentClickTracker::joinLandingVisit(2, $visitB, [
            'gclid' => 'shared-gclid',
        ]);

        $event->refresh();
        $this->assertNull($event->landing_visit_id);
        $this->assertSame(1, (int) $event->domain_id);
    }

    public function test_null_domain_events_remain_unjoined(): void
    {
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_DDDDDDDDDDDDDDDD',
            'domain_id' => null,
            'click_id' => 'orphan-gclid',
            'click_id_type' => 'gclid',
            'landing_url' => 'https://unknown.example/',
            'tracked_at' => now(),
        ]);
        $visitId = $this->insertVisit(5);

        TransparentClickTracker::joinLandingVisit(5, $visitId, [
            'gclid' => 'orphan-gclid',
        ]);

        $event->refresh();
        $this->assertNull($event->landing_visit_id);
        $this->assertNull($event->domain_id);
    }

    public function test_duplicate_candidates_remain_unjoined(): void
    {
        $domainId = 7;
        $visitId = $this->insertVisit($domainId);

        foreach (['CXTRK_EEEEEEEEEEEEEEE1', 'CXTRK_EEEEEEEEEEEEEEE2'] as $cxtrk) {
            ClickTrackerEvent::query()->create([
                'cxtrk_id' => $cxtrk,
                'domain_id' => $domainId,
                'click_id' => 'dup-gclid',
                'click_id_type' => 'gclid',
                'landing_url' => 'https://dup.example/',
                'tracked_at' => now(),
            ]);
        }

        TransparentClickTracker::joinLandingVisit($domainId, $visitId, [
            'gclid' => 'dup-gclid',
        ]);

        $this->assertSame(0, ClickTrackerEvent::query()
            ->where('domain_id', $domainId)
            ->whereNotNull('landing_visit_id')
            ->count());
    }

    public function test_invalid_visit_domain_combo_cannot_modify_events(): void
    {
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_FFFFFFFFFFFFFFFF',
            'domain_id' => 1,
            'landing_url' => 'https://own.example/',
            'tracked_at' => now(),
        ]);
        $foreignVisitId = $this->insertVisit(2);

        TransparentClickTracker::joinLandingVisit(1, $foreignVisitId, [
            'cxtrk' => 'CXTRK_FFFFFFFFFFFFFFFF',
        ]);

        $event->refresh();
        $this->assertNull($event->landing_visit_id);
    }

    public function test_existing_join_is_not_reassigned(): void
    {
        $domainId = 9;
        $visitId = $this->insertVisit($domainId);
        $otherVisitId = $this->insertVisit($domainId);

        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_1111111111111111',
            'domain_id' => $domainId,
            'landing_visit_id' => $visitId,
            'joined_at' => now()->subMinute(),
            'landing_url' => 'https://joined.example/',
            'tracked_at' => now()->subMinute(),
        ]);

        TransparentClickTracker::joinLandingVisit($domainId, $otherVisitId, [
            'cxtrk' => 'CXTRK_1111111111111111',
        ]);

        $event->refresh();
        $this->assertSame($visitId, (int) $event->landing_visit_id);
    }

    public function test_conflicting_click_identifiers_do_not_force_unsafe_join(): void
    {
        $domainId = 11;
        $visitId = $this->insertVisit($domainId);

        ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_2222222222222222',
            'domain_id' => $domainId,
            'click_id' => 'gclid-only',
            'click_id_type' => 'gclid',
            'landing_url' => 'https://conflict.example/',
            'tracked_at' => now(),
        ]);
        ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_3333333333333333',
            'domain_id' => $domainId,
            'click_id' => 'gbraid-only',
            'click_id_type' => 'gbraid',
            'landing_url' => 'https://conflict.example/',
            'tracked_at' => now(),
        ]);

        // Payload carries both IDs that map to different unjoined events.
        // Implementation joins on first unambiguous identifier type only (gclid).
        TransparentClickTracker::joinLandingVisit($domainId, $visitId, [
            'gclid' => 'gclid-only',
            'gbraid' => 'gbraid-only',
        ]);

        $joined = ClickTrackerEvent::query()
            ->where('domain_id', $domainId)
            ->whereNotNull('landing_visit_id')
            ->get();

        $this->assertCount(1, $joined);
        $this->assertSame('gclid-only', $joined->first()->click_id);
        $this->assertSame(
            0,
            ClickTrackerEvent::query()
                ->where('click_id', 'gbraid-only')
                ->whereNotNull('landing_visit_id')
                ->count()
        );
    }

    public function test_repeated_join_requests_are_idempotent(): void
    {
        $domainId = 12;
        $visitId = $this->insertVisit($domainId);
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_4444444444444444',
            'domain_id' => $domainId,
            'landing_url' => 'https://repeat.example/',
            'tracked_at' => now(),
        ]);

        TransparentClickTracker::joinLandingVisit($domainId, $visitId, [
            'cxtrk' => 'CXTRK_4444444444444444',
        ]);
        TransparentClickTracker::joinLandingVisit($domainId, $visitId, [
            'cxtrk' => 'CXTRK_4444444444444444',
        ]);

        $event->refresh();
        $this->assertSame($visitId, (int) $event->landing_visit_id);
        $this->assertSame(
            1,
            ClickTrackerEvent::query()
                ->where('cxtrk_id', 'CXTRK_4444444444444444')
                ->whereNotNull('landing_visit_id')
                ->count()
        );
    }

    public function test_concurrent_style_second_visit_cannot_steal_join(): void
    {
        $domainId = 13;
        $visitA = $this->insertVisit($domainId);
        $visitB = $this->insertVisit($domainId);
        $event = ClickTrackerEvent::query()->create([
            'cxtrk_id' => 'CXTRK_5555555555555555',
            'domain_id' => $domainId,
            'landing_url' => 'https://race.example/',
            'tracked_at' => now(),
        ]);

        TransparentClickTracker::joinLandingVisit($domainId, $visitA, [
            'cxtrk' => 'CXTRK_5555555555555555',
        ]);
        TransparentClickTracker::joinLandingVisit($domainId, $visitB, [
            'cxtrk' => 'CXTRK_5555555555555555',
        ]);

        $event->refresh();
        $this->assertSame($visitA, (int) $event->landing_visit_id);
    }

    private function insertVisit(int $domainId): int
    {
        return (int) DB::table('visits')->insertGetId([
            'domain_id' => $domainId,
            'ip' => '203.0.113.10',
            'url' => 'https://example.test/',
            'visited_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
