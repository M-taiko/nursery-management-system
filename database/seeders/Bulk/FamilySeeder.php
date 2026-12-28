<?php

namespace Database\Seeders\Bulk;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Str;

/** Families: a parent account, their children, who may pick them up, and what each child pays for. */
final class FamilySeeder extends BulkTableSeeder
{
    private const CHILDREN_PER_BRANCH = 48;

    private const FAMILY_SIZES = [1, 1, 1, 2, 2, 3];

    private const BUS_SHARE_PERCENT = 40;

    private const PLANS = ['monthly-full-day', 'monthly-full-day', 'monthly-full-day', 'monthly-full-day', 'monthly-half-day', 'quarterly-full-day', 'semi-annual-full-day', 'annual-full-day'];

    private const ADD_ON_CHANCES = ['meals' => 60, 'activities' => 30, 'single-meal' => 5, 'weekend-club' => 5];

    private const BLOOD_TYPES = ['A+', 'A-', 'O+', 'O-', 'B+', 'AB+'];

    private const ALLERGIES = ['حساسية من الفول السوداني', 'حساسية من الحليب', 'حساسية من البيض', 'حساسية من القمح', 'حساسية من فراء القطط'];

    private const MEDICAL_NOTES = ['ربو خفيف — يحتاج بخاخاً عند الجهد', 'تأخر في النطق — يتابع مع أخصائي', 'فتق في القلب تُراجع كل ستة أشهر', 'يحتاج متابعة تنفس أثناء النوم'];

    private const SIBLING_DISCOUNT = '10.00';

    private const STAFF_DISCOUNT = '5.00';

    public function seed(SeededBranch $branch): void
    {
        $userId = $this->nextId('users');
        $childId = $this->nextId('children');
        $pickupId = $this->nextId('authorized_pickups');
        $subscriptionId = $this->nextId('child_subscriptions');
        $itemId = $this->nextId('child_subscription_items');

        $parents = [];
        $parentRoles = [];
        $children = [];
        $pickups = [];
        $subscriptions = [];
        $items = [];

        while (count($branch->children) < self::CHILDREN_PER_BRANCH) {
            $familyName = Lottery::pick(NamePools::FAMILY);
            $parentId = $userId++;
            $isFather = Lottery::percent(70);

            $parents[$parentId] = $this->parent($parentId, $branch, ($isFather ? NamePools::staffMan() : NamePools::staffWoman()).' '.$familyName);
            $parentRoles[] = $this->parentRole($parentId);

            $stages = array_keys($this->nursery->stages);
            shuffle($stages);
            $familySize = min(Lottery::pick(self::FAMILY_SIZES), self::CHILDREN_PER_BRANCH - count($branch->children));

            for ($born = 0; $born < $familySize; $born++) {
                $stageSlug = $stages[$born % count($stages)];
                $status = match (true) {
                    $stageSlug === 'kg2' && Lottery::percent(20) => 'graduated',
                    Lottery::percent(5) => 'withdrawn',
                    Lottery::percent(5) => 'inactive',
                    default => 'active',
                };

                $child = new SeededChild(
                    id: $childId++,
                    parentId: $parentId,
                    name: NamePools::person(Lottery::percent(50) ? 'male' : 'female').' '.$familyName,
                    stageSlug: $stageSlug,
                    status: $status,
                    enrolledAt: $this->enrolledAt(),
                    hasPhotoConsent: Lottery::percent(85),
                    wantsBus: Lottery::percent(self::BUS_SHARE_PERCENT),
                    addOns: array_keys(array_filter(self::ADD_ON_CHANCES, fn (int $chance) => Lottery::percent($chance))),
                );

                $children[] = $this->child($child, $branch, $parents[$parentId]);
                $pickups = [...$pickups, ...$this->pickups($pickupId, $child, $parents[$parentId])];
                [$subscriptionRows, $itemRows] = $this->subscription($subscriptionId, $itemId, $child, $branch, youngerSibling: $born > 0);
                $subscriptions = [...$subscriptions, ...$subscriptionRows];
                $items = [...$items, ...$itemRows];

                $branch->children[] = $child;

                if ($child->wantsBus) {
                    $branch->busChildren[] = $child;
                }
            }
        }

        // A child who was taken out and whose record was then removed: the restore screen has something to show.
        $removedParentId = $branch->children[0]->parentId;
        $removed = new SeededChild($childId, $removedParentId, 'طفل مسحوب '.Lottery::pick(NamePools::FAMILY), 'nursery-small', 'withdrawn', now()->subMonths(10), false, false, []);
        $children[] = [...$this->child($removed, $branch, $parents[$removedParentId]), 'deleted_at' => now()->subWeek()];

        $this->insert('users', array_values($parents));
        $this->insert('model_has_roles', $parentRoles);
        $this->insert('children', $children);
        $this->insert('authorized_pickups', $pickups);
        $this->insert('child_subscriptions', $subscriptions);
        $this->insert('child_subscription_items', $items);
    }

    private function parent(int $id, SeededBranch $branch, string $name): array
    {
        $signedUp = $this->enrolledAt()->subDays(Lottery::int(3, 20));

        return AccountFactory::make($id, $this->nursery->passwordHash, [
            'name' => $name,
            'email' => "parent.{$this->nursery->code()}.{$branch->code()}.{$id}@bulk.test",
            'email_verified_at' => Lottery::percent(85) ? $signedUp->copy()->addHours(2) : null,
            'is_active' => Lottery::percent(97),
            'remember_token' => Lottery::percent(50) ? Str::random(10) : null,
            'tenant_id' => $this->tenantId(),
            'created_at' => $signedUp,
        ]);
    }

    private function parentRole(int $parentId): array
    {
        return [
            'role_id' => $this->nursery->roles['Parent'],
            'model_type' => (new User)->getMorphClass(),
            'model_id' => $parentId,
            'tenant_id' => $this->tenantId(),
        ];
    }

    private function child(SeededChild $child, SeededBranch $branch, array $parent): array
    {
        $stage = $this->nursery->stages[$child->stageSlug];

        return [
            'id' => $child->id,
            'tenant_id' => $this->tenantId(),
            'branch_id' => $branch->id(),
            'name' => $child->name,
            'name_ar' => $child->name,
            'birth_date' => now()->subMonths(Lottery::int($stage['age_from'] * 12, $stage['age_to'] * 12 - 1))->toDateString(),
            'gender' => Lottery::percent(50) ? 'male' : 'female',
            'photo' => $child->hasPhotoConsent ? PlaceholderImage::childPortrait() : null,
            'national_id' => IdentityNumbers::nationalId(4, $child->id),
            'medical_notes' => Lottery::percent(15) ? Lottery::pick(self::MEDICAL_NOTES) : null,
            'allergies' => Lottery::percent(20) ? Lottery::pick(self::ALLERGIES) : null,
            'blood_type' => Lottery::percent(80) ? Lottery::pick(self::BLOOD_TYPES) : null,
            'emergency_contact' => $parent['name'],
            'emergency_phone' => $parent['phone'],
            'photo_consent' => $child->hasPhotoConsent,
            'pickup_code' => IdentityNumbers::pickupCode($child->id),
            'parent_id' => $child->parentId,
            'stage_id' => $stage['id'],
            'classroom_id' => $branch->classrooms[$child->stageSlug],
            'enrollment_date' => $child->enrolledAt->toDateString(),
            'status' => $child->status,
            'created_at' => $child->enrolledAt,
            'updated_at' => $child->enrolledAt->copy()->addDays(Lottery::int(0, 30)),
        ];
    }

    private function pickups(int &$pickupId, SeededChild $child, array $parent): array
    {
        $first = $child->enrolledAt->copy()->addHours(3);
        $grandmother = 'والدة '.mb_substr($parent['name'], 0, mb_strpos($parent['name'].' ', ' '));

        $rows = [
            ['name' => $parent['name'], 'relation' => 'ولي الأمر', 'phone' => $parent['phone'], 'national_id' => IdentityNumbers::nationalId(1, $child->id), 'is_active' => true, 'notes' => null, 'deleted_at' => null],
            ['name' => $grandmother, 'relation' => 'جدة', 'phone' => Lottery::phone(), 'national_id' => null, 'is_active' => true, 'notes' => Lottery::percent(30) ? 'تستلمه في يومي الثلاثاء والخميس' : null, 'deleted_at' => null],
            ['name' => 'سائق العائلة', 'relation' => 'سائق', 'phone' => Lottery::percent(60) ? Lottery::phone() : null, 'national_id' => IdentityNumbers::nationalId(2, $child->id), 'is_active' => Lottery::percent(50), 'notes' => null, 'deleted_at' => null],
        ];

        if ($child->id % 6 === 0) {
            $rows[] = ['name' => 'خالة '.$child->name, 'relation' => 'خالة', 'phone' => Lottery::phone(), 'national_id' => null, 'is_active' => false, 'notes' => 'لم يعد مخولاً بالاستلام', 'deleted_at' => $first->copy()->addMonths(2)];
        }

        $child->parentName = $parent['name'];
        $child->pickupIds = [$pickupId, $pickupId + 1];

        return array_map(function (array $pickup) use (&$pickupId, $child, $first) {
            return [
                'id' => $pickupId++,
                'child_id' => $child->id,
                ...$pickup,
                'created_at' => $first,
                'updated_at' => $first,
            ];
        }, $rows);
    }

    /**
     * The child's current subscription, and for some children the one before it.
     * A younger sibling pays the nursery's sibling discount.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>}
     */
    private function subscription(int &$subscriptionId, int &$itemId, SeededChild $child, SeededBranch $branch, bool $youngerSibling): array
    {
        $subscriptions = [];
        $items = [];
        $start = $child->enrolledAt->copy()->startOfDay();
        $branchId = $branch->id();

        // One child in ten started on the monthly plan and moved to a longer one.
        if (Lottery::percent(10) && $start->lt(now()->subMonths(4))) {
            $ended = $start->copy()->addMonths(3);

            $subscriptions[] = $this->subscriptionRow($subscriptionId++, $child, $branchId, 'monthly-full-day', $start, $ended, 'expired', '0.00', null, 'انتقل إلى اشتراك أطول بعد ثلاثة أشهر');
            $start = $ended->copy()->addDay();
        }

        $status = match (true) {
            Lottery::percent(4) => 'paused',
            Lottery::percent(3) => 'cancelled',
            default => 'active',
        };

        [$discount, $reason] = match (true) {
            $youngerSibling => [self::SIBLING_DISCOUNT, 'خصم الأخوة لعائلة لديها أكثر من طفل'],
            Lottery::percent(8) => [self::STAFF_DISCOUNT, 'خصم موظفي الروضة'],
            default => ['0.00', null],
        };

        $currentId = $subscriptionId++;

        $subscriptions[] = $this->subscriptionRow(
            $currentId,
            $child,
            $branchId,
            Lottery::pick(self::PLANS),
            $start,
            $status === 'cancelled' ? now()->subWeeks(2) : null,
            $status,
            $discount,
            $reason,
            match ($status) {
                'paused' => 'الاشتراك موقوف بطلب ولي الأمر حتى بداية الشهر القادم',
                'cancelled' => 'أُلغي لانتقال العائلة',
                default => Lottery::percent(25) ? 'يُجدَّد تلقائياً كل فترة' : null,
            },
        );

        $addOns = $child->wantsBus ? ['bus', ...$child->addOns] : $child->addOns;

        foreach ($addOns as $slug) {
            $items[] = [
                'id' => $itemId++,
                'child_subscription_id' => $currentId,
                'fee_item_id' => $this->nursery->feeItems[$slug]['id'],
                'amount' => $this->nursery->feeItems[$slug]['amount'],
                'created_at' => $start,
                'updated_at' => $start,
            ];
        }

        return [$subscriptions, $items];
    }

    private function subscriptionRow(int $id, SeededChild $child, int $branchId, string $planSlug, Carbon $start, ?Carbon $end, string $status, string $discount, ?string $reason, ?string $notes): array
    {
        return [
            'id' => $id,
            'tenant_id' => $this->tenantId(),
            'branch_id' => $branchId,
            'child_id' => $child->id,
            'fee_plan_id' => $this->nursery->plans[$planSlug]['id'],
            'start_date' => $start->toDateString(),
            'end_date' => $end?->toDateString(),
            'status' => $status,
            'discount_percent' => $discount,
            'discount_reason' => $reason,
            'notes' => $notes,
            'created_at' => $start,
            'updated_at' => $start->copy()->addDays(Lottery::int(0, 10)),
        ];
    }

    private function enrolledAt(): Carbon
    {
        return Lottery::dayBetween(now()->subMonths(20), now()->subWeeks(3));
    }
}
