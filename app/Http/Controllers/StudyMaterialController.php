<?php

namespace App\Http\Controllers;

use App\Models\StudyMaterial;
use App\Models\Batch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudyMaterialController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
    }

    /**
     * Display a listing of study materials
     */
    public function index()
    {
        $this->authorize('study-materials.view');

        $materials = StudyMaterial::with(['batch', 'teacher'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('study-materials.index', compact('materials'));
    }

    /**
     * Show the form for creating a new study material
     */
    public function create()
    {
        $this->authorize('study-materials.create');

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('study-materials.create', compact('batches'));
    }

    /**
     * Store a newly created study material
     */
    public function store(Request $request)
    {
        $this->authorize('study-materials.create');

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'chapter' => 'nullable|string|max:255',
            'type' => 'required|in:pdf,document,presentation,image,video,link',
            'file' => 'nullable|file|max:102400|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,mp4,webm',
            'external_link' => 'nullable|url',
            'status' => 'required|in:active,inactive',
        ]);

        // Validate that either file or link is provided
        if ($validated['type'] !== 'link' && !$request->hasFile('file')) {
            return back()->withErrors(['file' => 'File is required for this material type.']);
        }

        if ($validated['type'] === 'link' && !$validated['external_link']) {
            return back()->withErrors(['external_link' => 'External link is required for link type.']);
        }

        $material = new StudyMaterial($validated);
        $material->teacher_id = auth()->id();

        // Handle file upload
        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $path = $file->store('study-materials', 'public');
            $material->file_path = $path;
            $material->file_size = $file->getSize();
        }

        $material->save();

        return redirect()->route('study-materials.show', $material)
            ->with('success', 'Study material created successfully.');
    }

    /**
     * Display the specified study material
     */
    public function show(StudyMaterial $material)
    {
        $this->authorize('study-materials.view');

        $material->load(['batch', 'teacher']);

        return view('study-materials.show', compact('material'));
    }

    /**
     * Show the form for editing the specified study material
     */
    public function edit(StudyMaterial $material)
    {
        $this->authorize('study-materials.edit');

        $batches = Batch::where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('study-materials.edit', compact('material', 'batches'));
    }

    /**
     * Update the specified study material
     */
    public function update(Request $request, StudyMaterial $material)
    {
        $this->authorize('study-materials.edit');

        $validated = $request->validate([
            'batch_id' => 'required|exists:batches,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:1000',
            'chapter' => 'nullable|string|max:255',
            'type' => 'required|in:pdf,document,presentation,image,video,link',
            'file' => 'nullable|file|max:102400|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png,mp4,webm',
            'external_link' => 'nullable|url',
            'status' => 'required|in:active,inactive',
        ]);

        // Validate that either file or link is provided
        if ($validated['type'] !== 'link' && !$material->file_path && !$request->hasFile('file')) {
            return back()->withErrors(['file' => 'File is required for this material type.']);
        }

        if ($validated['type'] === 'link' && !$validated['external_link'] && !$material->external_link) {
            return back()->withErrors(['external_link' => 'External link is required for link type.']);
        }

        // Handle file upload
        if ($request->hasFile('file')) {
            // Delete old file if exists
            if ($material->file_path) {
                Storage::disk('public')->delete($material->file_path);
            }

            $file = $request->file('file');
            $path = $file->store('study-materials', 'public');
            $validated['file_path'] = $path;
            $validated['file_size'] = $file->getSize();
        }

        $material->update($validated);

        return redirect()->route('study-materials.show', $material)
            ->with('success', 'Study material updated successfully.');
    }

    /**
     * Remove the specified study material
     */
    public function destroy(StudyMaterial $material)
    {
        $this->authorize('study-materials.delete');

        // Delete file if exists
        if ($material->file_path) {
            Storage::disk('public')->delete($material->file_path);
        }

        $material->delete();

        return redirect()->route('study-materials.index')
            ->with('success', 'Study material deleted successfully.');
    }

    /**
     * Download study material file
     */
    public function download(StudyMaterial $material)
    {
        $this->authorize('study-materials.view');

        if (!$material->file_path) {
            return back()->with('error', 'File not available for download.');
        }

        return Storage::disk('public')->download($material->file_path, $material->title);
    }
}
