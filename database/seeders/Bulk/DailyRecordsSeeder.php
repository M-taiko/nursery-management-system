<?php

namespace Database\Seeders\Bulk;

use Carbon\Carbon;

/** What each branch records about its children day to day: attendance, meals, lessons, photos, health, skills. */
final class DailyRecordsSeeder extends BulkTableSeeder
{
    private const ATTENDANCE_WEEKS = 12;

    private const CARE_WEEKS = 8;

    private const EVALUATION_WEEKS = 4;

    private const ASSESSMENT_MONTHS = 6;

    private const ACTIVITY_DAYS = 30;

    private const RATINGS = ['all', 'most', 'some', 'none'];

    private const LEVELS = ['excellent', 'very_good', 'good', 'average', 'needs_improvement'];

    private const MEALS = [
        'breakfast' => ['فول وطعمية', 'جبنة بيضاء وعسل', 'بيض بالطماطم', 'كورن فليكس بالحليب'],
        'lunch' => ['مكرونة بالبشاميل', 'أرز بالفراخ', 'خفافيش بالبطاطس', 'شوربة عدس وأرز', 'كفتة وبطاطس'],
        'snack' => ['فاكهة موسمية', 'زبادي بالعسل', 'كيك المنزل', 'عصير طبيعي وبسكويت'],
    ];

    private const LESSONS = ['حروف الهجاء — الدرس', 'العد من 1 إلى 10 — تمرين', 'كلمات إنجليزية — وحدة', 'سورة قصيرة — حفظ', 'أشكال هندسية — نشاط'];

    private const HOMEWORK = ['مراجعة الحروف المدروسة', 'عدّ الأشياء في البيت', 'حفظ سورة صغيرة', 'رسم شجرة العائلة', 'لا يوجد واجب'];

    private const BEHAVIOR = [
        ['positive', 'مساعدة الأصدقاء', 'ساعد زميله في ترتيب الألعاب دون أن يُطلب منه', 'تمت مدحه أمام الفصل'],
        ['positive', 'المشاركة', 'أجاب عن كل الأسئلة في حصة الحساب', 'أُعطي نجمة على لوحة التميز'],
        ['neutral', 'الانطواء', 'فضل اللعب وحده اليوم', 'شُجع على الانضمام لمجموعة صغيرة'],
        ['negative', 'عدم الالتزام بالتعليمات', 'قام من مقعده عدة مرات أثناء القصة', 'تُحدث معه بهدوء وأُبلغ ولي الأمر'],
        ['negative', 'خلاف مع زميل', 'تشاجر مع زميل على لعبة واحدة', 'فُصل بينهما واعتذرا لبعضهما'],
    ];

    private const ACTIVITIES = [
        // [image key, title, description]
        ['drawing', 'نشاط الرسم الحر', 'رسم وتلوين حول موضوع "عائلتي"'],
        ['letters', 'حصة الحروف', 'تمييز الحروف الأولى من الأسماء باستخدام البطاقات'],
        ['numbers', 'ألعاب الأرقام', 'العد من 1 إلى 10 بالمكعبات الملونة'],
        ['story', 'وقت القصة', 'قراءة قصة "الأرنب والسلحفاة" ثم تمثيلها'],
        ['sport', 'نشاط رياضي', 'ألعاب حركية في الفناء لتقوية التوازن'],
        ['music', 'وقت الأناشيد', 'تعلّم نشيد "صباح الخير" مع الإيقاع'],
    ];

    private const INCIDENTS = [
        ['injury', 'minor', 'ساحة اللعب', 'تعثر أثناء اللعب وأصاب بكدمة صغيرة في الركبة', 'تم تعقيم المكان ووضع كمادة باردة وإبلاغ ولي الأمر هاتفياً'],
        ['illness', 'moderate', 'الفصل', 'ارتفاع درجة الحرارة بعد الغداء', 'تم قياس الحرارة وإبلاغ ولي الأمر واستلامه من الروضة'],
        ['illness', 'minor', 'الفصل', 'قيء مرة واحدة قبل الغداء', 'أُعطي ماءً وراح ونام حتى جاء ولي الأمر'],
        ['accident', 'moderate', 'الممر', 'اصطدم بباب الفصل أثناء الجري', 'نُقل إلى الممرضة وظهر تورم بسيط في الجبهة'],
        ['other', 'minor', 'الفصل', 'فقد ساعته في الفصل ولم تُوجد', 'أُبلغ ولي الأمر ووُعد بالبحث مع عامل النظافة'],
        ['injury', 'severe', 'الفناء', 'سقط من الزحليقة على يده', 'نُقل للمستشفى مع ولي الأمر وثُبت كسر بسيط'],
    ];

    private const MEDICATIONS = [
        ['شراب فيتامين د', '5 مل', 'بعد الغداء', 'يُحفظ بعيداً عن الشمس، يُعطى بعد الأكل'],
        ['شراب مضاد حساسية', '2.5 مل', 'قبل النوم', 'يُعطى فقط عند ظهور أعراض الحساسية'],
        ['بخاخ الربو', 'بخختان', 'عند الجهد', 'يُستخدم قبل النشاط الرياضي بعشر دقائق'],
        ['مضاد حيوي', '7.5 مل', 'ثلاث مرات يومياً', 'يُكمل الكورس كاملاً حتى إن تحسن'],
    ];

    private const SVG_MIME = 'image/svg+xml';

    /** @var array<int, Carbon> child id => the last day the child was at the nursery */
    private array $lastDays = [];

    public function seed(SeededBranch $branch): void
    {
        $this->lastDays = [];

        $this->seedAttendance($branch);
        $this->seedCareLogs($branch);
        $this->seedEvaluations($branch);
        $this->seedBehavior($branch);
        $this->seedPhotos($branch);
        $this->seedIncidents($branch);
        $this->seedMedications($branch);
        $this->seedSkillAssessments($branch);
        $this->seedActivities($branch);
    }

    private function seedAttendance(SeededBranch $branch): void
    {
        $id = $this->nextId('child_attendances');
        $supervisor = $branch->firstOf('Supervisor');
        $rows = [];

        foreach ($branch->children as $child) {
            if ($child->status === 'withdrawn' && $child->id % 2 === 0) {
                continue;
            }

            foreach ($this->daysAtNursery($child, self::ATTENDANCE_WEEKS) as $day) {
                $today = $day->isToday();
                $status = in_array($day->toDateString(), $branch->holidays, true) ? 'holiday' : match (Lottery::int(1, 100)) {
                    88 => 'absent',
                    89, 90, 91, 92 => 'late',
                    93, 94, 95, 96 => 'excused',
                    default => 'present',
                };
                $inside = in_array($status, ['present', 'late'], true);
                $checkedOut = $inside && ! $today;
                $pickedUp = $checkedOut && Lottery::percent(75);
                $byGrandmother = $pickedUp && Lottery::percent(30);

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'child_id' => $child->id,
                    'attendance_date' => $day->toDateString(),
                    'status' => $status,
                    'check_in_at' => $inside ? $day->copy()->setTime(7, 45 + Lottery::int(0, 40) + ($status === 'late' ? 30 : 0)) : null,
                    'check_out_at' => $checkedOut ? $day->copy()->setTime(14, 30 + Lottery::int(0, 50)) : null,
                    'method' => Lottery::percent(20) ? 'qr' : 'manual',
                    'released_to' => $pickedUp ? ($byGrandmother ? 'والدة '.$child->parentName : $child->parentName) : null,
                    'authorized_pickup_id' => $pickedUp ? $child->pickupIds[$byGrandmother ? 1 : 0] : null,
                    'recorded_by' => $supervisor->id,
                    'notes' => match ($status) {
                        'late' => Lottery::percent(50) ? 'تأخر بسبب الازدحام المروري' : null,
                        'absent' => Lottery::percent(30) ? 'أبلغ ولي الأمر بالغياب هاتفياً' : null,
                        'excused' => 'غياب بعذر — مناسبة عائلية',
                        'holiday' => 'الروضة مغلقة اليوم',
                        default => $byGrandmother ? 'استلمته الجدة بعد اتخاذ ولي الأمر' : null,
                    },
                ], $day->copy()->setTime(7, 30));
            }
        }

        $this->insert('child_attendances', $rows);
    }

    private function seedCareLogs(SeededBranch $branch): void
    {
        $id = $this->nextId('daily_care_logs');
        $teachers = $branch->staffOf('Teacher');
        $rows = [];

        foreach ($branch->children as $child) {
            foreach ($this->daysAtNursery($child, self::CARE_WEEKS) as $position => $day) {
                if (Lottery::percent(10)) {
                    continue;
                }

                $napped = Lottery::percent(75);

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'child_id' => $child->id,
                    'care_date' => $day->toDateString(),
                    'breakfast' => self::MEALS['breakfast'][$position % count(self::MEALS['breakfast'])],
                    'breakfast_rating' => Lottery::pick(self::RATINGS),
                    'lunch' => self::MEALS['lunch'][$position % count(self::MEALS['lunch'])],
                    'lunch_rating' => Lottery::pick(self::RATINGS),
                    'snack' => self::MEALS['snack'][$position % count(self::MEALS['snack'])],
                    'snack_rating' => Lottery::pick(['all', 'most', 'some']),
                    'nap_start' => $napped ? '13:00' : null,
                    'nap_end' => $napped ? Lottery::pick(['14:30', '15:00']) : null,
                    'nap_quality' => $napped ? Lottery::pick(['good', 'good', 'fair', 'poor']) : null,
                    'notes' => Lottery::percent(12) ? Lottery::pick(['طلب ماء مرتين خلال القيلولة', 'رفض الشوربة اليوم', 'أكل جيداً ونام بسرعة']) : null,
                    'recorded_by' => $teachers[$position % count($teachers)]->id,
                ], $day->copy()->setTime(15, 30));
            }
        }

        $this->insert('daily_care_logs', $rows);
    }

    private function seedEvaluations(SeededBranch $branch): void
    {
        $id = $this->nextId('daily_evaluations');
        $teachers = $branch->staffOf('Teacher');
        $subjectIds = $this->nursery->subjectIds();
        $rows = [];

        foreach ($branch->children as $child) {
            foreach ($this->daysAtNursery($child, self::EVALUATION_WEEKS) as $position => $day) {
                if (Lottery::percent(15)) {
                    continue;
                }

                $subjectIdsOfDay = $subjectIds;
                shuffle($subjectIdsOfDay);
                $absent = Lottery::percent(5);

                foreach (array_slice($subjectIdsOfDay, 0, Lottery::int(1, 2)) as $subjectId) {
                    $rows[] = $this->entered([
                        'id' => $id++,
                        'tenant_id' => $this->tenantId(),
                        'branch_id' => $branch->id(),
                        'evaluation_date' => $day->toDateString(),
                        'child_id' => $child->id,
                        'subject_id' => $subjectId,
                        'teacher_id' => $teachers[$position % count($teachers)]->id,
                        'understanding_level' => $absent ? 'average' : Lottery::pick(self::LEVELS),
                        'comprehension_percentage' => $absent ? 0 : Lottery::int(45, 100),
                        'curriculum_progress' => $absent ? 'لم يُقيَّم — غياب' : Lottery::pick(self::LESSONS).' '.Lottery::int(1, 20),
                        'homework' => $absent ? null : Lottery::pick(self::HOMEWORK),
                        'class_performance' => $absent ? 'average' : Lottery::pick(self::LEVELS),
                        'behavior' => Lottery::pick(self::LEVELS),
                        'teacher_notes' => Lottery::percent(20) ? Lottery::pick(['يحتاج تشجيعاً في المشاركة الجماعية', 'أداء ممتاز اليوم', 'يُفضل مراجعة الدرس في البيت', 'شارك لأول مرة أمام الفصل']) : null,
                        'is_absent' => $absent,
                        'absence_reason' => $absent ? Lottery::pick(['غياب بمرض', 'غياب لسفر العائلة', 'غياب بدون إبلاغ']) : null,
                    ], $day->copy()->setTime(16, 0));
                }
            }
        }

        $this->insert('daily_evaluations', $rows);
    }

    private function seedBehavior(SeededBranch $branch): void
    {
        $id = $this->nextId('behavior_records');
        $teachers = $branch->staffOf('Teacher');
        $rows = [];

        foreach ($branch->children as $child) {
            $records = Lottery::percent(55) ? (Lottery::percent(15) ? 2 : 1) : 0;

            for ($n = 0; $n < $records; $n++) {
                [$type, $category, $description, $action] = Lottery::pick(self::BEHAVIOR);
                $day = Lottery::dayBetween(now()->subDays(45), now());

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'child_id' => $child->id,
                    'teacher_id' => $teachers[$child->id % count($teachers)]->id,
                    'record_date' => $day->toDateString(),
                    'type' => $type,
                    'category' => $category,
                    'description' => $description,
                    'action_taken' => $action,
                    'parent_notified' => $type === 'negative' ? true : Lottery::percent(50),
                ], $day->copy()->setTime(15, 45));
            }
        }

        $this->insert('behavior_records', $rows);
    }

    private function seedPhotos(SeededBranch $branch): void
    {
        $id = $this->nextId('child_photos');
        $teachers = $branch->staffOf('Teacher');
        $rows = [];

        foreach ($branch->children as $child) {
            if (! $child->hasPhotoConsent || $child->status !== 'active') {
                continue;
            }

            for ($n = 0, $count = Lottery::int(2, 4); $n < $count; $n++) {
                [$image, $title, $description] = Lottery::pick(self::ACTIVITIES);
                $day = Lottery::dayBetween(now()->subDays(60), now());

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'child_id' => $child->id,
                    'uploaded_by' => $teachers[$n % count($teachers)]->id,
                    'photo_path' => PlaceholderImage::activity($image, $title),
                    'thumbnail_path' => PlaceholderImage::activity($image, $title),
                    'activity' => $title,
                    'description' => $description.' — '.$child->name,
                    'photo_date' => $day->toDateString(),
                    'file_size' => 1024 * Lottery::int(8, 60),
                    'mime_type' => self::SVG_MIME,
                    'deleted_at' => Lottery::percent(4) ? $day->copy()->addDays(3) : null,
                ], $day->copy()->setTime(13, 0));
            }
        }

        $this->insert('child_photos', $rows);
    }

    private function seedIncidents(SeededBranch $branch): void
    {
        $id = $this->nextId('incidents');
        $nurse = $branch->firstOf('Nurse');
        $rows = [];

        foreach ($branch->children as $child) {
            $records = Lottery::percent(10) ? (Lottery::percent(3) ? 2 : 1) : 0;

            for ($n = 0; $n < $records; $n++) {
                [$type, $severity, $location, $description, $action] = Lottery::pick(self::INCIDENTS);
                $day = Lottery::dayBetween(max($child->enrolledAt, now()->subDays(90)), now());

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'child_id' => $child->id,
                    'incident_date' => $day->toDateString(),
                    'type' => $type,
                    'severity' => $severity,
                    'location' => $location,
                    'description' => $description,
                    'action_taken' => $action,
                    'parent_notified' => $severity === 'minor' ? Lottery::percent(70) : true,
                    'recorded_by' => $nurse->id,
                ], $day->copy()->setTime(12, 0));
            }
        }

        $this->insert('incidents', $rows);
    }

    private function seedMedications(SeededBranch $branch): void
    {
        $id = $this->nextId('medications');
        $nurse = $branch->firstOf('Nurse');
        $rows = [];

        foreach ($branch->children as $child) {
            if (! Lottery::percent(12)) {
                continue;
            }

            [$name, $dose, $times, $instructions] = Lottery::pick(self::MEDICATIONS);
            $start = Lottery::dayBetween(now()->subDays(20), now());
            $active = Lottery::percent(60);

            $rows[] = $this->entered([
                'id' => $id++,
                'tenant_id' => $this->tenantId(),
                'branch_id' => $branch->id(),
                'child_id' => $child->id,
                'name' => $name,
                'dose' => $dose,
                'times' => $times,
                'start_date' => $start->toDateString(),
                'end_date' => $active ? $start->copy()->addDays(Lottery::int(5, 30))->toDateString() : $start->copy()->addDays(7)->toDateString(),
                'is_active' => $active,
                'instructions' => $instructions,
                'recorded_by' => $nurse->id,
            ], $start->copy()->setTime(8, 30));
        }

        $this->insert('medications', $rows);
    }

    private function seedSkillAssessments(SeededBranch $branch): void
    {
        $id = $this->nextId('skill_assessments');
        $teachers = $branch->staffOf('Teacher');
        $rows = [];

        foreach ($branch->children as $child) {
            foreach ($this->periods($child) as $period => $month) {
                foreach ($this->nursery->skills as $skill) {
                    if (Lottery::percent(35)) {
                        continue;
                    }

                    $rows[] = $this->entered([
                        'id' => $id++,
                        'tenant_id' => $this->tenantId(),
                        'branch_id' => $branch->id(),
                        'child_id' => $child->id,
                        'skill_id' => $skill['id'],
                        'period' => $period,
                        'level' => Lottery::pick([2, 3, 3, 4, 4, 5, 1]),
                        'notes' => Lottery::percent(25) ? Lottery::pick(['تحسن ملحوظ هذا الشهر', 'يحتاج تدريباً في البيت', 'أُتقنت المهارة بالكامل', 'لم تُلاحظ بعد']) : null,
                        'assessed_by' => $teachers[$child->id % count($teachers)]->id,
                    ], $month->copy()->endOfMonth()->setTime(17, 0));
                }
            }
        }

        $this->insert('skill_assessments', $rows);
    }

    /**
     * The months the child was assessed in. Most nurseries assess monthly;
     * children whose id ends in 5 are on the quarterly report card.
     *
     * @return array<string, Carbon> period => month
     */
    private function periods(SeededChild $child): array
    {
        $periods = [];

        for ($monthsAgo = self::ASSESSMENT_MONTHS - 1; $monthsAgo >= 0; $monthsAgo--) {
            $month = now()->subMonths($monthsAgo)->startOfMonth();

            if ($month->lt($child->enrolledAt->startOfMonth()->subMonth())) {
                continue;
            }

            $key = $child->id % 5 === 0 ? $month->format('Y').'-Q'.ceil($month->month / 3) : $month->format('Y-m');
            $periods[$key] = $month;
        }

        return $periods;
    }

    private function seedActivities(SeededBranch $branch): void
    {
        $id = $this->nextId('activities');
        $teachers = $branch->staffOf('Teacher');
        $subjectIds = array_values($this->nursery->subjectIds());
        $rows = [];

        foreach (Lottery::weekdays(now()->subDays(self::ACTIVITY_DAYS), now()) as $position => $day) {
            $isHoliday = in_array($day->toDateString(), $branch->holidays, true);

            foreach (array_values($branch->classrooms) as $classroomPosition => $classroomId) {
                [, $title, $description] = self::ACTIVITIES[($position + $classroomPosition) % count(self::ACTIVITIES)];

                $rows[] = $this->entered([
                    'id' => $id++,
                    'tenant_id' => $this->tenantId(),
                    'branch_id' => $branch->id(),
                    'classroom_id' => $classroomId,
                    'subject_id' => $isHoliday || Lottery::percent(25) ? null : $subjectIds[$position % count($subjectIds)],
                    'activity_date' => $day->toDateString(),
                    'title' => $isHoliday ? 'يوم إجازة' : $title,
                    'description' => $isHoliday ? 'الروضة مغلقة اليوم' : $description,
                    'recorded_by' => $teachers[$classroomPosition % count($teachers)]->id,
                    'deleted_at' => Lottery::percent(5) ? $day->copy()->addDays(2) : null,
                ], $day->copy()->setTime(16, 30));
            }
        }

        $this->insert('activities', $rows);
    }

    /**
     * The weekdays a child was at the nursery inside the window: none before
     * enrollment, and none after the day a child who left was last seen.
     *
     * @return array<int, Carbon>
     */
    private function daysAtNursery(SeededChild $child, int $weeks): array
    {
        $lastDay = $this->lastDays[$child->id] ??= $child->status === 'active'
            ? now()
            : Lottery::dayBetween($child->enrolledAt->copy()->addMonth(), now());

        return array_values(array_filter(
            Lottery::weekdays(now()->subWeeks($weeks), now()),
            fn (Carbon $day) => $day->gte($child->enrolledAt->startOfDay()) && $day->lte($lastDay),
        ));
    }
}
