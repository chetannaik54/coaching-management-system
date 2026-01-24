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
        $this->middleware('study.material.access')->only(['show', 'edit', 'update', 'destroy', 'download', 'view', 'versions', 'restore']);
    }

    /**
     * Display a listing of study materials
     */
    public function index()
    {
        $this->authorize('materials.view');

        $query = StudyMaterial::with(['batch', 'teacher']);

        // Apply role-based filtering
        $user = auth()->user();
        
        if ($user->hasRole('teacher')) {
            // Teachers can only see materials from their assigned batches
            $teacherBatches = $user->teachingBatches()->pluck('id')->toArray();
            $query->whereIn('batch_id', $teacherBatches);
        } elseif ($user->hasRole('student')) {
            // Students can only see materials from their enrolled batches
            $student = $user->student;
            if ($student) {
                $studentBatches = $student->enrollments()->pluck('batch_id')->toArray();
                $query->whereIn('batch_id', $studentBatches);
            } else {
                // If no student profile, show no materials
                $query->whereRaw('1 = 0');
            }
        }
        // Owners and admins see all materials (no additional filtering)

        $materials = $query->orderBy('created_at', 'desc')->paginate(20);

        return view('study-materials.index', compact('materials'));
    }

    /**
     * Show the form for creating a new study material
     */
    public function create()
    {
        $this->authorize('materials.upload');

        $query = Batch::where('status', 'active');
        
        // Teachers can only upload to their assigned batches
        $user = auth()->user();
        if ($user->hasRole('teacher')) {
            $teacherBatches = $user->teachingBatches()->pluck('id')->toArray();
            $query->whereIn('id', $teacherBatches);
        }

        $batches = $query->orderBy('name')->get();

        return view('study-materials.create', compact('batches'));
    }

    /**
     * Store a newly created study material
     */
    public function store(Request $request)
    {
        $this->authorize('materials.upload');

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
            $originalFilename = $file->getClientOriginalName();
            
            // Generate versioned filename with batch organization
            $versionedFilename = $material->generateVersionedFilename($originalFilename, $validated['batch_id']);
            
            // Store file with versioned name
            $path = $file->storeAs('study-materials', $versionedFilename, 'public');
            
            $material->file_path = $path;
            $material->file_size = $file->getSize();
            $material->original_filename = $originalFilename;
            $material->version = now()->format('Y-m-d H:i:s');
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
        $this->authorize('materials.view');

        $material->load(['batch', 'teacher']);

        return view('study-materials.show', compact('material'));
    }

    /**
     * Show the form for editing the specified study material
     */
    public function edit(StudyMaterial $material)
    {
        $this->authorize('materials.edit');

        $query = Batch::where('status', 'active');
        
        // Teachers can only edit materials from their assigned batches
        $user = auth()->user();
        if ($user->hasRole('teacher')) {
            $teacherBatches = $user->teachingBatches()->pluck('id')->toArray();
            $query->whereIn('id', $teacherBatches);
        }

        $batches = $query->orderBy('name')->get();

        return view('study-materials.edit', compact('material', 'batches'));
    }

    /**
     * Update the specified study material
     */
    public function update(Request $request, StudyMaterial $material)
    {
        $this->authorize('materials.edit');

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
            $originalFilename = $file->getClientOriginalName();
            
            // Generate versioned filename with batch organization
            $versionedFilename = $material->generateVersionedFilename($originalFilename, $validated['batch_id']);
            
            // Store file with versioned name
            $path = $file->storeAs('study-materials', $versionedFilename, 'public');
            
            $validated['file_path'] = $path;
            $validated['file_size'] = $file->getSize();
            $validated['original_filename'] = $originalFilename;
            $validated['version'] = now()->format('Y-m-d H:i:s');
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
        $this->authorize('materials.delete');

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
        $this->authorize('materials.download');

        if (!$material->file_path) {
            return back()->with('error', 'File not available for download.');
        }

        return Storage::disk('public')->download(
            $material->file_path, 
            $material->original_filename ?: $material->title
        );
    }

    /**
     * View study material file in browser (for supported file types)
     */
    public function view(StudyMaterial $material)
    {
        $this->authorize('materials.view');

        if (!$material->file_path) {
            return back()->with('error', 'File not available for viewing.');
        }

        $filePath = storage_path('app/public/' . $material->file_path);
        
        if (!file_exists($filePath)) {
            return back()->with('error', 'File not found.');
        }

        $mimeType = mime_content_type($filePath);
        $viewableTypes = [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
            'text/plain',
        ];

        if (in_array($mimeType, $viewableTypes)) {
            return response()->file($filePath, [
                'Content-Type' => $mimeType,
                'Content-Disposition' => 'inline; filename="' . ($material->original_filename ?: $material->title) . '"'
            ]);
        }

        // For non-viewable files, redirect to download
        return $this->download($material);
    }

    /**
     * Show version history for a study material
     */
    public function versions(StudyMaterial $material)
    {
        $this->authorize('materials.view');

        $versions = StudyMaterial::where('batch_id', $material->batch_id)
            ->where('title', $material->title)
            ->with(['teacher'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('study-materials.versions', compact('material', 'versions'));
    }

    /**
     * Restore a specific version of study material
     */
    public function restore(StudyMaterial $material, StudyMaterial $version)
    {
        $this->authorize('materials.edit');

        // Validate that the version belongs to the same material
        if ($version->batch_id !== $material->batch_id || $version->title !== $material->title) {
            return back()->with('error', 'Invalid version selected.');
        }

        // Create a new version based on the selected version
        $newMaterial = $material->replicate();
        $newMaterial->file_path = $version->file_path;
        $newMaterial->file_size = $version->file_size;
        $newMaterial->original_filename = $version->original_filename;
        $newMaterial->version = now()->format('Y-m-d H:i:s');
        $newMaterial->teacher_id = auth()->id();
        $newMaterial->save();

        return redirect()->route('study-materials.show', $newMaterial)
            ->with('success', 'Version restored successfully.');
    }
}
