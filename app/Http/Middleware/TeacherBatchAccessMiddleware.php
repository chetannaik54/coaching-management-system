<?php

namespace App\Http\Middleware;

use App\Models\Batch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TeacherBatchAccessMiddleware
{
    /**
     * Handle an incoming request.
     *
     * This middleware ensures that teachers can only access batches they are assigned to.
     * Admins and owners can access all batches within their scope.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Owners and admins have full access
        if ($user->hasAnyRole(['owner', 'admin'])) {
            return $next($request);
        }

        // For teachers, check batch assignment
        if ($user->hasRole('teacher')) {
            $batchId = $request->route('batch') ?? $request->input('batch_id');
            
            if ($batchId) {
                $batch = Batch::find($batchId);
                
                if (!$batch) {
                    return response()->json(['error' => 'Batch not found.'], 404);
                }

                // Check if teacher is assigned to this batch
                if ($batch->teacher_id !== $user->id) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'error' => 'Access denied. You can only access batches assigned to you.'
                        ], 403);
                    }

                    abort(403, 'Access denied. You can only access batches assigned to you.');
                }
            }
        }

        return $next($request);
    }
}