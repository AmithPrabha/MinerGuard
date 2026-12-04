<?php

namespace Tests\Feature;

use App\Models\PoolChangeAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class PoolConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_independent_mysql_writers_preserve_the_audit_chain(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            $this->markTestSkipped('Requires MySQL row locking.');
        }
        $owner = User::factory()->create();
        $first = 'stratum+tcp://first.example:1';
        $miner = $owner->miners()->create(['name' => 'A', 'ip_address' => '192.0.2.1', 'worker_name' => 'A', 'pool_url' => $first]);
        $writer = <<<'PHP'
            require 'vendor/autoload.php';
            $app = require 'bootstrap/app.php';
            $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            if (Illuminate\Support\Facades\DB::connection()->getDatabaseName() !== 'minerguard_test') { exit(2); }
            $user = App\Models\User::findOrFail($argv[1]);
            echo "ready\n";
            $app->make(App\Services\PoolUpdateService::class)->update($user,(int)$argv[2],$argv[3],'127.0.0.1');
            PHP;
        $pools = ['stratum+ssl://second.example:2', 'stratum+ssl://third.example:3'];
        $processes = [];
        DB::beginTransaction();
        try {
            $owner->miners()->lockForUpdate()->findOrFail($miner->id);
            foreach ($pools as $pool) {
                $process = new Process([PHP_BINARY, '-r', $writer, (string) $owner->id, (string) $miner->id, $pool], base_path());
                $process->setTimeout(15);
                $process->start();
                $processes[] = $process;
                $this->assertTrue($process->waitUntil(fn ($type, $output) => str_contains($output, "ready\n")), $process->getErrorOutput());
            }
        } finally {
            DB::rollBack();
        }
        foreach ($processes as $process) {
            $this->assertSame(0, $process->wait(), $process->getErrorOutput());
        }
        $chain = PoolChangeAudit::orderBy('id')->get();
        $this->assertCount(2, $chain);
        $this->assertSame($first, $chain[0]->old_pool_url);
        $this->assertSame($chain[0]->new_pool_url, $chain[1]->old_pool_url);
        $this->assertEqualsCanonicalizing($pools, $chain->pluck('new_pool_url')->all());
        $this->assertSame($chain[1]->new_pool_url, $miner->fresh()->pool_url);
    }
}
