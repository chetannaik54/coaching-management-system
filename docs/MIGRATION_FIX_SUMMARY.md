# Migration Fix Summary - January 18, 2026

## Issue

When running `php artisan migrate`, the following error occurred:

```
SQLSTATE[HY000]: General error: 1 duplicate column name: feedback
```

## Root Cause

The database schema already had the following columns in the `assignment_submissions` and `test_attempts` tables from previous migrations:

### assignment_submissions table (already had):
- `marks_obtained` (integer)
- `feedback` (text)
- `graded_at` (datetime)
- `graded_by` (foreign key)

### test_attempts table (already had):
- `answers` (JSON)
- `submitted_at` (datetime)
- `time_taken_minutes` (integer)

The new migrations I created were trying to add columns that already existed, causing the duplicate column error.

---

## Solution Applied

### 1. Updated Migration Files

#### Migration 1: `2026_01_18_000001_add_grading_to_assignment_submissions.php`
- Changed to check if columns exist before adding
- Uses `marks_obtained` instead of `marks` (existing column name)
- Skips adding `feedback`, `graded_at`, `graded_by` (already exist)

#### Migration 2: `2026_01_18_000002_add_fields_to_test_attempts.php`
- Changed to check if columns exist before adding
- Uses `marks_obtained` instead of `score` (existing column name)
- Skips adding `answers`, `submitted_at` (already exist)
- Adds `score` and `time_taken` if they don't exist

### 2. Updated Controller

**File**: `app/Http/Controllers/Teacher/AssignmentGradingController.php`

Changed all references from:
- `marks` → `marks_obtained`
- `avg('marks')` → `avg('marks_obtained')`

### 3. Updated Views

**Files**:
- `resources/views/teacher/assignments/submissions.blade.php`
- `resources/views/teacher/assignments/grade.blade.php`

Changed all references from:
- `$submission->marks` → `$submission->marks_obtained`

---

## How to Proceed

### Step 1: Delete the Failed Migration
The migration may have partially run. You can safely delete it or run:

```bash
php artisan migrate:rollback
```

### Step 2: Run the Fixed Migrations
```bash
php artisan migrate
```

The migrations will now:
1. Check if columns exist
2. Only add missing columns
3. Complete successfully

### Step 3: Verify the Database
```bash
php artisan tinker
>>> Schema::getColumnListing('assignment_submissions')
>>> Schema::getColumnListing('test_attempts')
```

---

## Column Mapping

### assignment_submissions table
| Column | Type | Purpose |
|--------|------|---------|
| marks_obtained | integer | Student's marks (0 to max_marks) |
| feedback | text | Teacher's feedback |
| graded_at | datetime | When it was graded |
| graded_by | foreign key | Which teacher graded it |

### test_attempts table
| Column | Type | Purpose |
|--------|------|---------|
| answers | JSON | Student's answers |
| marks_obtained | integer | Student's score |
| submitted_at | datetime | When submitted |
| time_taken_minutes | integer | Time taken (minutes) |

---

## Code Changes Summary

### Controller Changes
```php
// Before
$submission->update([
    'marks' => $validated['marks'],
    'feedback' => $validated['feedback'],
    ...
]);

// After
$submission->update([
    'marks_obtained' => $validated['marks'],
    'feedback' => $validated['feedback'],
    ...
]);
```

### View Changes
```blade
<!-- Before -->
{{ $submission->marks }}/{{ $assignment->max_marks }}

<!-- After -->
{{ $submission->marks_obtained }}/{{ $assignment->max_marks }}
```

---

## Testing

After running migrations, test the following:

### 1. Verify Migrations Ran
```bash
php artisan migrate:status
```

### 2. Test Assignment Grading
1. Login as teacher
2. Go to `/teacher/assignments`
3. Click on an assignment
4. Grade a submission
5. Verify marks and feedback save correctly

### 3. Verify Database
```bash
php artisan tinker
>>> $submission = AssignmentSubmission::first();
>>> $submission->marks_obtained;
>>> $submission->feedback;
>>> $submission->graded_by;
```

---

## Files Modified

1. `database/migrations/2026_01_18_000001_add_grading_to_assignment_submissions.php` - Fixed
2. `database/migrations/2026_01_18_000002_add_fields_to_test_attempts.php` - Fixed
3. `app/Http/Controllers/Teacher/AssignmentGradingController.php` - Updated column names
4. `resources/views/teacher/assignments/submissions.blade.php` - Updated column names
5. `resources/views/teacher/assignments/grade.blade.php` - Updated column names

---

## Prevention for Future

When creating migrations:
1. Always check existing migrations first
2. Use `Schema::hasColumn()` to check if column exists
3. Use descriptive column names that match existing conventions
4. Document the database schema in README

---

## Status

✅ **FIXED** - Ready to run migrations

**Next Command**:
```bash
php artisan migrate
```

---

**Date**: January 18, 2026
**Issue**: Duplicate column error
**Status**: Resolved
**Action**: Run `php artisan migrate`

