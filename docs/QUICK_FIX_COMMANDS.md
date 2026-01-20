# Quick Fix Commands

## The Problem
Migration failed with: `SQLSTATE[HY000]: General error: 1 duplicate column name: feedback`

## The Solution
The columns already existed in the database. I've fixed the migrations to check for existing columns.

## What to Do Now

### Option 1: Fresh Start (Recommended if you haven't used the system yet)
```bash
# Delete the database
rm database/database.sqlite

# Create a new database
touch database/database.sqlite

# Run all migrations
php artisan migrate

# Seed test data
php artisan db:seed
```

### Option 2: Rollback and Retry (If you have existing data)
```bash
# Rollback the failed migration
php artisan migrate:rollback

# Run migrations again
php artisan migrate
```

### Option 3: Just Run Migrate (If nothing failed)
```bash
# Run migrations
php artisan migrate
```

---

## Verify It Worked

```bash
# Check migration status
php artisan migrate:status

# Check database schema
php artisan tinker
>>> Schema::getColumnListing('assignment_submissions')
>>> Schema::getColumnListing('test_attempts')
```

---

## Test the Features

### 1. Test Assignment Grading
```bash
# Start the server
php artisan serve

# In browser:
# 1. Login as teacher
# 2. Go to http://localhost:8000/teacher/assignments
# 3. Click on an assignment
# 4. Grade a submission
```

### 2. Test Attendance Calendar
```bash
# In browser:
# 1. Login as student
# 2. Go to http://localhost:8000/student/attendance
# 3. Verify single calendar shows all batches
```

---

## If You Still Get Errors

### Error: "Column already exists"
```bash
# Check what columns exist
php artisan tinker
>>> Schema::getColumnListing('assignment_submissions')
```

### Error: "Table doesn't exist"
```bash
# Run all migrations
php artisan migrate:fresh
php artisan db:seed
```

### Error: "Foreign key constraint"
```bash
# Check foreign keys
php artisan tinker
>>> DB::select("PRAGMA foreign_key_list(assignment_submissions)")
```

---

## Key Changes Made

1. **Migrations Fixed**: Now check if columns exist before adding
2. **Controller Updated**: Uses `marks_obtained` instead of `marks`
3. **Views Updated**: Uses `marks_obtained` instead of `marks`

---

## Column Names to Remember

### For Assignment Grading
- `marks_obtained` - Student's marks (not `marks`)
- `feedback` - Teacher's feedback
- `graded_at` - When graded
- `graded_by` - Who graded it

### For Test Attempts
- `marks_obtained` - Student's score
- `answers` - Student's answers (JSON)
- `submitted_at` - When submitted
- `time_taken_minutes` - Time taken

---

## Next Steps

1. Run: `php artisan migrate`
2. Test assignment grading at `/teacher/assignments`
3. Test attendance calendar at `/student/attendance`
4. Continue with Phase 2 implementation

---

**Status**: ✅ Ready to migrate
**Command**: `php artisan migrate`

