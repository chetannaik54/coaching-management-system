# Quick Access Guide - New CRUD Features

**Last Updated**: January 17, 2026

---

## 🔗 Access URLs

### Batch Management
- **List Batches**: `/batches`
- **Create Batch**: `/batches/create`
- **View Batch**: `/batches/{id}`
- **Edit Batch**: `/batches/{id}/edit`
- **Delete Batch**: `/batches/{id}` (POST with DELETE method)

### Fee Management
- **List Fees**: `/fees`
- **Create Fee**: `/fees/create`
- **View Fee**: `/fees/{id}`
- **Edit Fee**: `/fees/{id}/edit`
- **Delete Fee**: `/fees/{id}` (POST with DELETE method)

### Assignment Management
- **List Assignments**: `/assignments`
- **Create Assignment**: `/assignments/create`
- **View Assignment**: `/assignments/{id}`
- **Edit Assignment**: `/assignments/{id}/edit`
- **Delete Assignment**: `/assignments/{id}` (POST with DELETE method)

### Test Management
- **List Tests**: `/tests`
- **Create Test**: `/tests/create`
- **View Test**: `/tests/{id}`
- **Edit Test**: `/tests/{id}/edit`
- **Delete Test**: `/tests/{id}` (POST with DELETE method)

---

## 🔐 Required Permissions

### Batch Management
- `batches.view` - View batches
- `batches.create` - Create batches
- `batches.edit` - Edit batches
- `batches.delete` - Delete batches

### Fee Management
- `fees.view` - View fees
- `fees.create` - Create fees
- `fees.edit` - Edit fees
- `fees.delete` - Delete fees

### Assignment Management
- `assignments.view` - View assignments
- `assignments.create` - Create assignments
- `assignments.edit` - Edit assignments
- `assignments.delete` - Delete assignments

### Test Management
- `tests.view` - View tests
- `tests.create` - Create tests
- `tests.edit` - Edit tests
- `tests.delete` - Delete tests

---

## 📋 Form Fields Reference

### Batch Creation/Edit
```
- Batch Name (required)
- Subject (required)
- Branch (required)
- Teacher (optional)
- Room (optional)
- Max Students (optional)
- Start Time (required, HH:MM format)
- End Time (required, HH:MM format, must be after start time)
- Days of Week (required, checkboxes)
- Start Date (required)
- End Date (required, must be after start date)
- Fee Amount (optional, numeric)
- Status (required, active/inactive)
- Description (optional)
```

### Fee Creation/Edit
```
- Fee Name (required)
- Amount (required, numeric)
- Fee Type (required, dropdown)
  - tuition
  - registration
  - exam
  - material
  - activity
  - transport
  - other
- Branch (required)
- Applicable To (required, student/batch)
- Batch (conditional, required if applicable_to = batch)
- Description (optional)
- Mandatory Fee (checkbox)
- Status (required, active/inactive)
```

### Assignment Creation/Edit
```
- Batch (required)
- Title (required)
- Description (required, textarea)
- Due Date (required, must be after today)
- Max Marks (optional, default 100)
- Attachments (optional, multiple files)
- Status (required, draft/published/closed)
```

### Test Creation/Edit
```
- Batch (required)
- Title (required)
- Description (required, textarea)
- Start Time (required, datetime-local)
- End Time (required, datetime-local, must be after start time)
- Duration (Minutes) (required, integer)
- Total Marks (required, integer)
- Test Type (required, dropdown)
  - quiz
  - midterm
  - final
  - practice
- Status (required, draft/published/closed)
```

---

## 🎨 UI Components Used

### All Views Include
- Header with title and action buttons
- Success/error flash messages
- Form validation error display
- Responsive grid layouts
- Tailwind CSS styling
- Pagination (on list views)
- Empty state handling

### List Views Features
- Sortable table with key information
- Action buttons (View, Edit, Delete)
- Pagination links
- Status badges with color coding
- Quick stats where applicable

### Show Views Features
- Detailed information display
- Related data tables
- Quick stats sidebar
- Edit/Delete buttons
- Breadcrumb navigation

### Form Views Features
- Organized field groups
- Inline validation errors
- Cancel/Submit buttons
- Conditional field display (e.g., batch field in fees)
- File upload support (assignments)

---

## 🧪 Test Data

### Sample Batch
```
Name: Mathematics Grade 10
Subject: Mathematics
Branch: Main Branch
Teacher: teacher@example.com
Room: Room 101
Start Time: 09:00
End Time: 11:00
Days: Monday, Wednesday, Friday
Start Date: 2026-01-20
End Date: 2026-06-30
Max Students: 30
Fee Amount: 5000
Status: Active
```

### Sample Fee
```
Name: Monthly Tuition
Amount: 5000
Type: Tuition
Branch: Main Branch
Applicable To: Batch
Batch: Mathematics Grade 10
Mandatory: Yes
Status: Active
```

### Sample Assignment
```
Title: Chapter 5 Exercises
Description: Complete all exercises from chapter 5
Due Date: 2026-01-25
Max Marks: 50
Status: Published
```

### Sample Test
```
Title: Mid-term Exam
Description: Comprehensive test covering chapters 1-5
Start Time: 2026-02-01 10:00
End Time: 2026-02-01 12:00
Duration: 120 minutes
Total Marks: 100
Type: Midterm
Status: Published
```

---

## 🔄 Workflow Examples

### Creating a Complete Batch
1. Go to `/batches/create`
2. Fill in batch details
3. Select days of week
4. Set start and end dates
5. Assign teacher
6. Set fee amount
7. Click "Create Batch"
8. View batch at `/batches/{id}`

### Setting Up Fees for a Batch
1. Go to `/fees/create`
2. Enter fee name (e.g., "Monthly Tuition")
3. Set amount
4. Select type (tuition)
5. Select "Batch" as applicable to
6. Choose the batch
7. Mark as mandatory if needed
8. Click "Create Fee"

### Creating an Assignment
1. Go to `/assignments/create`
2. Select batch
3. Enter title and description
4. Set due date (must be future date)
5. Set max marks
6. Upload attachments (optional)
7. Set status to "Published"
8. Click "Create Assignment"

### Scheduling a Test
1. Go to `/tests/create`
2. Select batch
3. Enter title and description
4. Set start and end times
5. Set duration in minutes
6. Set total marks
7. Select test type
8. Set status to "Published"
9. Click "Create Test"

---

## 📊 Data Relationships

### Batch
- Belongs to: Branch, Teacher (User)
- Has many: Students (through Enrollments), Attendances, Fees, Assignments, Tests

### Fee
- Belongs to: Branch, Batch (optional)
- Has many: FeeRecords

### Assignment
- Belongs to: Batch, Teacher (User)
- Has many: AssignmentSubmissions

### Test
- Belongs to: Batch, Teacher (User)
- Has many: TestAttempts

---

## 🛠️ Troubleshooting

### Batch Not Showing
- Check if branch is active
- Verify user has `batches.view` permission
- Check branch scope middleware

### Fee Not Appearing
- Ensure branch is selected correctly
- If batch-specific, verify batch is active
- Check `fees.view` permission

### Assignment Upload Failed
- Check file size limits
- Verify storage directory permissions
- Check `storage/public/assignments` exists

### Test DateTime Issues
- Use datetime-local format (YYYY-MM-DD HH:MM)
- End time must be after start time
- Dates must be in future

---

## 📞 Support

### Common Issues
1. **Permission Denied**: Check user role and permissions
2. **Validation Errors**: Review form field requirements
3. **File Upload Issues**: Check storage permissions
4. **DateTime Problems**: Use correct format (YYYY-MM-DD HH:MM)

### Debug Commands
```bash
# Check routes
php artisan route:list | grep -E "batches|fees|assignments|tests"

# Check permissions
php artisan tinker
>>> Auth::user()->getAllPermissions()

# Check storage
ls -la storage/public/assignments
```

---

## 🎯 Next Features Coming

- [ ] StudyMaterialController
- [ ] AnnouncementController
- [ ] UserController
- [ ] BranchController
- [ ] LeadController
- [ ] Payment Gateway Integration
- [ ] Email Notifications
- [ ] SMS Notifications

---

**Last Updated**: January 17, 2026  
**Version**: 1.0  
**Status**: ✅ Ready for Use
