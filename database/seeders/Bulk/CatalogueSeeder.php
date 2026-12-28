<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

/** The nursery-wide catalogue: what it teaches, charges and assesses, before a single branch opens. */
final class CatalogueSeeder extends BulkTableSeeder
{
    private const STAGES = [
        // [name, slug, age from, age to, monthly fee]
        ['حضانة صغار', 'nursery-small', 1, 2, 3200],
        ['حضانة كبار', 'nursery-older', 2, 3, 3800],
        ['تمهيدي أول', 'kg1', 3, 4, 4500],
        ['تمهيدي ثاني', 'kg2', 4, 5, 4800],
    ];

    private const SUBJECTS = [
        // [name, slug, color, icon]
        ['قرآن كريم', 'quran', '#0ea5e9', 'pi-book'],
        ['لغة عربية', 'arabic', '#8b5cf6', 'pi-pencil'],
        ['إنجليزي', 'english', '#f59e0b', 'pi-globe'],
        ['حساب', 'math', '#10b981', 'pi-calculator'],
        ['أنشطة حركية', 'motor', '#ef4444', 'pi-bolt'],
        ['رسم وأشغال', 'art', '#ec4899', 'pi-palette'],
    ];

    private const SKILLS = [
        ['يتعرف على الحروف الهجائية', 'educational'],
        ['يعّد من 1 إلى 20', 'educational'],
        ['يمسك القلم بشكل صحيح', 'educational'],
        ['ينطق كلمات إنجليزية بسيطة', 'language'],
        ['يعبر عن احتياجه بجملة كاملة', 'language'],
        ['يتشارك الألعاب مع أصدقائه', 'social'],
        ['يستمع للتعليمات وينفذها', 'behavioral'],
        ['ينظم أدواته بعد الانتهاء', 'behavioral'],
        ['يقفز ويجري بثبات', 'physical'],
        ['يلعب بالكرة دون أن يسقطها', 'physical'],
    ];

    private const PLANS = [
        // [name, slug, amount, frequency, attendance type, active]
        ['اشتراك شهري يوم كامل', 'monthly-full-day', 4200, 'monthly', 'full_day', true],
        ['اشتراك شهري نصف يوم', 'monthly-half-day', 2600, 'monthly', 'half_day', true],
        ['اشتراك ربع سنوي', 'quarterly-full-day', 12000, 'quarterly', 'full_day', true],
        ['اشتراك نصف سنوي', 'semi-annual-full-day', 23000, 'semi_annual', 'full_day', true],
        ['اشتراك سنوي', 'annual-full-day', 45360, 'annual', 'full_day', true],
        ['نادي الصيف', 'summer-camp', 3000, 'monthly', 'half_day', false],
    ];

    private const FEE_ITEMS = [
        // [name, slug, kind, frequency, amount]
        ['رسوم التسجيل', 'registration', 'registration', 'one_time', 1500],
        ['باص مدرسي', 'bus', 'bus', 'monthly', 800],
        ['وجبات', 'meals', 'meal', 'monthly', 600],
        ['وجبة يومية منفردة', 'single-meal', 'meal', 'daily', 35],
        ['أنشطة إضافية', 'activities', 'activity', 'monthly', 350],
        ['رحلة سنوية', 'trip', 'activity', 'one_time', 400],
        ['نادي نهاية الأسبوع', 'weekend-club', 'other', 'weekly', 150],
    ];

    private const JOINED_AT = '2024-08-01 09:00:00';

    public function seed(): void
    {
        $joined = Carbon::parse(self::JOINED_AT);

        $this->seedStages($joined);
        $this->seedSubjects($joined);
        $this->seedStageSubjects($joined);
        $this->seedSkills($joined);
        $this->seedPlans($joined);
        $this->seedFeeItems($joined);
    }

    private function seedStages(Carbon $joined): void
    {
        $id = $this->nextId('stages');
        $rows = [];

        foreach (self::STAGES as [$name, $slug, $from, $to, $fee]) {
            $this->nursery->stages[$slug] = ['id' => $id, 'name' => $name, 'monthly_fee' => number_format($fee, 2, '.', ''), 'age_from' => $from, 'age_to' => $to];

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'name' => $name,
                'slug' => "{$this->nursery->code()}-{$slug}",
                'description' => "مرحلة {$name} للأعمار من {$from} إلى {$to} سنة",
                'age_from' => $from,
                'age_to' => $to,
                'monthly_fee' => number_format($fee, 2, '.', ''),
                'is_active' => true,
            ], $joined);

            // A fifth stage the nursery closed and keeps in its records.
            if ($slug === 'kg2') {
                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'name' => 'تمهيدي ثالث (قديم)',
                    'slug' => "{$this->nursery->code()}-kg3-legacy",
                    'description' => 'مرحلة أُلغيت بعد تطوير المنهج',
                    'age_from' => 5,
                    'age_to' => 6,
                    'monthly_fee' => '5000.00',
                    'is_active' => false,
                    'deleted_at' => $joined->copy()->addYear(),
                ], $joined);
            }
        }

        $this->insert('stages', $rows);
    }

    private function seedSubjects(Carbon $joined): void
    {
        $id = $this->nextId('subjects');
        $rows = [];

        foreach (self::SUBJECTS as [$name, $slug, $color, $icon]) {
            $this->nursery->subjects[$slug] = ['id' => $id, 'name' => $name];

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'name' => $name,
                'slug' => "{$this->nursery->code()}-{$slug}",
                'description' => "مادة {$name} تُدرس أسبوعياً في كل المراحل",
                'color' => $color,
                'icon' => $icon,
                'is_active' => $slug !== 'motor' || Lottery::percent(70),
            ], $joined);
        }

        $this->insert('subjects', $rows);
    }

    private function seedStageSubjects(Carbon $joined): void
    {
        $id = $this->nextId('stage_subject');
        $rows = [];

        foreach ($this->nursery->stages as $stage) {
            foreach ($this->nursery->subjects as $subject) {
                $row = ['id' => $id++, 'stage_id' => $stage['id'], 'subject_id' => $subject['id']];
                $rows[] = $this->entered($row, $joined);
            }
        }

        $this->insert('stage_subject', $rows);
    }

    private function seedSkills(Carbon $joined): void
    {
        $id = $this->nextId('skills');
        $rows = [];
        $firstStage = $this->nursery->stages['nursery-small']['id'];
        $lastStage = $this->nursery->stages['kg2']['id'];

        foreach (self::SKILLS as [$name, $area]) {
            // Early-literacy skills belong to the first stage; the rest apply to every stage.
            $stage = $name === 'يتعرف على الحروف الهجائية' ? $firstStage : null;

            $this->nursery->skills[] = ['id' => $id, 'name' => $name, 'area' => $area];

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'stage_id' => $stage,
                'name' => $name,
                'area' => $area,
                'description' => "يُلاحظ المعلم أداء الطفل لمهارة «{$name}» خلال الأنشطة اليومية ويقيّمه من 1 إلى 5",
                'is_active' => true,
            ], $joined);
        }

        // One skill the nursery retired.
        $rows[] = $this->entered([
            'id' => $id++,
            'tenant_id' => $this->tenantId(),
            'stage_id' => $lastStage,
            'name' => 'يكتب الأرقام حتى 100',
            'area' => 'educational',
            'description' => 'أُلغيت لأنها تُقيَّم الآن ضمن مهارة العد',
            'is_active' => false,
            'deleted_at' => $joined->copy()->addMonths(10),
        ], $joined);

        $this->insert('skills', $rows);
    }

    private function seedPlans(Carbon $joined): void
    {
        $id = $this->nextId('fee_plans');
        $rows = [];

        foreach (self::PLANS as [$name, $slug, $amount, $frequency, $attendance, $active]) {
            $this->nursery->plans[$slug] = ['id' => $id, 'name' => $name, 'amount' => number_format($amount, 2, '.', '')];

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => null,
                'stage_id' => null,
                'name' => $name,
                'amount' => number_format($amount, 2, '.', ''),
                'frequency' => $frequency,
                'attendance_type' => $attendance,
                'description' => $name,
                'is_active' => $active,
            ], $joined);
        }

        foreach ($this->nursery->stages as $stage) {
            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => null,
                'stage_id' => $stage['id'],
                'name' => 'سعر المرحلة — '.$stage['name'],
                'amount' => $stage['monthly_fee'],
                'frequency' => 'monthly',
                'attendance_type' => 'full_day',
                'description' => 'سعر مخصص لمرحلة '.$stage['name'],
                'is_active' => true,
            ], $joined);
        }

        foreach ($this->nursery->branches as $branch) {
            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'stage_id' => null,
                'name' => 'اشتراك شهري — '.$branch->branch->name,
                'amount' => '4400.00',
                'frequency' => 'monthly',
                'attendance_type' => 'full_day',
                'description' => 'سعر خاص بفرع '.$branch->branch->name,
                'is_active' => true,
            ], $joined);
        }

        $rows[] = $this->entered([
            'id' => $id++,
            'tenant_id' => $this->tenantId(),
            'branch_id' => null,
            'stage_id' => null,
            'name' => 'اشتراك أسبوعي (ملغى)',
            'amount' => '1200.00',
            'frequency' => 'monthly',
            'attendance_type' => 'half_day',
            'description' => 'لم يعد يُعرض على أولياء الأمور',
            'is_active' => false,
            'deleted_at' => $joined->copy()->addMonths(6),
        ], $joined);

        $this->insert('fee_plans', $rows);
    }

    private function seedFeeItems(Carbon $joined): void
    {
        $id = $this->nextId('fee_items');
        $rows = [];

        foreach (self::FEE_ITEMS as [$name, $slug, $kind, $frequency, $amount]) {
            $this->nursery->feeItems[$slug] = ['id' => $id, 'name' => $name, 'amount' => number_format($amount, 2, '.', ''), 'kind' => $kind];

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => null,
                'name' => $name,
                'kind' => $kind,
                'frequency' => $frequency,
                'amount' => number_format($amount, 2, '.', ''),
                'is_active' => $slug !== 'weekend-club' || Lottery::percent(60),
                'description' => match ($kind) {
                    'registration' => 'تُدفع مرة واحدة عند التسجيل',
                    'bus' => 'نقل يومي ذهاباً وإياباً',
                    'meal' => 'وجبات طازجة من مطبخ الروضة',
                    'activity' => 'أنشطة اختيارية خارج المنهج',
                    default => 'خدمة إضافية',
                },
            ], $joined);
        }

        foreach ($this->nursery->branches as $branch) {
            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'name' => 'وجبات — '.$branch->branch->name,
                'kind' => 'meal',
                'frequency' => 'monthly',
                'amount' => '650.00',
                'is_active' => true,
                'description' => 'وجبتان يومياً في فرع '.$branch->branch->name,
            ], $joined);
        }

        $rows[] = $this->entered([
            'id' => $id++,
            'tenant_id' => $this->tenantId(),
            'branch_id' => null,
            'name' => 'زي الروضة (قديم)',
            'kind' => 'other',
            'frequency' => 'one_time',
            'amount' => '900.00',
            'is_active' => false,
            'description' => 'يُباع الآن من محل الزي المدرسي',
            'deleted_at' => $joined->copy()->addMonths(14),
        ], $joined);

        $this->insert('fee_items', $rows);
    }
}
