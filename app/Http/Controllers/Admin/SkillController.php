<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSkillRequest;
use App\Http\Requests\UpdateSkillRequest;
use App\Models\Skill;
use App\Models\Stage;
use Illuminate\Http\Request;

class SkillController extends Controller
{
    public function index(Request $request)
    {
        $skills = Skill::query()
            ->with('stage')
            ->withCount('assessments')
            ->when($request->input('area'), fn ($q, $area) => $q->where('area', $area))
            ->when($request->input('stage_id'), fn ($q, $stageId) => $q->where('stage_id', $stageId))
            ->when($request->input('search'), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->orderBy('area')
            ->orderBy('name')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.skills.index', [
            'skills' => $skills,
            'stages' => Stage::active()->get(),
        ]);
    }

    public function create()
    {
        return view('admin.skills.create', $this->formContext());
    }

    public function store(StoreSkillRequest $request)
    {
        $skill = Skill::create($request->validated());

        return redirect()->route('admin.skills.index')
            ->with('success', 'تمت إضافة مهارة «' . $skill->name . '»');
    }

    public function edit(Skill $skill)
    {
        return view('admin.skills.edit', ['skill' => $skill] + $this->formContext());
    }

    public function update(UpdateSkillRequest $request, Skill $skill)
    {
        $skill->update($request->validated());

        return redirect()->route('admin.skills.index')
            ->with('success', 'تم تحديث مهارة «' . $skill->name . '»');
    }

    public function destroy(Skill $skill)
    {
        $name = $skill->name;
        $skill->delete();

        return redirect()->route('admin.skills.index')
            ->with('success', 'تم حذف مهارة «' . $name . '»');
    }

    private function formContext(): array
    {
        return ['stages' => Stage::active()->get()];
    }
}
