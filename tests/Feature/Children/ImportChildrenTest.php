<?php

namespace Tests\Feature\Children;

use App\Models\Child;
use App\Models\User;
use App\Services\ChildImportTemplate;
use App\Support\ChildImportColumns;
use App\Tenancy\NurseryMembership;
use Illuminate\Http\UploadedFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\Concerns\WorksWithinNursery;
use Tests\TestCase;

/** Children and their guardians come in from one sheet, whole or not at all. */
class ImportChildrenTest extends TestCase
{
    use RefreshDatabase, WorksWithinNursery;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpNursery();
    }

    public function test_the_template_is_an_empty_sheet_with_every_column_and_its_guide(): void
    {
        $spreadsheet = $this->template();
        $sheet = $spreadsheet->getSheet(0);

        $this->assertSame(ChildImportColumns::SHEET, $sheet->getTitle());
        $this->assertSame('اسم ولي الأمر *', $sheet->getCell('A1')->getValue());
        $this->assertSame('تاريخ الميلاد *', $sheet->getCell('G1')->getValue());
        $this->assertNull($sheet->getCell('A2')->getValue());
        $this->assertSame(ChildImportColumns::GUIDE_SHEET, $spreadsheet->getSheet(1)->getTitle());
        $this->assertSame('نعم', $spreadsheet->getSheet(1)->getCell('B2')->getValue());

        $this->actingAs($this->admin)->get(route('admin.children.import.template'))
            ->assertOk()
            ->assertDownload('children-import-template.xlsx');
    }

    public function test_children_are_imported_and_each_new_guardian_gets_one_account(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.children.import.store'), ['sheet' => $this->upload($this->filledSheet([
                ['أحمد سامي', 'sara@family.test', '01000000001', 'secret123', 'ليلى أحمد', null, '2022-04-01', 'أنثى', 'KG1', 'A'],
                // A sibling: the guardian's email alone is enough, the account was made on the row above.
                [null, 'SARA@family.test', null, null, 'عمر أحمد', null, '2023-01-15', 'ذكر', 'kg1', 'a', null, 'نشط', '30101030101234'],
                // A guardian who is already a parent here: no second account.
                ['Parent', 'parent@alnoor.test', null, null, 'نور', null, '2022-08-08', 'أنثى', 'KG1', 'A'],
            ]))])
            ->assertRedirect(route('admin.children.index'))
            ->assertSessionHasNoErrors();

        $this->assertSame(3, Child::count());

        $guardian = User::withoutGlobalScopes()->where('email', 'sara@family.test')->firstOrFail();

        $this->assertSame('أحمد سامي', $guardian->name);
        $this->assertSame('01000000001', $guardian->phone);
        $this->assertTrue(Hash::check('secret123', $guardian->password));
        $this->assertSame('Parent', app(NurseryMembership::class)->roleIn($guardian, $this->tenant->id));
        $this->assertSame((int) $this->tenant->id, (int) $guardian->tenant_id);
        $this->assertSame(2, $guardian->children()->count());

        $layla = Child::where('name', 'ليلى أحمد')->firstOrFail();

        $this->assertSame($guardian->id, $layla->parent_id);
        $this->assertSame('female', $layla->gender);
        $this->assertSame('2022-04-01', $layla->birth_date->toDateString());
        $this->assertSame($this->stageId, $layla->stage_id);
        $this->assertSame($this->classroomId, $layla->classroom_id);
        $this->assertSame(now()->toDateString(), $layla->enrollment_date->toDateString());
        $this->assertNotEmpty($layla->pickup_code);
        $this->assertSame('active', $layla->status);

        $omer = Child::where('name', 'عمر أحمد')->firstOrFail();

        $this->assertSame($guardian->id, $omer->parent_id);
        $this->assertSame('male', $omer->gender);
        $this->assertSame('30101030101234', $omer->national_id);

        $this->assertSame($this->parent->id, Child::where('name', 'نور')->value('parent_id'));

        // One new guardian account for the two siblings, and none for the parent who already existed.
        $this->assertSame(1, User::withoutGlobalScopes()->where('email', 'sara@family.test')->count());
        $this->assertSame(1, User::withoutGlobalScopes()->where('email', 'parent@alnoor.test')->count());
    }

    public function test_an_account_from_another_nursery_becomes_a_parent_here_and_keeps_its_role_there(): void
    {
        $other = $this->accountInOtherNursery('teacher@elsewhere.test', 'Teacher');

        $this->actingAs($this->admin)
            ->post(route('admin.children.import.store'), ['sheet' => $this->upload($this->filledSheet([
                ['Teacher Elsewhere', 'teacher@elsewhere.test', null, null, 'طفل', null, '2022-01-01', 'ذكر', 'KG1', 'A'],
            ]))])
            ->assertSessionHasNoErrors();

        $this->assertSame('Teacher', app(NurseryMembership::class)->roleIn($other->fresh(), $this->otherTenantId));
        $this->assertSame('Parent', app(NurseryMembership::class)->roleIn($other->fresh(), $this->tenant->id));
        $this->assertSame($other->id, Child::first()->parent_id);
    }

    public function test_one_bad_row_reports_its_cell_and_saves_nothing(): void
    {
        $this->actingAs($this->admin)->from(route('admin.children.import'))
            ->post(route('admin.children.import.store'), ['sheet' => $this->upload($this->filledSheet([
                ['أحمد سامي', 'sara@family.test', null, null, 'ليلى أحمد', null, '2022-04-01', 'أنثى', 'KG1', 'A'],
                ['سامية علي', 'not-an-email', null, null, 'كريم', null, '2030-01-01', 'ولد فضائي', 'KG9', 'A'],
                ['قمر', 'qamar@family.test', null, 'short', null, null, '2022-04-01', 'أنثى', 'KG1', 'A', null, null, '30101030101234'],
                ['قمر', 'qamar@family.test', null, null, 'بدر', null, '2022-04-01', 'ذكر', 'KG1', 'A', null, null, '30101030101234'],
            ]))])
            ->assertRedirect(route('admin.children.import'))
            ->assertSessionHas('importErrors');

        $errors = session('importErrors');

        $this->assertArrayNotHasKey(2, $errors);
        $this->assertSame([
            'البريد الإلكتروني لولي الأمر' => 'البريد الإلكتروني لولي الأمر غير صحيح',
            'تاريخ الميلاد' => 'تاريخ الميلاد يجب أن يكون قبل اليوم',
            'الجنس' => 'الجنس يجب أن يكون ذكر أو أنثى',
            'المرحلة' => 'المرحلة «KG9» غير مسجلة في الروضة',
        ], $errors[3]);
        $this->assertSame(['كلمة مرور ولي الأمر' => 'طول كلمة مرور ولي الأمر على الأقل 8 أحرف', 'اسم الطفل' => 'اسم الطفل مطلوب'], $errors[4]);
        $this->assertSame(['الرقم القومي' => 'الرقم القومي مكرر — مستخدم في الصف 4'], $errors[5]);

        $this->assertSame(0, Child::count());
        $this->assertSame(0, User::withoutGlobalScopes()->whereIn('email', ['sara@family.test', 'qamar@family.test'])->count());

        // Each error comes back under the row and column the user sees in Excel.
        $this->get(route('admin.children.import'))->assertOk()
            ->assertSee('المرحلة «KG9» غير مسجلة في الروضة')
            ->assertSee('لم يُحفظ أي شيء');
    }

    public function test_a_staff_members_email_is_not_turned_into_a_guardian(): void
    {
        $this->accountInNursery('teacher@alnoor.test', 'Teacher');

        $this->actingAs($this->admin)
            ->post(route('admin.children.import.store'), ['sheet' => $this->upload($this->filledSheet([
                ['Teacher', 'teacher@alnoor.test', null, null, 'طفل', null, '2022-01-01', 'ذكر', 'KG1', 'A'],
            ]))])
            ->assertSessionHas('importErrors');

        $this->assertSame(
            ['البريد الإلكتروني لولي الأمر' => 'هذا البريد يخص حساباً بدور «Teacher» في هذه الروضة'],
            session('importErrors')[2],
        );
        $this->assertSame(0, Child::count());
    }

    public function test_a_sheet_without_rows_without_headers_or_not_excel_is_refused(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.children.import.store'), ['sheet' => $this->upload($this->xlsx($this->template()))])
            ->assertSessionHasErrors(['sheet' => 'الملف لا يحتوي على أي صف بيانات. املأ الصفوف تحت العناوين ثم ارفعه']);

        $this->actingAs($this->admin)
            ->post(route('admin.children.import.store'), ['sheet' => $this->upload($this->xlsx($this->workbook(['name', 'email'], [['Layla', 'layla@x.test']])))])
            ->assertSessionHasErrors(['sheet' => 'أعمدة مطلوبة غير موجودة في الصف الأول: ' . implode('، ', array_map(fn ($field) => ChildImportColumns::header($field), ChildImportColumns::REQUIRED))]);

        $this->actingAs($this->admin)
            ->post(route('admin.children.import.store'), ['sheet' => UploadedFile::fake()->create('sheet.xlsx', 10, 'text/plain')])
            ->assertSessionHasErrors(['sheet' => 'الملف يجب أن يكون Excel بصيغة .xlsx أو .xls']);

        $this->assertSame(0, Child::count());
    }

    /** A workbook on disk, as the browser would send it back. */
    private function upload(string $path): UploadedFile
    {
        return new UploadedFile($path, basename($path), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function template(): Spreadsheet
    {
        return app(ChildImportTemplate::class)->build();
    }

    /** The template itself, filled row by row; every value lands under its own header. */
    private function filledSheet(array $rows): string
    {
        $spreadsheet = $this->template();
        $sheet = $spreadsheet->getSheet(0);

        foreach ($rows as $offset => $row) {
            foreach (array_values($row) as $index => $value) {
                $sheet->setCellValue([$index + 1, $offset + 2], $value);
            }
        }

        return $this->xlsx($spreadsheet);
    }

    private function workbook(array $headers, array $rows): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        $spreadsheet->getSheet(0)->fromArray($headers, null, 'A1');
        $spreadsheet->getSheet(0)->fromArray($rows, null, 'A2');

        return $spreadsheet;
    }

    private function xlsx(Spreadsheet $spreadsheet): string
    {
        $path = tempnam(sys_get_temp_dir(), 'children-import-') . '.xlsx';

        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($path);
        $spreadsheet->disconnectWorksheets();

        return $path;
    }
}
