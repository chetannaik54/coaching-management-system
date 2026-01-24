<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Repositories\AttendanceThresholdRepository;
use App\Models\AttendanceThreshold;
use App\Models\User;
use App\Models\Batch;
use App\Models\Branch;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

class AttendanceThresholdRepositoryTest extends TestCase
{
    use RefreshDatabase;

    protected AttendanceThresholdRepository $repository;
    protected User $admin;
    protected User $owner;
    protected Branch $branch;
    protected Batch $batch;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create roles
        Role::create(['name' => 'admin']);
        Role::create(['name' => 'owner']);
        Role::create(['name' => 'teacher']);
        Role::create(['name' => 'student']);

        $this->repository = new AttendanceThresholdRepository(new AttendanceThreshold());
        
        // Create test data
        $this->branch = Branch::factory()->create();
        $this->admin = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->admin->assignRole('admin');
        
        $this->owner = User::factory()->create(['branch_id' => $this->branch->id]);
        $this->owner->assignRole('owner');
        
        $this->batch = Batch::factory()->create(['branch_id' => $this->branch->id]);
    }

    public function test_can_create_global_threshold()
    {
        $threshold = $this->repository->createOrUpdateThreshold(
            null, // batch_id (null for global)
            10,   // threshold count
            $this->admin->id, // created_by
            true  // alert_enabled
        );

        $this->assertInstanceOf(AttendanceThreshold::class, $threshold);
        $this->assertNull($threshold->batch_id);
        $this->assertEquals(10, $threshold->threshold_count);
        $this->assertEquals($this->admin->id, $threshold->user_id);
        $this->assertEquals($this->admin->id, $threshold->created_by);
        $this->assertTrue($threshold->alert_enabled);
    }

    public function test_can_create_batch_specific_threshold()
    {
        $threshold = $this->repository->createOrUpdateThreshold(
            $this->batch->id, // batch_id
            8,                // threshold count
            $this->admin->id, // created_by
            true              // alert_enabled
        );

        $this->assertInstanceOf(AttendanceThreshold::class, $threshold);
        $this->assertEquals($this->batch->id, $threshold->batch_id);
        $this->assertEquals(8, $threshold->threshold_count);
        $this->assertEquals($this->admin->id, $threshold->user_id);
        $this->assertEquals($this->admin->id, $threshold->created_by);
        $this->assertTrue($threshold->alert_enabled);
    }

    public function test_can_update_existing_threshold()
    {
        // Create initial threshold
        $threshold = $this->repository->createOrUpdateThreshold(
            null,
            5,
            $this->admin->id
        );

        $initialId = $threshold->id;

        // Update the same threshold
        $updatedThreshold = $this->repository->createOrUpdateThreshold(
            null,
            15,
            $this->admin->id,
            false
        );

        $this->assertEquals($initialId, $updatedThreshold->id);
        $this->assertEquals(15, $updatedThreshold->threshold_count);
        $this->assertFalse($updatedThreshold->alert_enabled);
    }

    public function test_can_get_global_threshold()
    {
        // Create a global threshold
        $this->repository->createOrUpdateThreshold(null, 7, $this->admin->id);

        $threshold = $this->repository->getThreshold(null, $this->admin->id);

        $this->assertInstanceOf(AttendanceThreshold::class, $threshold);
        $this->assertNull($threshold->batch_id);
        $this->assertEquals(7, $threshold->threshold_count);
    }

    public function test_can_get_batch_specific_threshold()
    {
        // Create a batch-specific threshold
        $this->repository->createOrUpdateThreshold($this->batch->id, 12, $this->admin->id);

        $threshold = $this->repository->getThreshold($this->batch->id, $this->admin->id);

        $this->assertInstanceOf(AttendanceThreshold::class, $threshold);
        $this->assertEquals($this->batch->id, $threshold->batch_id);
        $this->assertEquals(12, $threshold->threshold_count);
    }

    public function test_batch_specific_threshold_takes_precedence_over_global()
    {
        // Create global threshold
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        
        // Create batch-specific threshold
        $this->repository->createOrUpdateThreshold($this->batch->id, 10, $this->admin->id);

        // When requesting batch-specific, should get batch-specific threshold
        $threshold = $this->repository->getThreshold($this->batch->id, $this->admin->id);

        $this->assertEquals($this->batch->id, $threshold->batch_id);
        $this->assertEquals(10, $threshold->threshold_count);
    }

    public function test_falls_back_to_global_when_no_batch_specific_threshold()
    {
        // Create only global threshold
        $this->repository->createOrUpdateThreshold(null, 6, $this->admin->id);

        // Request batch-specific threshold should fall back to global
        $threshold = $this->repository->getThreshold($this->batch->id, $this->admin->id);

        $this->assertNull($threshold->batch_id);
        $this->assertEquals(6, $threshold->threshold_count);
    }

    public function test_can_get_effective_threshold()
    {
        // Create global threshold
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        
        // Create batch-specific threshold
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);

        // Should get batch-specific threshold
        $threshold = $this->repository->getEffectiveThreshold($this->admin->id, $this->batch->id);
        $this->assertEquals(8, $threshold->threshold_count);

        // Should get global threshold when no batch specified
        $threshold = $this->repository->getEffectiveThreshold($this->admin->id, null);
        $this->assertEquals(5, $threshold->threshold_count);
    }

    public function test_can_get_all_thresholds_for_user()
    {
        // Create multiple thresholds for the user
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);

        $thresholds = $this->repository->getThresholdsForUser($this->admin->id);

        $this->assertEquals(2, $thresholds->count());
        $this->assertTrue($thresholds->contains('threshold_count', 5));
        $this->assertTrue($thresholds->contains('threshold_count', 8));
    }

    public function test_can_get_global_thresholds()
    {
        // Create global and batch-specific thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);
        $this->repository->createOrUpdateThreshold(null, 6, $this->owner->id);

        $globalThresholds = $this->repository->getGlobalThresholds();

        $this->assertEquals(2, $globalThresholds->count());
        $globalThresholds->each(function ($threshold) {
            $this->assertNull($threshold->batch_id);
        });
    }

    public function test_can_get_batch_specific_thresholds()
    {
        $batch2 = Batch::factory()->create(['branch_id' => $this->branch->id]);
        
        // Create batch-specific and global thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);
        $this->repository->createOrUpdateThreshold($batch2->id, 10, $this->admin->id);

        $batchThresholds = $this->repository->getBatchThresholds();

        $this->assertEquals(2, $batchThresholds->count());
        $batchThresholds->each(function ($threshold) {
            $this->assertNotNull($threshold->batch_id);
        });
    }

    public function test_can_get_batch_thresholds_for_specific_batch()
    {
        $batch2 = Batch::factory()->create(['branch_id' => $this->branch->id]);
        
        // Create thresholds for different batches
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);
        $this->repository->createOrUpdateThreshold($batch2->id, 10, $this->admin->id);

        $specificBatchThresholds = $this->repository->getBatchThresholds($this->batch->id);

        $this->assertEquals(1, $specificBatchThresholds->count());
        $this->assertEquals($this->batch->id, $specificBatchThresholds->first()->batch_id);
        $this->assertEquals(8, $specificBatchThresholds->first()->threshold_count);
    }

    public function test_can_delete_global_threshold()
    {
        // Create global threshold
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);

        $result = $this->repository->deleteThreshold(null, $this->admin->id);

        $this->assertTrue($result);
        $this->assertNull($this->repository->getThreshold(null, $this->admin->id));
    }

    public function test_can_delete_batch_specific_threshold()
    {
        // Create batch-specific threshold
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);

        $result = $this->repository->deleteThreshold($this->batch->id, $this->admin->id);

        $this->assertTrue($result);
        $this->assertNull($this->repository->getThreshold($this->batch->id, $this->admin->id));
    }

    public function test_can_toggle_alerts()
    {
        // Create threshold with alerts enabled
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id, true);

        // Disable alerts
        $result = $this->repository->toggleAlerts(null, false, $this->admin->id);
        $this->assertTrue($result);

        $threshold = $this->repository->getThresholdIncludingDisabled(null, $this->admin->id);
        $this->assertFalse($threshold->alert_enabled);

        // Enable alerts
        $result = $this->repository->toggleAlerts(null, true, $this->admin->id);
        $this->assertTrue($result);

        $threshold = $this->repository->getThresholdIncludingDisabled(null, $this->admin->id);
        $this->assertTrue($threshold->alert_enabled);
    }

    public function test_can_get_active_thresholds()
    {
        // Create enabled and disabled thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id, true);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id, false);
        $this->repository->createOrUpdateThreshold(null, 6, $this->owner->id, true);

        $activeThresholds = $this->repository->getActiveThresholds();

        $this->assertEquals(2, $activeThresholds->count());
        $activeThresholds->each(function ($threshold) {
            $this->assertTrue($threshold->alert_enabled);
        });
    }

    public function test_can_get_default_threshold_value()
    {
        // Test default when no thresholds exist
        $defaultThreshold = $this->repository->getDefaultThreshold();
        $this->assertEquals(5, $defaultThreshold);

        // Create global threshold and test it becomes the default
        $this->repository->createOrUpdateThreshold(null, 12, $this->admin->id);
        $defaultThreshold = $this->repository->getDefaultThreshold();
        $this->assertEquals(12, $defaultThreshold);
    }

    public function test_handles_missing_user_gracefully()
    {
        // Test getting threshold without user should use admin/owner
        $this->repository->createOrUpdateThreshold(null, 7, $this->admin->id);

        $threshold = $this->repository->getThreshold(null, null);
        $this->assertInstanceOf(AttendanceThreshold::class, $threshold);
        $this->assertEquals(7, $threshold->threshold_count);
    }

    public function test_returns_null_when_no_admin_user_exists()
    {
        // Remove all admin/owner users
        User::whereHas('roles', function ($query) {
            $query->whereIn('name', ['admin', 'owner']);
        })->delete();

        $threshold = $this->repository->getThreshold(null, null);
        $this->assertNull($threshold);
    }

    public function test_repository_extends_base_repository()
    {
        $this->assertInstanceOf(\App\Repositories\BaseRepository::class, $this->repository);
    }

    public function test_can_use_base_repository_methods()
    {
        // Create a threshold using the repository
        $threshold = $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);

        // Test base repository methods
        $found = $this->repository->find($threshold->id);
        $this->assertInstanceOf(AttendanceThreshold::class, $found);
        $this->assertEquals($threshold->id, $found->id);

        $all = $this->repository->all();
        $this->assertGreaterThan(0, $all->count());

        $count = $this->repository->count();
        $this->assertGreaterThan(0, $count);
    }

    public function test_can_get_thresholds_with_users()
    {
        // Create thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);

        $thresholds = $this->repository->getThresholdsWithUsers();

        $this->assertEquals(2, $thresholds->count());
        $thresholds->each(function ($threshold) {
            $this->assertNotNull($threshold->user);
            $this->assertNotNull($threshold->creator);
        });
    }

    public function test_can_get_thresholds_with_users_for_specific_batch()
    {
        // Create thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id);

        $thresholds = $this->repository->getThresholdsWithUsers($this->batch->id);

        $this->assertEquals(1, $thresholds->count());
        $this->assertEquals($this->batch->id, $thresholds->first()->batch_id);
        $this->assertNotNull($thresholds->first()->batch);
    }

    public function test_can_get_threshold_statistics()
    {
        // Create various thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id, true);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id, false);
        $this->repository->createOrUpdateThreshold(null, 6, $this->owner->id, true);

        $stats = $this->repository->getThresholdStats();

        $this->assertEquals(3, $stats['total_thresholds']);
        $this->assertEquals(2, $stats['enabled_thresholds']);
        $this->assertEquals(1, $stats['disabled_thresholds']);
        $this->assertEquals(2, $stats['global_thresholds']);
        $this->assertEquals(1, $stats['batch_specific_thresholds']);
        $this->assertEquals(66.67, $stats['enabled_percentage']);
    }

    public function test_can_bulk_update_batch_thresholds()
    {
        $batch2 = Batch::factory()->create(['branch_id' => $this->branch->id]);
        
        $batchThresholds = [
            $this->batch->id => 10,
            $batch2->id => 12,
        ];

        $results = $this->repository->bulkUpdateBatchThresholds($batchThresholds, $this->admin->id);

        $this->assertCount(2, $results);
        $this->assertTrue($results[$this->batch->id]['success']);
        $this->assertTrue($results[$batch2->id]['success']);
        $this->assertInstanceOf(AttendanceThreshold::class, $results[$this->batch->id]['threshold']);
        $this->assertEquals(10, $results[$this->batch->id]['threshold']->threshold_count);
    }

    public function test_can_get_thresholds_needing_attention()
    {
        // Create enabled and disabled thresholds
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id, true);
        $this->repository->createOrUpdateThreshold($this->batch->id, 8, $this->admin->id, false);

        $needingAttention = $this->repository->getThresholdsNeedingAttention();

        $this->assertEquals(1, $needingAttention->count());
        $this->assertFalse($needingAttention->first()->alert_enabled);
    }

    public function test_can_search_thresholds_by_criteria()
    {
        // Create test data
        $this->repository->createOrUpdateThreshold(null, 5, $this->admin->id, true);
        $this->repository->createOrUpdateThreshold($this->batch->id, 10, $this->admin->id, false);
        $this->repository->createOrUpdateThreshold(null, 15, $this->owner->id, true);

        // Search by user
        $results = $this->repository->searchThresholds(['user_id' => $this->admin->id]);
        $this->assertEquals(2, $results->count());

        // Search by threshold range
        $results = $this->repository->searchThresholds(['threshold_min' => 10]);
        $this->assertEquals(2, $results->count());

        // Search by alert enabled
        $results = $this->repository->searchThresholds(['alert_enabled' => true]);
        $this->assertEquals(2, $results->count());

        // Search by batch
        $results = $this->repository->searchThresholds(['batch_id' => $this->batch->id]);
        $this->assertEquals(1, $results->count());
    }
}