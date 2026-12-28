<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

/** One classroom per stage in a branch, named after the stage and a letter. */
final class ClassroomSeeder extends BulkTableSeeder
{
    private const LETTERS = ['A', 'B', 'C', 'D'];

    private const CAPACITY = [18, 20, 22, 24];

    public function seed(SeededBranch $branch): void
    {
        $id = $this->nextId('classrooms');
        $rows = [];
        $openedAt = Carbon::instance($branch->branch->created_at);
        $position = 0;

        foreach ($this->nursery->stages as $slug => $stage) {
            $branch->classrooms[$slug] = $id;

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'name' => $branch->branch->name.' — '.$stage['name'].' '.self::LETTERS[$position],
                'stage_id' => $stage['id'],
                'capacity' => self::CAPACITY[$position],
                'is_active' => true,
            ], $openedAt);

            $position++;
        }

        $this->insert('classrooms', $rows);
    }
}
