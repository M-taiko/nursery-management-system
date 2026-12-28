<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChildService
{
    public function __construct(private CompressedImage $images) {}

    public function getFilteredChildren(array $filters = [])
    {
        $query = Child::with(['stage', 'classroom', 'parent']);

        if (!empty($filters['search'])) {
            $query->where('name', 'like', '%' . $filters['search'] . '%');
        }

        if (!empty($filters['stage_id'])) {
            $query->where('stage_id', $filters['stage_id']);
        }

        if (!empty($filters['classroom_id'])) {
            $query->where('classroom_id', $filters['classroom_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->latest()->paginate(15);
    }

    public function getChildWithRelations($id)
    {
        return Child::with([
            'stage',
            'classroom',
            'parent',
            'evaluations.subject',
            'evaluations.teacher',
            'photos',
            'behaviorRecords.teacher',
            'feeInvoices.feePlan',
            'feeInvoices.payments'
        ])->findOrFail($id);
    }

    public function createChild(array $data): Child
    {
        if (isset($data['photo'])) {
            $data['photo'] = $this->images->store($data['photo'], 'children', 1024);
        }

        $pickups = $data['pickups'] ?? [];
        unset($data['pickups']);

        return DB::transaction(function () use ($data, $pickups) {
            $child = Child::create($data);
            $child->authorizedPickups()->createMany($pickups);

            return $child;
        });
    }

    public function updateChild(Child $child, array $data): Child
    {
        if (isset($data['photo'])) {
            if ($child->photo) {
                Storage::disk('public')->delete($child->photo);
            }
            $data['photo'] = $this->images->store($data['photo'], 'children', 1024);
        }

        $child->update($data);
        return $child;
    }

    public function deleteChild(Child $child): bool
    {
        if ($child->photo) {
            Storage::disk('public')->delete($child->photo);
        }

        return $child->delete();
    }
}
