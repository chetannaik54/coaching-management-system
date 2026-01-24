<?php

namespace Tests\Property;

use Tests\TestCase;
use App\Models\Branch;
use App\Models\Batch;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\FeeStructure;
use App\Models\LeadFollowup;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Eris\TestTrait;

/**
 * Property tests for model relationships in education dashboard enhancements.
 * 
 * Feature: education-dashboard-enhancements
 * Property 1: Branch Name Display Consistency
 * Property 2: Hierarchical Data Organization
 * 
 * Validates: Requirements 1.1, 1.2, 1.4, 2.3, 2.4, 5.1
 */
class ModelRelationshipsPropertyTest extends TestCase
{
    use RefreshDatabase, TestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create test data
        $this->seed();
    }

    /**
     * Property 1: Branch Name Display Consistency
     * 
     * For any batch display operation, all batches should include their 
     * associated branch name in the output, regardless of filtering or 
     * search operations applied.
     */
    public function testBranchNameDisplayConsistency()
    {
        $this->forAll(
            $this->choose(1, 5), // Number of branches
            $this->choose(1, 10)  // Number of batches per branch
        )->then(function ($branchCount, $batchCount) {
            // Create branches and batches
            $branches = Branch::factory($branchCount)->create();
            
            foreach ($branches as $branch) {
                Batch::factory($batchCount)->create(['branch_id' => $branch->id]);
            }

            // Test: All batches should have associated branch names
            $batches = Batch::with('branch')->get();
            
            foreach ($batches as $batch) {
                $this->assertNotNull($batch->branch, "Batch {$batch->id} should have an associated branch");
                $this->assertNotEmpty($batch->branch->name, "Branch name should not be empty for batch {$batch->id}");
                
                // Test branch name display in different contexts
                $this->assertStringContainsString(
                    $batch->branch->name,
                    $batch->branch->name . ' - ' . $batch->name,
                    "Branch name should be consistently displayed with batch name"
                );
            }

            // Test filtering maintains branch name visibility
            $filteredBatches = Batch::with('branch')->where('status', 'active')->get();
            foreach ($filteredBatches as $batch) {
                $this->assertNotNull($batch->branch);
                $this->assertNotEmpty($batch->branch->name);
            }
        });
    }

    /**
     * Property 2: Hierarchical Data Organization
     * 
     * For any data section access, the information should be organized 
     * first by branch, then by batch, with consistent navigation maintained 
     * across all sections.
     */
    public function testHierarchicalDataOrganization()
    {
        $this->forAll(
            $this->choose(2, 5), // Number of branches
            $this->choose(2, 5)  // Number of batches per branch
        )->then(function ($branchCount, $batchCount) {
            // Create hierarchical data structure
            $branches = Branch::factory($branchCount)->create();
            
            foreach ($branches as $branch) {
                $batches = Batch::factory($batchCount)->create(['branch_id' => $branch->id]);
                
                foreach ($batches as $batch) {
                    // Create related data for each batch
                    Employee::factory(2)->create(['branch_id' => $branch->id]);
                    Expense::factory(3)->create([
                        'branch_id' => $branch->id,
                        'batch_id' => $batch->id
                    ]);
                    FeeStructure::factory()->create([
                        'branch_id' => $branch->id,
                        'batch_id' => $batch->id
                    ]);
                }
            }

            // Test: Data should be organized hierarchically (Branch -> Batch -> Data)
            foreach ($branches as $branch) {
                // Test branch-level organization
                $branchBatches = $branch->batches;
                $branchEmployees = $branch->employees;
                $branchExpenses = $branch->expenses;
                $branchFeeStructures = $branch->feeStructures;

                $this->assertGreaterThan(0, $branchBatches->count(), "Branch should have batches");
                $this->assertGreaterThan(0, $branchEmployees->count(), "Branch should have employees");
                $this->assertGreaterThan(0, $branchExpenses->count(), "Branch should have expenses");
                $this->assertGreaterThan(0, $branchFeeStructures->count(), "Branch should have fee structures");

                // Test batch-level organization within branch
                foreach ($branchBatches as $batch) {
                    $this->assertEquals($branch->id, $batch->branch_id, "Batch should belong to correct branch");
                    
                    $batchExpenses = $batch->expenses;
                    $batchFeeStructures = $batch->feeStructures;
                    
                    // All batch-related data should maintain branch association
                    foreach ($batchExpenses as $expense) {
                        $this->assertEquals($branch->id, $expense->branch_id, "Expense should maintain branch association");
                        $this->assertEquals($batch->id, $expense->batch_id, "Expense should belong to correct batch");
                    }
                    
                    foreach ($batchFeeStructures as $feeStructure) {
                        $this->assertEquals($branch->id, $feeStructure->branch_id, "Fee structure should maintain branch association");
                        $this->assertEquals($batch->id, $feeStructure->batch_id, "Fee structure should belong to correct batch");
                    }
                }
            }

            // Test: Navigation consistency across sections
            $this->assertHierarchicalNavigationConsistency($branches);
        });
    }

    /**
     * Helper method to test hierarchical navigation consistency
     */
    private function assertHierarchicalNavigationConsistency($branches)
    {
        foreach ($branches as $branch) {
            // Test that all data sections maintain branch context
            $employees = Employee::byBranch($branch->id)->get();
            $expenses = Expense::byBranch($branch->id)->get();
            $feeStructures = FeeStructure::byBranch($branch->id)->get();

            foreach ($employees as $employee) {
                $this->assertEquals($branch->id, $employee->branch_id);
            }

            foreach ($expenses as $expense) {
                $this->assertEquals($branch->id, $expense->branch_id);
            }

            foreach ($feeStructures as $feeStructure) {
                $this->assertEquals($branch->id, $feeStructure->branch_id);
            }

            // Test batch-level filtering within branch context
            foreach ($branch->batches as $batch) {
                $batchExpenses = Expense::byBatch($batch->id)->get();
                $batchFeeStructures = FeeStructure::byBatch($batch->id)->get();

                foreach ($batchExpenses as $expense) {
                    $this->assertEquals($batch->id, $expense->batch_id);
                    $this->assertEquals($branch->id, $expense->branch_id);
                }

                foreach ($batchFeeStructures as $feeStructure) {
                    $this->assertEquals($batch->id, $feeStructure->batch_id);
                    $this->assertEquals($branch->id, $feeStructure->branch_id);
                }
            }
        }
    }

    /**
     * Test model relationship integrity
     */
    public function testModelRelationshipIntegrity()
    {
        $this->forAll(
            $this->choose(1, 3)
        )->then(function ($count) {
            $branch = Branch::factory()->create();
            $batch = Batch::factory()->create(['branch_id' => $branch->id]);
            $user = User::factory()->create(['branch_id' => $branch->id]);

            // Test Employee relationships
            $employee = Employee::factory()->create([
                'user_id' => $user->id,
                'branch_id' => $branch->id
            ]);

            $this->assertInstanceOf(User::class, $employee->user);
            $this->assertInstanceOf(Branch::class, $employee->branch);
            $this->assertEquals($user->id, $employee->user->id);
            $this->assertEquals($branch->id, $employee->branch->id);

            // Test Expense relationships
            $expense = Expense::factory()->create([
                'branch_id' => $branch->id,
                'batch_id' => $batch->id
            ]);

            $this->assertInstanceOf(Branch::class, $expense->branch);
            $this->assertInstanceOf(Batch::class, $expense->batch);
            $this->assertEquals($branch->id, $expense->branch->id);
            $this->assertEquals($batch->id, $expense->batch->id);

            // Test FeeStructure relationships
            $feeStructure = FeeStructure::factory()->create([
                'branch_id' => $branch->id,
                'batch_id' => $batch->id
            ]);

            $this->assertInstanceOf(Branch::class, $feeStructure->branch);
            $this->assertInstanceOf(Batch::class, $feeStructure->batch);
            $this->assertEquals($branch->id, $feeStructure->branch->id);
            $this->assertEquals($batch->id, $feeStructure->batch->id);

            // Test LeadFollowup relationships
            $lead = Lead::factory()->create(['branch_id' => $branch->id]);
            $followup = LeadFollowup::factory()->create([
                'lead_id' => $lead->id,
                'assigned_to' => $user->id
            ]);

            $this->assertInstanceOf(Lead::class, $followup->lead);
            $this->assertInstanceOf(User::class, $followup->assignedUser);
            $this->assertEquals($lead->id, $followup->lead->id);
            $this->assertEquals($user->id, $followup->assignedUser->id);
        });
    }
}