<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SplitsByActiveStatus;
use App\Models\Section;
use App\Models\SchoolClass;
use Illuminate\Http\Request;

class SectionController extends Controller
{
    use SplitsByActiveStatus;

    public function index()
    {
        $classId = request()->integer('school_class_id') ?: null;
        $search = trim((string) request('search'));

        $filtered = Section::with('schoolClass', 'shift', 'version')
            ->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name_en', 'like', "%{$search}%")
                ->orWhere('name_bn', 'like', "%{$search}%")))
            ->latest()
            ->get();
        [$sections, $status, $tabCounts] = $this->splitByActiveStatus($filtered, request('status'));

        return view('pages.sections.index', [
            'sections' => $sections,
            'status' => $status,
            'tabCounts' => $tabCounts,
            'classes' => SchoolClass::orderBy('order')->orderBy('id')->get(['id', 'name_en']),
            'classId' => $classId,
            'search' => $search,
        ]);
    }

    public function create()
    {
        $data['sections'] = Section::with('schoolClass')->latest()->get();
        $data['classes'] = SchoolClass::where('status', 1)->get();
        $data['shifts'] = \App\Models\Shift::forDropdown();
        $data['versions'] = \App\Models\Version::forDropdown();
        return view('pages.sections.create', $data);
    }

    public function store(Request $request)
    {
        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'name_en' => 'required',
            'name_bn' => 'required',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'version_id' => 'nullable|integer|exists:versions,id',
        ]);

        Section::create($request->only('school_class_id', 'name_en', 'name_bn', 'shift_id', 'version_id'));

        return redirect()->route('sections.index')
            ->with('success', 'Section created successfully');
    }

    public function edit($id)
    {
        $data['sections'] = Section::with('schoolClass')->latest()->get();
        $data['section'] = Section::findOrFail($id);
        $data['classes'] = SchoolClass::where('status', 1)->get();
        $data['shifts'] = \App\Models\Shift::forDropdown($data['section']->shift_id);
        $data['versions'] = \App\Models\Version::forDropdown($data['section']->version_id);

        return view('pages.sections.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'school_class_id' => 'required|exists:school_classes,id',
            'name_en' => 'required',
            'name_bn' => 'required',
            'shift_id' => 'nullable|integer|exists:shifts,id',
            'version_id' => 'nullable|integer|exists:versions,id',
        ]);

        $section = Section::findOrFail($id);
        $section->update($request->only('school_class_id', 'name_en', 'name_bn', 'shift_id', 'version_id'));

        return redirect()->route('sections.index')
            ->with('success', 'Section updated successfully');
    }

    public function destroy($id)
    {
        Section::findOrFail($id)->delete();

        return redirect()->route('sections.index')
            ->with('success', 'Section deleted successfully');
    }

    public function toggleStatus($id)
    {
        $section = Section::findOrFail($id);
        $section->status = !$section->status;
        $section->save();

        return back()->with('success', 'Status updated.');
    }
}

