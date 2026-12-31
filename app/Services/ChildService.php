<?php

namespace App\Services;

use App\Models\Child;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ChildService
{
    public function __construct(private CompressedImage $images, private ParentAccountService $guardians) {}

    public function getFilteredChildren(array $filters = [])
    {
        $query = Child::with(['stage', 'classroom', 'parent']);

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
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

        return $query->latest()->latest('id')->paginate(15)->withQueryString();
    }

    public function getChildWithRelations($id)
    {
        // An archived child's file stays readable: old invoices still link to it.
        return Child::withTrashed()->with([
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

    /** A guardian typed in beside the child gets an account first, in the same transaction as the child. */
    public function createChild(array $data): SavedChild
    {
        if (isset($data['photo'])) {
            $data['photo'] = $this->images->store($data['photo'], 'children', 1024);
        }

        $pickups = $data['pickups'] ?? [];
        unset($data['pickups']);

        return DB::transaction(function () use ($data, $pickups) {
            $guardian = $this->guardianAccount($data);

            $child = Child::create(Arr::except($data, ['guardian']) + [
                'parent_id' => $guardian?->user->id ?? $data['parent_id'] ?? null,
            ]);
            $child->authorizedPickups()->createMany($pickups);

            return new SavedChild($child, $guardian);
        });
    }

    public function updateChild(Child $child, array $data): SavedChild
    {
        if (isset($data['photo'])) {
            if ($child->photo) {
                Storage::disk('public')->delete($child->photo);
            }
            $data['photo'] = $this->images->store($data['photo'], 'children', 1024);
        }

        $guardian = DB::transaction(function () use ($child, $data) {
            $guardian = $this->guardianAccount($data);

            $child->update(Arr::except($data, ['guardian']) + [
                'parent_id' => $guardian?->user->id ?? $data['parent_id'] ?? $child->parent_id,
            ]);

            return $guardian;
        });

        return new SavedChild($child, $guardian);
    }

    public function deleteChild(Child $child): bool
    {
        if ($child->photo) {
            Storage::disk('public')->delete($child->photo);
        }

        return $child->delete();
    }

    /** The guardian fields the form submits only when a new account is being typed in. */
    private function guardianAccount(array $data): ?GuardianAccount
    {
        if (blank($data['guardian']['name'] ?? null)) {
            return null;
        }

        return $this->guardians->createGuardian($data['guardian']);
    }
}
