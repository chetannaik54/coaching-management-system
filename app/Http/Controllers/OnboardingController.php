<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\User;
use App\Services\ExcelImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class OnboardingController extends Controller
{
    protected $importService;

    public function __construct(ExcelImportService $importService)
    {
        $this->importService = $importService;
        $this->middleware('auth');
        $this->middleware('role:owner|admin');
    }

    /**
     * Show the onboarding wizard
     */
    public function index()
    {
        $user = Auth::user();
        
        // Check if user has completed onboarding
        $onboardingStatus = $this->getOnboardingStatus($user);
        
        return view('onboarding.index', compact('onboardingStatus'));
    }

    /**
     * Show step 1: Branch Configuration
     */
    public function step1()
    {
        $user = Auth::user();
        $branches = Branch::all();
        
        return view('onboarding.step1', compact('branches'));
    }

    /**
     * Process step 1: Branch Configuration
     */
    public function processStep1(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:create_new,configure_existing',
            'branch_name' => 'required_if:action,create_new|string|max:255',
            'branch_address' => 'required_if:action,create_new|string|max:500',
            'branch_phone' => 'required_if:action,create_new|string|max:20',
            'branch_email' => 'required_if:action,create_new|email|max:255',
            'existing_branch_id' => 'required_if:action,configure_existing|exists:branches,id',
        ]);

        try {
            DB::beginTransaction();

            if ($validated['action'] === 'create_new') {
                // Create new branch
                $branch = Branch::create([
                    'name' => $validated['branch_name'],
                    'address' => $validated['branch_address'],
                    'phone' => $validated['branch_phone'],
                    'email' => $validated['branch_email'],
                    'status' => 'active',
                ]);

                // Assign user to the new branch if they don't have one
                $user = Auth::user();
                if (!$user->branch_id) {
                    $user->update(['branch_id' => $branch->id]);
                }

                $message = 'New branch created successfully!';
            } else {
                // Configure existing branch
                $branch = Branch::findOrFail($validated['existing_branch_id']);
                
                // Assign user to the existing branch if they don't have one
                $user = Auth::user();
                if (!$user->branch_id) {
                    $user->update(['branch_id' => $branch->id]);
                }

                $message = 'Branch configuration updated successfully!';
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => $message,
                'branch_id' => $branch->id,
                'next_step' => route('onboarding.step2')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to configure branch: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show step 2: User Setup
     */
    public function step2()
    {
        $user = Auth::user();
        $branch = $user->branch;
        $roles = Role::whereIn('name', ['admin', 'teacher'])->get();
        
        return view('onboarding.step2', compact('branch', 'roles'));
    }

    /**
     * Process step 2: User Setup
     */
    public function processStep2(Request $request)
    {
        $validated = $request->validate([
            'users' => 'array',
            'users.*.name' => 'required|string|max:255',
            'users.*.email' => 'required|email|unique:users,email',
            'users.*.role' => 'required|in:admin,teacher',
            'users.*.phone' => 'nullable|string|max:20',
        ]);

        try {
            DB::beginTransaction();

            $user = Auth::user();
            $createdUsers = [];

            foreach ($validated['users'] ?? [] as $userData) {
                $newUser = User::create([
                    'name' => $userData['name'],
                    'email' => $userData['email'],
                    'phone' => $userData['phone'] ?? null,
                    'password' => Hash::make('password123'), // Default password
                    'branch_id' => $user->branch_id,
                    'email_verified_at' => now(),
                ]);

                $newUser->assignRole($userData['role']);
                $createdUsers[] = $newUser;
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => count($createdUsers) . ' users created successfully!',
                'users_created' => count($createdUsers),
                'next_step' => route('onboarding.step3')
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create users: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show step 3: Data Import
     */
    public function step3()
    {
        $user = Auth::user();
        $branch = $user->branch;
        
        return view('onboarding.step3', compact('branch'));
    }

    /**
     * Process step 3: Data Import
     */
    public function processStep3(Request $request)
    {
        $validated = $request->validate([
            'import_method' => 'required|in:excel,manual,skip',
            'import_types' => 'array',
            'import_types.*' => 'in:students,batches,fees',
        ]);

        try {
            $user = Auth::user();
            $results = [];

            if ($validated['import_method'] === 'excel') {
                // Excel import will be handled by separate AJAX calls
                return response()->json([
                    'success' => true,
                    'message' => 'Ready for Excel import',
                    'import_method' => 'excel',
                    'next_step' => route('onboarding.step4')
                ]);
            } elseif ($validated['import_method'] === 'manual') {
                // Manual setup - create sample data
                $this->createSampleData($user->branch_id);
                
                return response()->json([
                    'success' => true,
                    'message' => 'Sample data created for manual setup',
                    'import_method' => 'manual',
                    'next_step' => route('onboarding.step4')
                ]);
            } else {
                // Skip data import
                return response()->json([
                    'success' => true,
                    'message' => 'Data import skipped',
                    'import_method' => 'skip',
                    'next_step' => route('onboarding.step4')
                ]);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to process data import: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show step 4: Final Configuration
     */
    public function step4()
    {
        $user = Auth::user();
        $branch = $user->branch;
        
        // Get summary of what was set up
        $summary = $this->getSetupSummary($branch);
        
        return view('onboarding.step4', compact('branch', 'summary'));
    }

    /**
     * Complete onboarding
     */
    public function complete(Request $request)
    {
        $validated = $request->validate([
            'notifications_enabled' => 'boolean',
            'email_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
        ]);

        try {
            $user = Auth::user();
            
            // Mark onboarding as complete
            $user->update([
                'onboarding_completed' => true,
                'onboarding_completed_at' => now(),
            ]);

            // Update notification preferences if provided
            if (isset($validated['notifications_enabled'])) {
                // Store notification preferences (you might want to create a separate settings table)
                // For now, we'll just mark onboarding as complete
            }

            return response()->json([
                'success' => true,
                'message' => 'Onboarding completed successfully!',
                'redirect' => route('dashboard')
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to complete onboarding: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get onboarding status for the user
     */
    protected function getOnboardingStatus($user)
    {
        return [
            'step1_complete' => !is_null($user->branch_id),
            'step2_complete' => $user->branch && $user->branch->users()->count() > 1,
            'step3_complete' => $user->branch && (
                $user->branch->students()->count() > 0 || 
                $user->branch->batches()->count() > 0
            ),
            'step4_complete' => $user->onboarding_completed ?? false,
        ];
    }

    /**
     * Create sample data for manual setup
     */
    protected function createSampleData($branchId)
    {
        // This is a placeholder - you might want to create some sample batches or basic structure
        // For now, we'll just ensure the branch is properly set up
        return true;
    }

    /**
     * Get setup summary
     */
    protected function getSetupSummary($branch)
    {
        return [
            'branch_name' => $branch->name,
            'total_users' => $branch->users()->count(),
            'total_students' => $branch->students()->count(),
            'total_batches' => $branch->batches()->count(),
            'total_fees' => $branch->fees()->count(),
        ];
    }

    /**
     * Skip onboarding (for experienced users)
     */
    public function skip()
    {
        $user = Auth::user();
        
        $user->update([
            'onboarding_completed' => true,
            'onboarding_completed_at' => now(),
        ]);

        return redirect()->route('dashboard')
            ->with('success', 'Onboarding skipped. You can access all features from the dashboard.');
    }
}