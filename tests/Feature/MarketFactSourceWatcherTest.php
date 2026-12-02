<?php

namespace Tests\Feature;

use App\Models\MarketFact;
use App\Models\User;
use App\Services\MarketFactSourceWatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketFactSourceWatcherTest extends TestCase
{
    use RefreshDatabase;

    protected function fact(): MarketFact
    {
        return MarketFact::create([
            'country' => 'MY', 'key' => 'stamp_duty_percent', 'value' => '8', 'value_type' => 'percent',
            'source_name' => 'Gov', 'source_url' => 'https://example.gov/stamp', 'verified_at' => now()->toDateString(),
            'watch_keywords' => 'stamp duty',
        ]);
    }

    public function test_first_run_baselines_and_ad_changes_do_not_flag(): void
    {
        $fact = $this->fact();
        Http::fake(['example.gov/*' => Http::sequence()
            ->push('<html><p>Big sale banner A</p><p>Foreigners pay stamp duty of 8%.</p></html>')
            ->push('<html><p>Totally different banner B</p><p>Foreigners pay stamp duty of 8%.</p></html>')]);

        $first = MarketFactSourceWatcher::run();
        $this->assertSame(1, $first['baselined']);
        $second = MarketFactSourceWatcher::run();
        $this->assertSame([], $second['changed']);
        $this->assertFalse($fact->fresh()->needs_review);
        $this->assertSame('8', $fact->fresh()->value);
    }

    public function test_relevant_change_flags_fact_but_never_changes_value(): void
    {
        $fact = $this->fact();
        Http::fake(['example.gov/*' => Http::sequence()
            ->push('<p>Foreigners pay stamp duty of 8%.</p>')
            ->push('<p>Foreigners pay stamp duty of 10%.</p>')]);

        MarketFactSourceWatcher::run();
        $result = MarketFactSourceWatcher::run();

        $fresh = $fact->fresh();
        $this->assertSame(['MY stamp_duty_percent'], $result['changed']);
        $this->assertTrue($fresh->needs_review);
        $this->assertTrue($fresh->isStale());
        $this->assertSame('8', $fresh->value);
    }

    public function test_fetch_failure_keeps_fact_untouched(): void
    {
        $fact = $this->fact();
        Http::fake(['example.gov/*' => Http::response('down', 500)]);

        $result = MarketFactSourceWatcher::run();

        $this->assertSame(['MY stamp_duty_percent'], $result['failed']);
        $this->assertNull($fact->fresh()->source_hash);
        $this->assertFalse($fact->fresh()->needs_review);
    }

    public function test_admin_marks_reviewed(): void
    {
        $fact = $this->fact();
        $fact->update(['needs_review' => true, 'verified_at' => now()->subYear()->toDateString()]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.international.markets'))->assertOk()->assertSee('সোর্স পেজ বদলেছে');
        $this->actingAs($admin)->post(route('admin.international.facts.reviewed', $fact))->assertRedirect();

        $this->assertFalse($fact->fresh()->needs_review);
        $this->assertTrue($fact->fresh()->verified_at->isToday());
    }
}
