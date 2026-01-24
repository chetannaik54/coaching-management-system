# AttendanceThresholdRepository Documentation

## Overview

The `AttendanceThresholdRepository` provides comprehensive data access methods for managing attendance thresholds in the education management system. It supports both global and batch-specific threshold configurations with full CRUD operations.

## Key Features

### Core CRUD Operations
- **Create/Update**: `createOrUpdateThreshold()` - Creates or updates thresholds with upsert functionality
- **Read**: Multiple methods for retrieving thresholds with various filters
- **Delete**: `deleteThreshold()` - Removes thresholds by batch/user combination
- **Toggle**: `toggleAlerts()` - Enable/disable threshold alerts

### Threshold Retrieval Methods

#### Basic Retrieval
- `getThreshold($batchId, $userId)` - Gets enabled thresholds with fallback logic
- `getThresholdIncludingDisabled($batchId, $userId)` - Gets thresholds regardless of enabled status
- `getEffectiveThreshold($userId, $batchId)` - Uses model method for effective threshold resolution

#### Bulk Retrieval
- `getThresholdsForUser($userId)` - All thresholds for a specific user
- `getGlobalThresholds()` - All global (non-batch-specific) thresholds
- `getBatchThresholds($batchId)` - All batch-specific thresholds
- `getActiveThresholds()` - All enabled thresholds with relationships loaded

### Advanced Features

#### Enhanced Queries
- `getThresholdsWithUsers($batchId)` - Thresholds with user/batch relationships loaded
- `searchThresholds($criteria)` - Flexible search with multiple criteria
- `getThresholdsNeedingAttention()` - Disabled thresholds that may need review

#### Bulk Operations
- `bulkUpdateBatchThresholds($batchThresholds, $createdBy)` - Update multiple batch thresholds at once

#### Statistics
- `getThresholdStats()` - Comprehensive statistics about threshold usage
- `getDefaultThreshold()` - System default threshold value

## Usage Examples

### Creating Thresholds

```php
// Global threshold
$threshold = $repository->createOrUpdateThreshold(
    null,           // batch_id (null for global)
    10,             // threshold_count
    $adminUser->id, // created_by
    true            // alert_enabled
);

// Batch-specific threshold
$threshold = $repository->createOrUpdateThreshold(
    $batch->id,     // batch_id
    8,              // threshold_count
    $adminUser->id, // created_by
    true            // alert_enabled
);
```

### Retrieving Thresholds

```php
// Get threshold with fallback logic
$threshold = $repository->getThreshold($batchId, $userId);

// Get all thresholds for a user
$thresholds = $repository->getThresholdsForUser($userId);

// Get active thresholds for monitoring
$activeThresholds = $repository->getActiveThresholds();
```

### Bulk Operations

```php
// Update multiple batch thresholds
$batchThresholds = [
    $batch1->id => 10,
    $batch2->id => 12,
    $batch3->id => 8,
];

$results = $repository->bulkUpdateBatchThresholds($batchThresholds, $adminUser->id);
```

### Search and Statistics

```php
// Search thresholds by criteria
$criteria = [
    'user_id' => $userId,
    'threshold_min' => 5,
    'threshold_max' => 15,
    'alert_enabled' => true,
];
$thresholds = $repository->searchThresholds($criteria);

// Get statistics
$stats = $repository->getThresholdStats();
// Returns: total_thresholds, enabled_thresholds, disabled_thresholds, 
//          global_thresholds, batch_specific_thresholds, enabled_percentage
```

## Fallback Logic

The repository implements intelligent fallback logic:

1. **Batch-specific first**: When requesting a threshold for a specific batch, it first looks for batch-specific thresholds
2. **Global fallback**: If no batch-specific threshold exists, it falls back to global thresholds for the user
3. **System default**: If no thresholds exist, `getDefaultThreshold()` returns a system default (5)

## Error Handling

- Methods gracefully handle missing users by attempting to find admin/owner users
- Bulk operations return detailed success/error information for each item
- All database operations are properly wrapped with error handling

## Integration

The repository integrates seamlessly with:
- `AttendanceMonitorService` for business logic
- `AttendanceThreshold` model for data persistence
- Laravel's service container for dependency injection
- Base repository for common functionality

## Testing

Comprehensive test coverage includes:
- All CRUD operations
- Fallback logic scenarios
- Bulk operations
- Error conditions
- Integration with base repository methods

See `tests/Unit/AttendanceThresholdRepositoryTest.php` for complete test examples.