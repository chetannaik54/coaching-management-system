# Fix: Student Profile Not Found Error

## Problem
When accessing student features, you get error:
```
Attempt to read property "id" on null
```

This happens because the logged-in user doesn't have an associated Student record.

## Solution

### Option 1: Create Student Record Manually (Quick)

1. **Log in to the application as admin**

2. **Go to Students Management**
   - Navigate to Admin → Users → Students
   - Or go to `/admin/users/students`

3. **Create a new student with the same email as your user account**
   - Name: Your name
   - Email: Same as your user account email
   - Phone: Your phone number
   - Guardian info: Fill as needed
   - Status: Active

4. **Now log in as student and test the features**

### Option 2: Use Database Directly (Advanced)

```sql
-- Find your user ID
SELECT id, email, name FROM users WHERE email = 'your-email@example.com';

-- Create a student record with the same email
INSERT INTO students (branch_id, name, email, phone, guardian_name, guardian_phone, status, created_at, updated_at)
VALUES (1, 'Your Name', 'your-email@example.com', '9876543210', 'Guardian Name', '9876543211', 'active', NOW(), NOW());
```

### Option 3: Use Artisan Command (Recommended)

```bash
# Link student to user by email
php artisan student:link-to-user your-email@example.com
```

This command verifies both user and student exist with the same email.

## Verification

After creating the student record:

1. **Check in database**:
```bash
php artisan tinker
>>> User::where('email', 'your-email@example.com')->with('student')->first()
```

2. **Test the features**:
   - Go to `/student/certificates`
   - Go to `/student/leaderboard`
   - Go to `/student/helpdesk`
   - Go to `/student/referral`

All should load without errors.

## Why This Happens

The system uses email to link User and Student records:
- User table: stores login credentials
- Student table: stores student information
- Link: Both have the same email address

When you log in as a student, the system looks for a Student record with your email.

## Prevention

When creating new student users:
1. Create the Student record first
2. Create the User account with the same email
3. Assign 'student' role to the user

## Troubleshooting

### Still Getting Error?

1. **Verify student exists**:
```bash
php artisan tinker
>>> Student::where('email', 'your-email@example.com')->first()
```

2. **Verify user has student role**:
```bash
php artisan tinker
>>> User::where('email', 'your-email@example.com')->first()->roles
```

3. **Check email matches exactly** (case-sensitive):
```bash
php artisan tinker
>>> User::where('email', 'your-email@example.com')->first()->email
>>> Student::where('email', 'your-email@example.com')->first()->email
```

### Email Mismatch?

If emails don't match exactly, update the student email:

```bash
php artisan tinker
>>> $student = Student::find(1)
>>> $student->update(['email' => 'correct-email@example.com'])
```

## Quick Fix Checklist

- [ ] Student record exists with your email
- [ ] User record exists with same email
- [ ] User has 'student' role
- [ ] Emails match exactly (case-sensitive)
- [ ] Student status is 'active'
- [ ] Clear browser cache
- [ ] Hard refresh page (Ctrl+Shift+R)

## Still Need Help?

1. Check that student record exists: `Student::count()`
2. Check that user has student role: `User::role('student')->count()`
3. Verify email linking: `User::with('student')->first()`
4. Check error logs: `storage/logs/laravel.log`

---

**Status**: ✅ Fixed in StudentFeaturesController.php

The controller now:
- ✓ Checks if student exists
- ✓ Returns helpful error message if not found
- ✓ Prevents null reference errors
