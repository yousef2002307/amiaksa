<?php

namespace Tests\Feature;

use App\Enums\MilestoneStatus;
use App\Models\Contract;
use App\Models\LedgerEntry;
use App\Models\Milestone;
use App\Models\User;
use App\Repositories\LedgerRepository;
use App\Services\LedgerService;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ConcurrencyTest extends TestCase
{
    use DatabaseTruncation;

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();
        parent::tearDown();
    }

    public function test_concurrent_approve_and_dispute_on_mysql_leaves_exactly_one_valid_outcome(): void
    {
        $client = User::factory()->client()->create();
        $freelancer = User::factory()->freelancer()->create();

        $contract = Contract::factory()->create([
            'client_id' => $client->id,
            'freelancer_id' => $freelancer->id,
            'total_halalas' => 100000,
        ]);

        $milestone = Milestone::factory()->create([
            'contract_id' => $contract->id,
            'amount_halalas' => 100000,
            'status' => MilestoneStatus::Submitted,
        ]);

        app(LedgerService::class)->fundMilestoneEscrow($client->id, $milestone->id, 100000, 'pay_concurrency_race');

        $basePath = base_path();
        $dbName = (string) config('database.connections.mysql.database');

        $approveCmd = sprintf(
            '%s -r %s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($this->workerScript($basePath, $dbName, 'approve', $milestone->id, $client->id)),
        );
        $disputeCmd = sprintf(
            '%s -r %s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($this->workerScript($basePath, $dbName, 'dispute', $milestone->id, $client->id)),
        );

        $pipes1 = [];
        $pipes2 = [];
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $p1 = proc_open($approveCmd, $descriptors, $pipes1, $basePath);
        $p2 = proc_open($disputeCmd, $descriptors, $pipes2, $basePath);

        $this->assertIsResource($p1);
        $this->assertIsResource($p2);

        fclose($pipes1[0]);
        fclose($pipes2[0]);

        $out1 = stream_get_contents($pipes1[1]);
        $err1 = stream_get_contents($pipes1[2]);
        fclose($pipes1[1]);
        fclose($pipes1[2]);

        $out2 = stream_get_contents($pipes2[1]);
        $err2 = stream_get_contents($pipes2[2]);
        fclose($pipes2[1]);
        fclose($pipes2[2]);

        $exit1 = proc_close($p1);
        $exit2 = proc_close($p2);

        $res1 = json_decode(trim((string) $out1), true);
        $res2 = json_decode(trim((string) $out2), true);

        $this->assertIsArray($res1, "Worker 1 failed (exit {$exit1}): out=[{$out1}] err=[{$err1}]");
        $this->assertIsArray($res2, "Worker 2 failed (exit {$exit2}): out=[{$out2}] err=[{$err2}]");

        $statuses = [$res1['outcome'], $res2['outcome']];
        sort($statuses);

        // Exactly one worker wins the InnoDB row lock; the second sees the updated state and throws 409 conflict.
        $this->assertSame(['conflict', 'ok'], $statuses);

        $finalStatus = $milestone->fresh()->status;
        $this->assertContains($finalStatus, [MilestoneStatus::Released, MilestoneStatus::Disputed]);

        if ($finalStatus === MilestoneStatus::Released) {
            $this->assertDatabaseCount('disputes', 0);
            $this->assertSame(7, LedgerEntry::query()->count());
        } else {
            $this->assertDatabaseCount('disputes', 1);
            $this->assertSame(4, LedgerEntry::query()->count());
        }

        $this->assertSame(0, app(LedgerRepository::class)->getGlobalNetSumHalalas());
        $this->assertSame(0, DB::table('ledger_entries')
            ->select('ledger_transaction_id')
            ->groupBy('ledger_transaction_id')
            ->havingRaw('SUM(amount_halalas) != 0')
            ->count());
    }

    private function workerScript(string $basePath, string $dbName, string $action, int $milestoneId, int $userId): string
    {
        $escapedBase = str_replace('\\', '/', $basePath);

        $lines = [
            "require '{$escapedBase}/vendor/autoload.php';",
            "\$app = require '{$escapedBase}/bootstrap/app.php';",
            '$kernel = $app->make(Illuminate\\Contracts\\Console\\Kernel::class);',
            '$kernel->bootstrap();',
            "config(['database.connections.mysql.database' => '{$dbName}']);",
            "Illuminate\\Support\\Facades\\DB::purge('mysql');",
            "\$m = App\\Models\\Milestone::findOrFail({$milestoneId});",
            "\$u = App\\Models\\User::findOrFail({$userId});",
            '$s = app(App\\Services\\MilestoneService::class);',
            "try { if ('{$action}' === 'approve') { \$s->approveAndRelease(\$m, \$u); } else { \$s->openDispute(\$m, \$u, 'Race'); } echo json_encode(['outcome' => 'ok']); } catch (App\\Exceptions\\InvalidStateTransitionException \$e) { echo json_encode(['outcome' => 'conflict', 'msg' => \$e->getMessage()]); }",
        ];

        return implode(' ', $lines);
    }
}
