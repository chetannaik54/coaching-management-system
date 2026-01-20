# Phase 1 CRUD Operations - Quick Reference

## Quick Access URLs

### Announcements
- List: `/announcements`
- Create: `/announcements/create`
- View: `/announcements/{id}`
- Edit: `/announcements/{id}/edit`

### Branches
- List: `/branches`
- Create: `/branches/create`
- View: `/branches/{id}`
- Edit: `/branches/{id}/edit`

### Leads
- List: `/leads`
- Create: `/leads/create`
- View: `/leads/{id}`
- Edit: `/leads/{id}/edit`
- Pending Follow-ups: `/leads/pending/follow-up`

### Users
- List: `/users`
- Create: `/users/create`
- View: `/users/{id}`
- Edit: `/users/{id}/edit`

---

## Key Features

### Announcements
- Create system-wide or batch-specific announcements
- Set expiration dates
- Categorize by type (general, academic, event, urgent)
- Track active/inactive status
- View announcement statistics

### Branches
- Manage multiple branches
- Track branch statistics (users, students, batches, leads, fees)
- View branch details and contact information
- Prevent deletion of branches with data

### Leads
- Track student inquiries and leads
- Assign leads to staff members
- Set follow-up dates and notes
- Convert leads to students
- Mark leads as lost
- View pending follow-ups

### Users
- Create and manage system users
- Assign roles (admin, teacher, etc.)
- Manage user status (active/inactive)
- Bulk role assignment
- Toggle user status

---

## Permissions Required

Assign these permissions to roles:

```php
// Admin role should have all permissions
$admin = Role::findByName('admin');
$admin->givePermissionTo([
    'announcements.view', 'announcements.create', 'announcements.edit', 'announcements.delete',
    'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
    'leads.view', 'leads.create', 'leads.edit', 'leads.delete',
    'users.view', 'users.create', 'users.edit', 'users.delete',
]);

// Owner role should have all permissions
$owner = Role::findByName('owner');
$owner->givePermissionTo([
    'announcements.view', 'announcements.create', 'announcements.edit', 'announcements.delete',
    'branches.view', 'branches.create', 'branches.edit', 'branches.delete',
    'leads.view', 'leads.create', 'leads.edit', 'leads.delete',
    'users.view', 'users.create', 'users.edit', 'users.delete',
]);
```

---

## Testing Scenarios

### Announcement Workflow
1. Create announcement for specific batches
2. Set expiration date
3. Mark as active
4. View announcement details
5. Edit announcement
6. Delete announcement

### Branch Workflow
1. Create new branch
2. View branch statistics
3. Edit branch details
4. Try to delete (should fail if has users)
5. View all branches

### Lead Workflow
1. Create lead from website source
2. Assign to staff member
3. Set follow-up date
4. Update status to "contacted"
5. Convert to student
6. View converted student

### User Workflow
1. Create new admin user
2. Assign to branch
3. Edit user details
4. Change password
5. Toggle status to inactive
6. View user details

---

## Common Issues & Solutions

### Issue: "Unauthorized" error
**Solution**: Check that user has required permissions assigned to their role

### Issue: Branch deletion fails
**Solution**: Remove all users and students from branch first

### Issue: Lead conversion fails
**Solution**: Ensure lead status is not already "converted"

### Issue: User deletion fails
**Solution**: Cannot delete owner or your own account

---

## Database Queries

### Get all active announcements
```php
$announcements = Announcement::where('status', 'active')->get();
```

### Get all branches with statistics
```php
$branches = Branch::with(['users', 'students', 'batches'])->get();
```

### Get pending follow-ups
```php
$leads = Lead::pendingFollowUp()->get();
```

### Get all active users
```php
$users = User::where('status', 'active')->get();
```

---

## API Endpoints (if needed)

All CRUD operations follow RESTful conventions:

```
GET    /announcements              - List all
POST   /announcements              - Create
GET    /announcements/{id}         - Show
PUT    /announcements/{id}         - Update
DELETE /announcements/{id}         - Delete

GET    /branches                   - List all
POST   /branches                   - Create
GET    /branches/{id}              - Show
PUT    /branches/{id}              - Update
DELETE /branches/{id}              - Delete

GET    /leads                      - List all
POST   /leads                      - Create
GET    /leads/{id}                 - Show
PUT    /leads/{id}                 - Update
DELETE /leads/{id}                 - Delete

GET    /users                      - List all
POST   /users                      - Create
GET    /users/{id}                 - Show
PUT    /users/{id}                 - Update
DELETE /users/{id}                 - Delete
```

---

## Navigation Updates

Add these links to your navigation menu:

```blade
<!-- Admin Menu -->
<a href="{{ route('announcements.index') }}">Announcements</a>
<a href="{{ route('branches.index') }}">Branches</a>
<a href="{{ route('leads.index') }}">Leads</a>
<a href="{{ route('users.index') }}">Users</a>
```

---

## Next Phase

Phase 2 will focus on:
- Assignment Submission System
- Test/Quiz System
- Result Publishing
- Progress Reports

Estimated effort: 120 hours (3 weeks)

---

**Last Updated**: January 18, 2026
