<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\ChildImportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\ImportChildrenRequest;
use App\Services\ChildImportReader;
use App\Services\ChildImportTemplate;
use App\Services\ChildImportValidator;
use App\Services\ChildImporter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChildImportController extends Controller
{
    public function __construct(
        private ChildImportTemplate $template,
        private ChildImportReader $reader,
        private ChildImportValidator $validator,
        private ChildImporter $importer,
    ) {}

    public function create(): View
    {
        return view('admin.children.import');
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = $this->template->build();

        return response()->streamDownload(
            function () use ($spreadsheet) {
                IOFactory::createWriter($spreadsheet, 'Xlsx')->save('php://output');
                $spreadsheet->disconnectWorksheets();
            },
            'children-import-template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    public function store(ImportChildrenRequest $request): RedirectResponse
    {
        try {
            $review = $this->validator->review($this->reader->read($request->file('sheet')->getRealPath()));
        } catch (ChildImportException $exception) {
            return back()->withErrors(['sheet' => $exception->getMessage()]);
        }

        // The sheet is saved whole or not at all: one bad row would otherwise leave half a class imported.
        if ($review->hasErrors()) {
            return back()->with('importErrors', $review->errors);
        }

        $result = $this->importer->import($review);

        return redirect()->route('admin.children.index')->with(
            'success',
            "تم استيراد {$result->children} طفل — أُنشئ {$result->parentsCreated} حساب ولي أمر جديد",
        );
    }
}
