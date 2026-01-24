<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\StudyMaterial;

class StudyMaterialAccessControl
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        
        // Allow owners and admins full access
        if ($user->hasRole(['owner', 'admin'])) {
            return $next($request);
        }
        
        // Get the study material from route parameter
        $materialId = $request->route('material') ?? $request->route('study_material');
        
        if ($materialId instanceof StudyMaterial) {
            $material = $materialId;
        } elseif ($materialId) {
            $material = StudyMaterial::find($materialId);
        } else {
            // If no specific material, allow access (will be handled by controller authorization)
            return $next($request);
        }
        
        if (!$material) {
            abort(404);
        }
        
        // Teachers can only access materials from their assigned batches
        if ($user->hasRole('teacher')) {
            $teacherBatches = $user->teachingBatches()->pluck('id')->toArray();
            
            if (!in_array($material->batch_id, $teacherBatches)) {
                abort(403, 'You can only access materials from your assigned batches.');
            }
        }
        
        // Students can only access materials from their enrolled batches
        if ($user->hasRole('student')) {
            $student = $user->student;
            
            if (!$student) {
                abort(403, 'Student profile not found.');
            }
            
            $studentBatches = $student->enrollments()->pluck('batch_id')->toArray();
            
            if (!in_array($material->batch_id, $studentBatches)) {
                abort(403, 'You can only access materials from your enrolled batches.');
            }
            
            // Students can only view and download, not create/edit/delete
            $allowedActions = ['show', 'download', 'view'];
            $currentAction = $request->route()->getActionMethod();
            
            if (!in_array($currentAction, $allowedActions)) {
                abort(403, 'Students can only view and download study materials.');
            }
        }
        
        return $next($request);
    }
}