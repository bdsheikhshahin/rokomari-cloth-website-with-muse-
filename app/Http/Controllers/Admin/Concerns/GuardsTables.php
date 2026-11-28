<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Shared helpers for admin controllers.
 *
 * Agent A (models/migrations) and Agent B (services) have not landed yet,
 * so controllers talk to the documented tables through the query builder
 * and guard every access with Schema::hasTable(). When a table is missing
 * the page shows an empty state + a "not ready yet" notice instead of
 * crashing. Once the tables exist the same code works unchanged.
 */
trait GuardsTables
{
    protected function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return \Illuminate\Support\Collection<int, \stdClass> */
    protected function tableRows(string $table)
    {
        if (! $this->tableExists($table)) {
            return collect();
        }

        return DB::table($table);
    }

    protected function setting(string $key, mixed $default = null): mixed
    {
        if (! $this->tableExists('settings')) {
            return $default;
        }

        $row = DB::table('settings')->where('key', $key)->first();

        return $row ? $row->value : $default;
    }

    protected function saveSetting(string $key, mixed $value): bool
    {
        if (! $this->tableExists('settings')) {
            return false;
        }

        DB::table('settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $value === null ? null : (string) $value]
        );

        return true;
    }

    protected function logActivity(int $orderId, string $type, ?string $message): void
    {
        if (! $this->tableExists('order_activities')) {
            return;
        }

        DB::table('order_activities')->insert([
            'order_id' => $orderId,
            'activity_type' => $type,
            'message' => $message,
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Flash a warning when a table the page needs does not exist yet. */
    protected function missingTablesNotice(array $tables): ?string
    {
        $missing = array_values(array_filter($tables, fn ($t) => ! $this->tableExists($t)));

        return $missing === []
            ? null
            : 'এখনো তৈরি হয়নি: '.implode(', ', $missing).' — ডাটাবেজ (Agent A) শেষ হলে এখানে তথ্য দেখা যাবে।';
    }
}
