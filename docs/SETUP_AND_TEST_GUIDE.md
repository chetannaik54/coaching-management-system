# Setup and Testing Guide - Phase 1 CRUD Operations

## Quick Setup

### 1. Database Setup
```bash
# Run migrations (if not already done)
php artisan migrate

# Seed permissions
php artisan db:seed --class=PermissionSeeder

# Seed test data
php artisan db:seed --class=DatabaseSeeder
```

### 2. Create Test Users
```bash
php artisan tinker

# Create admin user
$admin = User::create([
    'name' => 'Admin User',
    'email' => 'admin@example.com',
    'password' => Hash::make('password'),
    'branch_id' => 1,
    'status' => 'active',
]);
$admin->assignRole('admin');

# Create owner user
$owner = User::create([
    'name' => 'Owner User',
    'email' => 'owner@example.com',
    'password' => Hash::make('password'),
    'branch_id' => 1,
    'status' => 'active',
]);
$owner->assignRole('owner');

# Create teacher user
$teacher = User::create([
    'name' => 'Teacher User',
    'email' => 'teacher@example.com',
    'password' => Hash::make('password'),
    'branch_id' => 1,
    'status' => 'active',
]);
$teacher->assignRole('teacher');

exit
```

### 3. Assign Permissions
```bash
php artisan tinker

# Get admin role
$admin = Role::findByName('admin');

# Assign all permissions
$admin->givePermissionTo([
    'announcements.view', 'announcements.create', 'announcements.edit', 'announcements.delete',
    'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
    'leads.view', 'leads.create', 'leads.edit', 'leads.delete',
    'users.view', 'users.create', 'users.edit', 'users.delete',
]);

exit
```

---

## Testing Announcements

### Test 1: Create Announcement
```bash
# Login as admin
# Navigate to: http://localhost:8000/announcements/create

# Fill form:
- Title: "Welcome to New Semester"
- Content: "Welcome to the new semester. Classes start on Monday."
- Type: "academic"
- Target Batches: Select specific batches or leave empty for all
- Expires At: Leave empty or set future date
- Status: "active"

# Click "Create Announcement"
# Expected: Redirected to announcement details page
```

### Test 2: List Announcements
```bash
# Navigate to: http://localhost:8000/announcements
# Expected: See list of announcements with stats
# Verify: Stats cards show correct counts
```

### Test 3: Edit Announcement
```bash
# Click "Edit" on any announcement
# Change title and content
# Click "Update Announcement"
# Expected: Changes saved and redirected to details
```

### Test 4: Delete Announcement
```bash
# Click "Delete" on any announcement
# Confirm deletion
# Expected: Announcement removed from list
```

---

## Testing Branches

### Test 1: Create Branch
```bash
# Navigate to: http://localhost:8000/branches/create

# Fill form:
- Branch Name: "Main Branch"
- Address: "123 Main Street, City, State 12345"
- Phone: "+1-555-0123"
- Email: "main@example.com"
- Status: "active"

# Click "Create Branch"
# Expected: Redirected to branch details page
```

### Test 2: View Branch Statistics
```bash
# Navigate to: http://localhost:8000/branches/{id}
# Expected: See branch details and statistics
# Verify: Stats show users, students, batches, leads, fees
```

### Test 3: Edit Branch
```bash
# Click "Edit" on any branch
# Change address and phone
# Click "Update Branch"
# Expected: Changes saved
```

### Test 4: Delete Branch (Should Fail)
```bash
# Try to delete a branch with users/students
# Expected: Error message "Cannot delete branch with existing users or students"
```

---

## Testing Leads

### Test 1: Create Lead
```bash
# Navigate to: http://localhost:8000/leads/create

# Fill form:
- Name: "John Doe"
- Phone: "+1-555-0456"
- Email: "john@example.com"
- Source: "website"
- Interested Program: "Mathematics"
- Status: "new"
- Assign To: Select a staff member
- Follow-up Notes: "Interested in online classes"
- Next Follow-up Date: Set to tomorrow

# Click "Create Lead"
# Expected: Redirected to lead details page
```

### Test 2: List Leads
```bash
# Navigate to: http://localhost:8000/leads
# Expected: See list of leads with stats
# Verify: Stats show total, new, converted, lost counts
```

### Test 3: Update Lead Status
```bash
# Click "Edit" on a lead
# Change status to "contacted"
# Click "Update Lead"
# Expected: Status updated
```

### Test 4: Convert Lead to Student
```bash
# Click "View" on a lead
# Click "Convert to Student"
# Expected: Lead converted and student created
```

### Test 5: Mark Lead as Lost
```bash
# Click "View" on a lead
# Click "Mark as Lost"
# Expected: Lead marked as lost
```

### Test 6: View Pending Follow-ups
```bash
# Navigate to: http://localhost:8000/leads/pending/follow-up
# Expected: See leads with overdue follow-up dates
```

---

## Testing Users

### Test 1: Create User
```bash
# Navigate to: http://localhost:8000/users/create

# Fill form:
- Name: "New Teacher"
- Email: "newteacher@example.com"
- Phone: "+1-555-0789"
- Password: "SecurePassword123"
- Confirm Password: "SecurePassword123"
- Role: "teacher"
- Branch: Select a branch
- Status: "active"

# Click "Create User"
# Expected: Redirected to user details page
```

### Test 2: List Users
```bash
# Navigate to: http://localhost:8000/users
# Expected: See list of users with stats
# Verify: Stats show total, admins, teachers, active counts
```

### Test 3: Edit User
```bash
# Click "Edit" on a user
# Change name and phone
# Leave password blank to keep current
# Click "Update User"
# Expected: Changes saved
```

### Test 4: Change User Password
```bash
# Click "Edit" on a user
# Enter new password and confirm
# Click "Update User"
# Expected: Password changed
```

### Test 5: Toggle User Status
```bash
# Click "Edit" on a user
# Change status to "inactive"
# Click "Update User"
# Expected: User status changed
```

### Test 6: Delete User (Should Fail for Self)
```bash
# Try to delete your own user account
# Expected: Error message "Cannot delete your own account"
```

---

## Authorization Testing

### Test 1: Verify Permission Checks
```bash
# Login as student
# Try to access: http://localhost:8000/announcements
# Expected: 403 Forbidden or redirect to dashboard
```

### Test 2: Verify Role-Based Access
```bash
# Login as teacher
# Try to access: http://localhost:8000/users
# Expected: 403 Forbidden or redirect to dashboard
```

### Test 3: Verify Branch Scope
```bash
# Create user in Branch A
# Login as admin in Branch B
# Try to access user from Branch A
# Expected: 403 Forbidden
```

---

## Form Validation Testing

### Test 1: Required Fields
```bash
# Try to create announcement without title
# Expected: Error message "Title is required"
```

### Test 2: Email Validation
```bash
# Try to create user with invalid email
# Expected: Error message "Email must be a valid email address"
```

### Test 3: Unique Constraints
```bash
# Try to create user with existing email
# Expected: Error message "Email has already been taken"
```

### Test 4: Date Validation
```bash
# Try to set expiration date in the past
# Expected: Error message "Expiration date must be in the future"
```

---

## UI/UX Testing

### Test 1: Responsive Design
```bash
# Test on desktop (1920x1080)
# Test on tablet (768x1024)
# Test on mobile (375x667)
# Expected: Layout adapts properly on all sizes
```

### Test 2: Pagination
```bash
# Create 25+ announcements
# Navigate to announcements list
# Expected: Pagination controls appear
# Click next page
# Expected: Next 20 items displayed
```

### Test 3: Status Badges
```bash
# View list of announcements
# Expected: Status badges show correct colors
# Active: Green
# Inactive: Red
```

### Test 4: Empty States
```bash
# Delete all announcements
# Navigate to announcements list
# Expected: "No announcements found" message
# Expected: "Create one now" link visible
```

---

## Performance Testing

### Test 1: Page Load Time
```bash
# Open browser DevTools
# Navigate to: http://localhost:8000/announcements
# Check Network tab
# Expected: Page loads in < 1 second
```

### Test 2: Database Queries
```bash
# Enable query logging in config/app.php
# Navigate to announcements list
# Check number of queries
# Expected: < 5 queries (with eager loading)
```

### Test 3: Pagination Performance
```bash
# Create 1000+ records
# Navigate to list page
# Expected: Page still loads quickly
```

---

## Error Handling Testing

### Test 1: 404 Error
```bash
# Navigate to: http://localhost:8000/announcements/99999
# Expected: 404 error page
```

### Test 2: 403 Error
```bash
# Login as student
# Try to access: http://localhost:8000/announcements
# Expected: 403 error page
```

### Test 3: Validation Errors
```bash
# Submit form with invalid data
# Expected: Validation errors displayed
# Expected: Form data preserved
```

### Test 4: Database Errors
```bash
# Simulate database error
# Expected: Graceful error handling
# Expected: User-friendly error message
```

---

## Browser Compatibility Testing

### Test on:
- [ ] Chrome (latest)
- [ ] Firefox (latest)
- [ ] Safari (latest)
- [ ] Edge (latest)
- [ ] Mobile Chrome
- [ ] Mobile Safari

### Expected Results:
- [ ] All forms work correctly
- [ ] All buttons are clickable
- [ ] All links navigate properly
- [ ] Responsive design works
- [ ] No console errors

---

## Accessibility Testing

### Test 1: Keyboard Navigation
```bash
# Use Tab key to navigate form
# Expected: All fields are accessible
# Expected: Tab order is logical
```

### Test 2: Screen Reader
```bash
# Use screen reader to navigate page
# Expected: All content is readable
# Expected: Form labels are associated
```

### Test 3: Color Contrast
```bash
# Check color contrast ratios
# Expected: All text meets WCAG AA standards
```

---

## Automated Testing Commands

### Run Unit Tests
```bash
php artisan test --filter=AnnouncementControllerTest
php artisan test --filter=BranchControllerTest
php artisan test --filter=LeadControllerTest
php artisan test --filter=UserControllerTest
```

### Run Feature Tests
```bash
php artisan test --filter=AnnouncementFeatureTest
php artisan test --filter=BranchFeatureTest
php artisan test --filter=LeadFeatureTest
php artisan test --filter=UserFeatureTest
```

### Run All Tests
```bash
php artisan test
```

---

## Troubleshooting

### Issue: "Unauthorized" Error
```bash
# Solution: Check permissions
php artisan tinker
$user = User::find(1);
$user->permissions;
```

### Issue: "Model not found"
```bash
# Solution: Check database
php artisan tinker
Announcement::count();
Branch::count();
Lead::count();
User::count();
```

### Issue: "CSRF Token Mismatch"
```bash
# Solution: Clear cache
php artisan cache:clear
php artisan config:clear
```

### Issue: "Class not found"
```bash
# Solution: Regenerate autoloader
composer dump-autoload
```

---

## Deployment Checklist

Before deploying to production:

- [ ] All tests passing
- [ ] No console errors
- [ ] No database errors
- [ ] All permissions assigned
- [ ] All routes working
- [ ] All views rendering
- [ ] Responsive design verified
- [ ] Error handling tested
- [ ] Performance acceptable
- [ ] Security checks passed
- [ ] Documentation complete
- [ ] Backup created

---

## Support

For issues or questions:
1. Check the documentation files
2. Review the code comments
3. Check the error logs
4. Run tests to identify issues
5. Contact the development team

---

**Last Updated**: January 18, 2026
**Version**: 1.0
**Status**: Ready for Testing

