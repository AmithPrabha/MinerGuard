<?php

namespace Tests\Feature;

use App\Models\PoolChangeAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinerTest extends TestCase
{
    use RefreshDatabase;

    private const ORIGINAL = 'stratum+tcp://pool.example.com:3333';

    private const UPDATED = 'stratum+ssl://[2001:db8::1]:443';

    private function fields(): array
    {
        return ['name' => 'Rack A', 'ip_address' => '2001:db8::4', 'pool_url' => self::ORIGINAL, 'worker_name' => 'Worker 1 / west'];
    }

    public function test_foreign_miner_is_hidden_and_mutation_has_no_side_effects(): void
    {
        $owner = User::factory()->create();
        $miner = $owner->miners()->create($this->fields());
        $before = $miner->fresh()->getRawOriginal();
        $this->actingAs(User::factory()->create());
        $this->get('/miners')->assertOk()->assertDontSee($miner->name);
        $this->get("/miners/$miner->id")->assertNotFound();
        $this->patchJson("/miners/$miner->id/pool", ['pool_url' => self::UPDATED])->assertNotFound();
        $this->patchJson("/miners/$miner->id/pool", [])->assertNotFound();
        $this->assertSame($before, $miner->fresh()->getRawOriginal());
        $this->assertDatabaseCount('pool_change_audits', 0);
    }

    public function test_creation_and_atomic_changes_ignore_extra_fields(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($user)->post('/miners', $this->fields() + ['user_id' => $other->id])->assertRedirect();
        $miner = $user->miners()->sole();
        $this->get("/miners/$miner->id")->assertOk()->assertSee($miner->name);
        $before = $miner->getRawOriginal();
        $this->withServerVariables(['REMOTE_ADDR' => '2001:db8::7'])->withHeader('X-Forwarded-For', '192.0.2.1')
            ->patch("/miners/$miner->id/pool", ['pool_url' => self::UPDATED, 'user_id' => $other->id, 'worker_name' => 'changed', 'ip_address' => '127.0.0.1', 'name' => 'changed'])->assertRedirect();
        $fresh = $miner->fresh();
        foreach (['worker_name', 'user_id', 'ip_address', 'name'] as $field) {
            $this->assertSame($before[$field], $fresh->$field);
        }
        $this->assertSame(self::UPDATED, $fresh->pool_url);
        $audit = PoolChangeAudit::sole();
        $this->assertNotNull($audit->created_at);
        $this->assertDatabaseHas('pool_change_audits', ['user_id' => $user->id, 'miner_id' => $miner->id, 'old_pool_url' => self::ORIGINAL, 'new_pool_url' => self::UPDATED, 'ip_address' => '2001:db8::7']);
        $this->patch("/miners/$miner->id/pool", ['pool_url' => self::UPDATED])->assertRedirect();
        $this->assertDatabaseCount('pool_change_audits', 1);
        $this->get('/audit-logs')->assertOk()->assertSee(self::UPDATED);
        $this->actingAs($other)->get('/audit-logs')->assertOk()->assertDontSee(self::UPDATED);
    }

    public function test_bad_input_is_rejected_before_persistence(): void
    {
        $this->actingAs(User::factory()->create())->postJson('/miners', array_merge($this->fields(), [
            'ip_address' => '999.1.1.1', 'worker_name' => "rig\n", 'pool_url' => ' '.self::ORIGINAL,
        ]))->assertUnprocessable()->assertJsonValidationErrors(['ip_address', 'worker_name', 'pool_url']);
        $this->assertDatabaseCount('miners', 0);
    }

    public function test_failed_audit_insert_rolls_back_pool(): void
    {
        $user = User::factory()->create();
        $miner = $user->miners()->create($this->fields());
        PoolChangeAudit::creating(fn () => throw new \RuntimeException('Simulated audit failure'));
        $this->actingAs($user)->patchJson("/miners/$miner->id/pool", ['pool_url' => self::UPDATED])->assertServerError();
        $this->assertSame(self::ORIGINAL, $miner->fresh()->pool_url);
        $this->assertDatabaseCount('pool_change_audits', 0);
    }

    public function test_throttle_spans_miners_but_isolated_by_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        for ($i = 0; $i < 5; $i++) {
            $miner = $user->miners()->create($this->fields());
            $this->patch("/miners/$miner->id/pool", ['pool_url' => self::UPDATED])->assertRedirect();
        }
        $this->patchJson("/miners/$miner->id/pool", ['pool_url' => self::ORIGINAL])->assertTooManyRequests()->assertHeader('Retry-After');
        $other = User::factory()->create();
        $miner = $other->miners()->create($this->fields());
        $this->actingAs($other)->patch("/miners/$miner->id/pool", ['pool_url' => self::UPDATED])->assertRedirect();
        $this->assertDatabaseCount('pool_change_audits', 6);
    }

    public function test_guest_requests_cannot_read_or_mutate_customer_data(): void
    {
        foreach (['/dashboard', '/miners', '/miners/create', '/miners/1', '/profile', '/audit-logs', '/profile/avatar'] as $path) {
            $this->getJson($path)->assertUnauthorized();
        }
        $this->postJson('/miners')->assertUnauthorized();
        $this->patchJson('/miners/1/pool')->assertUnauthorized();
        $this->postJson('/profile/avatar')->assertUnauthorized();
    }
}
