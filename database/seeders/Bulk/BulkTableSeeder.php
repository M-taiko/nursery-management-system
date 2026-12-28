<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Writes rows straight to a table in chunks: hundreds of thousands of rows
 * would take minutes through Eloquent events, and the bulk data carries its
 * tenant and branch stamps itself.
 */
abstract class BulkTableSeeder
{
    private const CHUNK = 100;

    public function __construct(protected readonly NurserySeed $nursery) {}

    /** @param array<int, array<string, mixed>> $rows */
    protected function insert(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::CHUNK) as $chunk) {
            // A multi-row insert needs every row to name the same columns: the ones a row left out are NULL.
            $columns = array_fill_keys(array_keys(array_merge(...$chunk)), null);

            DB::table($table)->insert(array_map(fn (array $row) => array_merge($columns, $row), $chunk));
        }
    }

    /** Ids are handed out here so a row can be pointed at before it is written. */
    protected function nextId(string $table): int
    {
        return (int) DB::table($table)->max('id') + 1;
    }

    /** Continues a table's prefixed running number (INV-000123) after its last row. */
    protected function sequence(string $table, string $column, string $prefix): Closure
    {
        $latest = (string) DB::table($table)->max($column);
        $next = intval(substr($latest, strlen($prefix))) + 1;

        return function () use (&$next, $prefix): string {
            return $prefix.str_pad((string) $next++, 6, '0', STR_PAD_LEFT);
        };
    }

    protected function tenantId(): int
    {
        return $this->nursery->tenant->id;
    }

    /** Rows were entered during the nursery's working hours, not all at one second. */
    protected function entered(array $row, Carbon $moment): array
    {
        $row['created_at'] = $moment->copy()->setTime(Lottery::int(8, 17), Lottery::int(0, 59), Lottery::int(0, 59));
        $row['updated_at'] = $row['created_at'];

        return $row;
    }
}
