<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use App\Services\DashboardService;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Support\Facades\Auth;

class WarmUpCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:warmup {--branch=} {--role=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Warm up frequently accessed cache data';

    protected CacheService $cacheService;
    // protected DashboardService $dashboardService;

    public function __construct(CacheService $cacheService /* , DashboardService $dashboardService */)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
        // $this->dashboardService = $dashboardService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting cache warmup...');
        
        $branchId = $this->option('branch');
        $role = $this->option('role');
        
        if ($branchId) {
            $this->warmupBranchCache($branchId);
        } elseif ($role) {
            $this->warmupRoleCache($role);
        } else {
            $this->warmupAllCache();
        }
        
        $this->info('Cache warmup completed successfully!');
    }

    /**
     * Warm up cache for a specific branch
     */
    protected function warmupBranchCache(int $branchId): void
    {
        $this->info("Warming up cache for branch ID: {$branchId}");
        
        $branch = Branch::find($branchId);
        if (!$branch) {
            $this->error("Branch with ID {$branchId} not found");
            return;
        }
        
        // Get admin users for this branch
        $adminUsers = User::where('branch_id', $branchId)
                         ->whereHas('roles', function ($query) {
                             $query->where('name', 'admin');
                         })
                         ->get();
        
        foreach ($adminUsers as $user) {
            Auth::login($user);
            $this->dashboardService->getAdminDashboardData();
            Auth::logout();
        }
        
        // Get teacher users for this branch
        $teacherUsers = User::where('branch_id', $branchId)
                           ->whereHas('roles', function ($query) {
                               $query->where('name', 'teacher');
                           })
                           ->get();
        
        foreach ($teacherUsers as $user) {
            Auth::login($user);
            $this->dashboardService->getTeacherDashboardData();
            Auth::logout();
        }
        
        $this->info("Branch {$branchId} cache warmed up");
    }

    /**
     * Warm up cache for a specific role
     */
    protected function warmupRoleCache(string $role): void
    {
        $this->info("Warming up cache for role: {$role}");
        
        $users = User::whereHas('roles', function ($query) use ($role) {
            $query->where('name', $role);
        })->limit(10)->get(); // Limit to prevent overwhelming
        
        foreach ($users as $user) {
            Auth::login($user);
            
            switch ($role) {
                case 'owner':
                    $this->dashboardService->getOwnerDashboardData();
                    break;
                case 'admin':
                    $this->dashboardService->getAdminDashboardData();
                    break;
                case 'teacher':
                    $this->dashboardService->getTeacherDashboardData();
                    break;
                case 'student':
                    $this->dashboardService->getStudentDashboardData();
                    break;
            }
            
            Auth::logout();
        }
        
        $this->info("Role {$role} cache warmed up");
    }

    /**
     * Warm up all frequently accessed cache
     */
    protected function warmupAllCache(): void
    {
        $this->info('Warming up all cache...');
        
        // Warm up owner dashboard
        $owners = User::whereHas('roles', function ($query) {
            $query->where('name', 'owner');
        })->limit(5)->get();
        
        foreach ($owners as $owner) {
            Auth::login($owner);
            $this->dashboardService->getOwnerDashboardData();
            Auth::logout();
        }
        
        // Warm up admin dashboards for each branch
        $branches = Branch::all();
        foreach ($branches as $branch) {
            $this->warmupBranchCache($branch->id);
        }
        
        $this->info('All cache warmed up');
    }
}