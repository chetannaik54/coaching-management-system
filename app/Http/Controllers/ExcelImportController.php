<?php

namespace App\Http\Controllers;

use App\Services\ExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Response;

class ExcelImportController extends Controller
{
    protected $importService;

    public function __construct(ExcelImportService $importService)
    {
        $this->importService = $importService;
        $this->middleware('auth');
        $this->middleware('role:admin|owner');
    }

    /**
     * Show the import interface
     */
    public function index()
    {
        $user = Auth::user();
        $branchId = $user->hasRole('owner') ? null : $user->branch_id;
        
        return view('admin.imports.index', compact('branchId'));
    }

    /**
     * Preview uploaded file
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240', // 10MB
            'import_type' => 'required|in:students,batches,fees,fee_records'
        ]);

        try {
            $preview = $this->importService->previewFile($request->file('file'));
            $requiredHeaders = $this->importService->getRequiredHeaders(
                $request->import_type,
                $this->getBranchId()
            );

            return response()->json([
                'success' => $preview['success'],
                'preview' => $preview,
                'required_headers' => $requiredHeaders,
                'import_type' => $request->import_type
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to preview file: ' . $e->getMessage()
            ], 400);
        }
    }

    /**
     * Import students
     */
    public function importStudents(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240'
        ]);

        try {
            $result = $this->importService->importStudents(
                $request->file('file'),
                $this->getBranchId()
            );

            if ($result['success']) {
                return response()->json($result);
            } else {
                return response()->json($result, 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Import batches
     */
    public function importBatches(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240'
        ]);

        try {
            $result = $this->importService->importBatches(
                $request->file('file'),
                $this->getBranchId()
            );

            if ($result['success']) {
                return response()->json($result);
            } else {
                return response()->json($result, 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Import fees
     */
    public function importFees(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'import_type' => 'required|in:fees,fee_records'
        ]);

        try {
            $result = $this->importService->importFees(
                $request->file('file'),
                $this->getBranchId(),
                $request->import_type
            );

            if ($result['success']) {
                return response()->json($result);
            } else {
                return response()->json($result, 400);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Import failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Download sample file
     */
    public function downloadSample(Request $request)
    {
        $request->validate([
            'type' => 'required|in:students,batches,fees,fee_records'
        ]);

        try {
            $filePath = $this->importService->generateSampleFile(
                $request->type,
                $this->getBranchId()
            );

            $filename = 'sample_' . $request->type . '_import.xlsx';

            return Response::download($filePath, $filename)->deleteFileAfterSend(true);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate sample file: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get required headers for import type
     */
    public function getHeaders(Request $request)
    {
        $request->validate([
            'type' => 'required|in:students,batches,fees,fee_records'
        ]);

        try {
            $headers = $this->importService->getRequiredHeaders(
                $request->type,
                $this->getBranchId()
            );

            return response()->json([
                'success' => true,
                'headers' => $headers
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to get headers: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current user's branch ID
     */
    protected function getBranchId(): int
    {
        $user = Auth::user();
        
        if ($user->hasRole('owner')) {
            // For owners, we might need to handle branch selection differently
            // For now, we'll use the first branch or require branch selection
            return $user->branch_id ?? 1; // Fallback to branch 1
        }
        
        return $user->branch_id;
    }

    /**
     * Clean up temporary files (can be called via cron)
     */
    public function cleanup()
    {
        try {
            $this->importService->cleanupTempFiles();
            
            return response()->json([
                'success' => true,
                'message' => 'Temporary files cleaned up successfully'
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Cleanup failed: ' . $e->getMessage()
            ], 500);
        }
    }
}