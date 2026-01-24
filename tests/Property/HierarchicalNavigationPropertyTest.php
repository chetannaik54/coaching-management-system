<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\Branch;
use App\Models\Batch;
use App\Models\User;
use App\Services\HierarchicalNavigationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Eris\TestTrait;

/**
 * Property tests for hierarchical navigation in education dashboard enhancements.
 * 
 * Feature: education-dashboard-enhancements
 * Property 7: Hierarchical Filtering
 * 
 * Validates: Requirements 5.2, 5.3, 5.5
 */
class HierarchicalNavigationPropertyTest extends TestCase
{
    use RefreshDatabase, TestTrait;

    protected $navigationService;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->navigationService = app(HierarchicalNavigationService::class);
        $this->seed();
    }

    /**
     * Property 7: Hierarchical Filtering
     * 
     * For any section with filtering capabilities, branch-level and batch-level 
     * filters should work correctly within the hierarchical context.
     */
    public function testHierarchicalFiltering()
    {
        $this->forAll(
            $this->choose(2, 5), // Number of branches
            $this->choose(2, 5)  // Number of batches per branch
        )->then(function ($branchCount, $batchCount) {
            // Create test data structure
            $branches = Branch::factory($branchCount)->create();
            $owner = User::factory()->create();
            $owner->assignRole('owner');
            
            $allBatches = collect();
            
            foreach ($branches as $branch) {
                $batches = Batch::factory($batchCount)->create(['branch_id' => $branch->id]);
                $allBatches = $allBatches->merge($batches);
            }

            // Authenticate as owner to test full functionality
            Auth::login($owner);

            // Test 1: Branch-level filtering
            foreach ($branches as $branch) {
                $this->navigationService->setCurrentBranch($branch->id);
                
                // Verify branch context is set correctly
                $context = $this->navigationService->getCurrentContext();
                $this->assertEquals($branch->id, $context['branch_id']);
                $this->assertNotNull($context['branch']);
                $this->assertEquals($branch->name, $context['branch']->name);
                
                // Verify available batches are filtered by branch
                $availableBatches = $context['available_batches'];
                foreach ($availableBatches as $batch) {
                    $this->assertEquals($branch->id, $batch->branch_id, 
                        "All available batches should belong to the selected branch");
                }
                
                // Test hierarchical query filtering
                $query = Batch::query();
                $this->navigationService->applyHierarchicalFilters($query);
                $filteredBatches = $query->get();
                
                foreach ($filteredBatches as $batch) {
                    $this->assertEquals($branch->id, $batch->branch_id,
                        "Hierarchical filtering should only return batches from selected branch");
                }
            }

            // Test 2: Batch-level filtering within branch context
            foreach ($branches as $branch) {
                $branchBatches = $allBatches->where('branch_id', $branch->id);
                
                foreach ($branchBatches as $batch) {
                    $this->navigationService->setCurrentBatch($batch->id);
                    
                    // Verify batch context is set correctly
                    $context = $this->navigationService->getCurrentContext();
                    $this->assertEquals($branch->id, $context['branch_id']);
                    $this->assertEquals($batch->id, $context['batch_id']);
                    $this->assertNotNull($context['batch']);
                    $this->assertEquals($batch->name, $context['batch']->name);
                    
                    // Verify branch context is maintained
                    $this->assertEquals($branch->id, $context['branch']->id,
                        "Branch context should be maintained when batch is selected");
                }
            }

            // Test 3: Navigation state consistency
            $this->assertNavigationStateConsistency($branches, $allBatches);
            
            // Test 4: Access control filtering
            $this->assertAccessControlFiltering($branches);
        });
    }

    /**
     * Test navigation state consistency across operations
     */
    private function assertNavigationStateConsistency($branches, $allBatches)
    {
        foreach ($branches as $branch) {
            // Set branch and verify state
            $this->navigationService->setCurrentBranch($branch->id);
            $this->assertEquals($branch->id, $this->navigationService->getCurrentBranchId());
            
            // Batch should be cleared when branch changes
            $this->assertNull($this->navigationService->getCurrentBatchId());
            
            $branchBatches = $allBatches->where('branch_id', $branch->id);
            
            foreach ($branchBatches as $batch) {
                // Set batch and verify state
                $this->navigationService->setCurrentBatch($batch->id);
                $this->assertEquals($batch->id, $this->navigationService->getCurrentBatchId());
                
                // Branch should remain the same
                $this->assertEquals($branch->id, $this->navigationService->getCurrentBranchId());
                
                // Navigation state should be consistent
                $navigationState = $this->navigationService->getNavigationState();
                $this->assertEquals($branch->id, $navigationState['current_branch_id']);
                $this->assertEquals($batch->id, $navigationState['current_batch_id']);
                
                // Available batches should all belong to current branch
                foreach ($navigationState['batches'] as $availableBatch) {
                    $this->assertEquals($branch->id, 
                        Batch::find($availableBatch['id'])->branch_id,
                        "All available batches should belong to current branch");
                }
            }
        }
    }

    /**
     * Test access control filtering for different user roles
     */
    private function assertAccessControlFiltering($branches)
    {
        // Test owner access (should see all branches)
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Auth::login($owner);
        
        $ownerBranches = $this->navigationService->getBranches();
        $this->assertEquals($branches->count(), $ownerBranches->count(),
            "Owner should have access to all branches");
        
        // Test branch-specific user access
        foreach ($branches as $branch) {
            $branchUser = User::factory()->create(['branch_id' => $branch->id]);
            $branchUser->assignRole('admin'); // or any non-owner role
            Auth::login($branchUser);
            
            $userBranches = $this->navigationService->getBranches();
            $this->assertEquals(1, $userBranches->count(),
                "Branch user should only see their assigned branch");
            $this->assertEquals($branch->id, $userBranches->first()->id,
                "Branch user should see their correct branch");
            
            // Test branch access validation
            $this->assertTrue($this->navigationService->canAccessBranch($branch->id),
                "User should be able to access their assigned branch");
            
            // Test access to other branches
            $otherBranches = $branches->where('id', '!=', $branch->id);
            foreach ($otherBranches as $otherBranch) {
                $this->assertFalse($this->navigationService->canAccessBranch($otherBranch->id),
                    "User should not be able to access other branches");
            }
        }
    }

    /**
     * Test hierarchical data filtering with various models
     */
    public function testHierarchicalDataFiltering()
    {
        $this->forAll(
            $this->choose(2, 4)
        )->then(function ($branchCount) {
            $branches = Branch::factory($branchCount)->create();
            $owner = User::factory()->create();
            $owner->assignRole('owner');
            Auth::login($owner);
            
            foreach ($branches as $branch) {
                $batches = Batch::factory(3)->create(['branch_id' => $branch->id]);
                
                // Test filtering with branch context
                $this->navigationService->setCurrentBranch($branch->id);
                
                $filteredData = $this->navigationService->getFilteredData(Batch::class);
                foreach ($filteredData as $batch) {
                    $this->assertEquals($branch->id, $batch->branch_id,
                        "Filtered data should only include items from selected branch");
                }
                
                // Test filtering with batch context
                foreach ($batches as $batch) {
                    $this->navigationService->setCurrentBatch($batch->id);
                    
                    $batchFilteredData = $this->navigationService->getFilteredData(Batch::class);
                    $this->assertEquals(1, $batchFilteredData->count(),
                        "Batch filtering should return only the selected batch");
                    $this->assertEquals($batch->id, $batchFilteredData->first()->id,
                        "Filtered batch should be the selected batch");
                }
            }
        });
    }

    /**
     * Test navigation context validation and error handling
     */
    public function testNavigationContextValidation()
    {
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Auth::login($owner);
        
        // Test valid branch selection
        $this->navigationService->setCurrentBranch($branch->id);
        $this->assertEquals($branch->id, $this->navigationService->getCurrentBranchId());
        
        // Test valid batch selection
        $this->navigationService->setCurrentBatch($batch->id);
        $this->assertEquals($batch->id, $this->navigationService->getCurrentBatchId());
        
        // Test invalid branch selection
        $this->expectException(\InvalidArgumentException::class);
        $this->navigationService->setCurrentBranch(99999);
    }

    /**
     * Test navigation state persistence across requests
     */
    public function testNavigationStatePersistence()
    {
        $branch = Branch::factory()->create();
        $batch = Batch::factory()->create(['branch_id' => $branch->id]);
        
        $owner = User::factory()->create();
        $owner->assignRole('owner');
        Auth::login($owner);
        
        // Set navigation state
        $this->navigationService->setCurrentBranch($branch->id);
        $this->navigationService->setCurrentBatch($batch->id);
        
        // Verify state is persisted in session
        $this->assertEquals($branch->id, Session::get('hierarchical_nav.current_branch'));
        $this->assertEquals($batch->id, Session::get('hierarchical_nav.current_batch'));
        
        // Create new service instance to simulate new request
        $newNavigationService = app(HierarchicalNavigationService::class);
        
        // Verify state is restored
        $this->assertEquals($branch->id, $newNavigationService->getCurrentBranchId());
        $this->assertEquals($batch->id, $newNavigationService->getCurrentBatchId());
        
        // Test context clearing
        $newNavigationService->clearContext();
        $this->assertNull($newNavigationService->getCurrentBranchId());
        $this->assertNull($newNavigationService->getCurrentBatchId());
    }
}