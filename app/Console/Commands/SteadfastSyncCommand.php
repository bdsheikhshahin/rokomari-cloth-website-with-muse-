<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\SteadfastService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Sync delivery status from Steadfast for booked orders that are not yet
 * in a final state. Limit 80 per run (scheduled hourly).
 */
class SteadfastSyncCommand extends Command
{
    protected $signature = 'steadfast:sync';

    protected $description = 'Sync delivery status from Steadfast for booked, non-final orders (limit 80)';

    /** Steadfast statuses after which no further sync is useful. */
    protected array $finalStatuses = ['delivered', 'cancelled', 'returned', 'return_delivered'];

    public function handle(SteadfastService $steadfast): int
    {
        $orders = DB::table('orders')
            ->whereNotNull('steadfast_tracking_code')
            ->where('steadfast_tracking_code', '<>', '')
            ->where(function ($q) {
                $q->whereNull('steadfast_status')
                    ->orWhereNotIn('steadfast_status', $this->finalStatuses);
            })
            ->whereNotIn('status', ['cancelled', 'archived', 'merged'])
            ->orderBy('steadfast_booked_at')
            ->limit(80)
            ->get();

        if ($orders->isEmpty()) {
            $this->info('No booked orders to sync.');

            return self::SUCCESS;
        }

        $synced = 0;
        $failed = 0;
        $skippedSandbox = 0;

        foreach ($orders as $row) {
            if (($row->steadfast_status ?? null) === 'sandbox') {
                $skippedSandbox++;
                continue;
            }

            // Hydrate an Order model when it exists; fall back to a plain
            // object carrying the same fields the service reads.
            $order = $this->toOrder($row);
            $result = $steadfast->syncOrder($order);

            if ($result['ok'] ?? false) {
                $synced++;
            } else {
                $failed++;
                $this->warn("Order #{$row->id}: ".($result['error'] ?? 'sync failed'));
            }
        }

        $this->info("Steadfast sync done: {$synced} synced, {$failed} failed, {$skippedSandbox} sandbox skipped, {$orders->count()} checked.");

        return self::SUCCESS;
    }

    protected function toOrder(object $row): Order
    {
        if (class_exists(Order::class)) {
            $order = new Order;
            $order->forceFill((array) $row);
            $order->exists = true;

            return $order;
        }

        // Order model does not exist yet (parallel build): the service only
        // reads properties and updates via the query builder, so a plain
        // object with the same shape would do — but the type-hint requires
        // an Order instance, so this path is unreachable in practice until
        // Agent A lands the model. Kept explicit rather than silent.
        throw new \RuntimeException('App\\Models\\Order does not exist yet.');
    }
}
