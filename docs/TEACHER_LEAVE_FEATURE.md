# Teacher Leave Request / Availability Feature

## Overview

The Teacher Leave Request feature allows teachers to submit leave requests and manage their availability. Admins can review and approve/reject these requests. The system tracks approved leaves and shows which classes will be affected.

## Features Implemented

### 1. Leave Request Management
- **Submit Leave Request**: Teachers can request leave with:
  - Start and end dates
  - Leave type (Sick, Casual, Emergency, Personal, Other)
  - Detailed reason
  - Automatic status tracking (Pending → Approved/Rejected)

- **View Leave Requests**: Teachers can see all their leave requests with:
  - Request status (Pending, Approved, Rejected)
  - Leave duration in days
  - Admin remarks (if any)
  - Approval date and approver details

- **Edit Pending Requests**: Teachers can modify pending requests before admin approval

- **Cancel Requests**: Teachers can cancel pending leave requests

### 2. Availability Tracking
- **View Availability**: Teachers can check:
  - All upcoming approved leaves
  - Classes affected by their leave
  - Leave duration and type
  - Batch names and dates

### 3. Statistics Dashboard
- Pending requests count
- Approved requests count
- Rejected requests count
- Quick access to availability calendar

## Database Schema

### teacher_leaves Table
```sql
CREATE TABLE teacher_leaves (
    id BIGINT PRIMARY KEY,
    teacher_id BIGINT (Foreign Key to users),
    branch_id BIGINT (Foreign Key to branches),
    start_date DATE,
    end_date DATE,
    type ENUM('sick', 'casual', 'emergency', 'personal', 'other'),
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected'),
    admin_remarks TEXT,
    approved_by BIGINT (Foreign Key to users),
    approved_at TIMESTAMP,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    INDEXES: teacher_id, branch_id, status
)
```

## Models

### TeacherLeave Model
**Location**: `app/Models/TeacherLeave.php`

**Relationships**:
- `teacher()` - Belongs to User (teacher)
- `branch()` - Belongs to Branch
- `approvedBy()` - Belongs to User (admin who approved)

**Scopes**:
- `pending()` - Filter pending requests
- `approved()` - Filter approved requests
- `rejected()` - Filter rejected requests
- `forTeacher($id)` - Filter by teacher
- `forBranch($id)` - Filter by branch
- `upcoming()` - Filter future leaves
- `past()` - Filter past leaves

**Accessors**:
- `duration_in_days` - Calculate leave duration
- `is_approved` - Check if approved
- `is_pending` - Check if pending
- `is_rejected` - Check if rejected
- `is_ongoing` - Check if leave is currently active

## Controllers

### TeacherLeaveController
**Location**: `app/Http/Controllers/Teacher/TeacherLeaveController.php`

**Methods**:
- `index()` - List all leave requests with statistics
- `create()` - Show create leave form
- `store()` - Store new leave request
- `show()` - Display leave request details
- `edit()` - Show edit form for pending requests
- `update()` - Update pending leave request
- `cancel()` - Delete pending leave request
- `availability()` - Show availability calendar and affected classes

## Routes

### Teacher Leave Routes
```php
Route::prefix('leave-request')->name('leave-request.')->group(function () {
    Route::get('/', 'index')->name('index');                    // List requests
    Route::get('/create', 'create')->name('create');            // Create form
    Route::post('/', 'store')->name('store');                   // Store request
    Route::get('/{leave}', 'show')->name('show');               // View details
    Route::get('/{leave}/edit', 'edit')->name('edit');          // Edit form
    Route::put('/{leave}', 'update')->name('update');           // Update request
    Route::delete('/{leave}', 'cancel')->name('cancel');        // Cancel request
});

Route::get('/availability', 'availability')->name('availability'); // View availability
```

## Views

### 1. leave-request.blade.php
**Route**: `teacher.leave-request.index`
- Lists all leave requests
- Shows statistics (Pending, Approved, Rejected)
- Quick access to request leave button
- Pagination support

### 2. leave-create.blade.php
**Route**: `teacher.leave-request.create`
- Form to submit new leave request
- Date validation (start_date ≥ today, end_date ≥ start_date)
- Leave type selection
- Reason textarea with minimum 10 characters

### 3. leave-show.blade.php
**Route**: `teacher.leave-request.show`
- Display full leave request details
- Show status with color coding
- Display admin remarks if available
- Edit/Cancel buttons for pending requests

### 4. leave-edit.blade.php
**Route**: `teacher.leave-request.edit`
- Edit form for pending requests
- Same validation as create form
- Only accessible for pending requests

### 5. availability.blade.php
**Route**: `teacher.availability`
- Show upcoming approved leaves
- List affected classes/batches
- Display leave duration and type
- Information about leave impact

## Validation Rules

### Leave Request Validation
```php
'start_date' => 'required|date|after_or_equal:today',
'end_date' => 'required|date|after_or_equal:start_date',
'type' => 'required|in:sick,casual,emergency,personal,other',
'reason' => 'required|string|min:10|max:500',
```

## Authorization

- Teachers can only view/edit/delete their own leave requests
- Teachers can only edit pending requests
- Teachers cannot edit approved or rejected requests
- Only admins can approve/reject requests (future implementation)

## Seeding

### TeacherLeaveSeeder
**Location**: `database/seeders/TeacherLeaveSeeder.php`

Creates sample leave requests:
1. Approved casual leave (5-7 days from now)
2. Pending sick leave (15-16 days from now)
3. Approved emergency leave (past dates)

**Run seeder**:
```bash
php artisan db:seed --class=TeacherLeaveSeeder
```

## Navigation Integration

The Leave Request link is added to:
- Desktop navigation (with calendar icon)
- Mobile responsive navigation
- Active state highlighting for leave-request routes

## Usage Flow

### For Teachers

1. **Request Leave**:
   - Click "Leave Request" in navigation
   - Click "+ Request Leave" button
   - Fill in dates, type, and reason
   - Submit for admin review

2. **View Requests**:
   - See all requests with status
   - View detailed information
   - Edit pending requests
   - Cancel pending requests

3. **Check Availability**:
   - Click "Check Schedule" on dashboard
   - View approved leaves
   - See affected classes
   - Plan accordingly

### For Admins (Future Implementation)

1. **Review Requests**:
   - View pending leave requests
   - Check teacher's schedule
   - Verify no conflicts

2. **Approve/Reject**:
   - Add remarks if rejecting
   - Notify teacher of decision
   - Update availability

3. **Manage Substitutes**:
   - Assign substitute teachers
   - Notify affected students
   - Update class schedule

## Future Enhancements

1. **Admin Dashboard**:
   - View all pending leave requests
   - Approve/reject with remarks
   - Bulk actions

2. **Notifications**:
   - Email notifications on request submission
   - Email on approval/rejection
   - SMS alerts for urgent leaves

3. **Substitute Management**:
   - Assign substitute teachers
   - Automatic class rescheduling
   - Substitute availability tracking

4. **Leave Balance**:
   - Track leave balance per teacher
   - Limit leaves per type
   - Carryover policies

5. **Reports**:
   - Leave statistics by teacher
   - Leave trends analysis
   - Attendance impact reports

6. **Calendar Integration**:
   - Visual calendar view
   - Drag-and-drop leave scheduling
   - Conflict detection

## Testing

### Manual Testing Checklist

- [ ] Create new leave request
- [ ] View leave request details
- [ ] Edit pending leave request
- [ ] Cancel pending leave request
- [ ] View availability calendar
- [ ] Check affected classes
- [ ] Verify date validation
- [ ] Test pagination
- [ ] Check authorization (can't edit others' requests)
- [ ] Verify status transitions

### Sample Test Data

**Teacher Account**:
- Email: teacher@example.com
- Password: password

**Sample Leaves**:
1. Approved casual leave (5-7 days from now)
2. Pending sick leave (15-16 days from now)
3. Approved emergency leave (past)

## Troubleshooting

### Issue: Leave request not showing
- Check teacher_id is correct
- Verify branch_id is set
- Check database migration ran successfully

### Issue: Dates not validating
- Ensure start_date is today or later
- Ensure end_date is after start_date
- Check browser date format

### Issue: Availability not showing affected classes
- Verify batches are assigned to teacher
- Check batch days_of_week configuration
- Ensure leave is approved status

## Files Created/Modified

### New Files
- `app/Models/TeacherLeave.php`
- `app/Http/Controllers/Teacher/TeacherLeaveController.php`
- `resources/views/teacher/leave-request.blade.php`
- `resources/views/teacher/leave-create.blade.php`
- `resources/views/teacher/leave-show.blade.php`
- `resources/views/teacher/leave-edit.blade.php`
- `resources/views/teacher/availability.blade.php`
- `database/migrations/2026_01_17_155110_create_teacher_leaves_table.php`
- `database/seeders/TeacherLeaveSeeder.php`

### Modified Files
- `routes/web.php` - Added leave request routes
- `resources/views/layouts/navigation.blade.php` - Added navigation links
- `database/seeders/DatabaseSeeder.php` - Added TeacherLeaveSeeder

## API Endpoints (Future)

```
GET    /api/teacher/leave-requests              - List requests
POST   /api/teacher/leave-requests              - Create request
GET    /api/teacher/leave-requests/{id}         - Get details
PUT    /api/teacher/leave-requests/{id}         - Update request
DELETE /api/teacher/leave-requests/{id}         - Cancel request
GET    /api/teacher/availability                - Get availability
```

## Performance Considerations

- Indexed queries on teacher_id, branch_id, status
- Pagination on leave requests list
- Eager loading of relationships
- Efficient date range queries for affected classes

## Security

- Authorization checks on all routes
- Teachers can only access their own data
- CSRF protection on all forms
- Input validation on all fields
- SQL injection prevention via Eloquent ORM

---

**Feature Status**: ✅ Complete and Ready for Use
**Last Updated**: January 17, 2026
**Version**: 1.0
