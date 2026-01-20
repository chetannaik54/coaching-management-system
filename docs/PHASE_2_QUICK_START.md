# Phase 2 Quick Start Guide

## What's New

### 1. Unified Attendance Calendar
- **URL**: `/student/attendance`
- **Change**: All batches now show in ONE calendar instead of multiple
- **Benefit**: Less confusing, cleaner UI

### 2. Assignment Grading System
- **Teacher URL**: `/teacher/assignments`
- **Features**:
  - View all assignments
  - Grade student submissions
  - Add feedback
  - Track grading progress

---

## Setup Instructions

### 1. Run Migrations
```bash
php artisan migrate
```

This will add:
- `marks` column to assignment_submissions
- `feedback` column to assignment_submissions
- `graded_at` column to assignment_submissions
- `graded_by` column to assignment_submissions
- `answers` column to test_attempts
- `score` column to test_attempts
- `submitted_at` column to test_attempts
- `time_taken` column to test_attempts

### 2. Test the Features

#### Test Attendance Calendar
1. Login as student
2. Go to `/student/attendance`
3. Verify all batches show in one calendar
4. Hover over dates to see all classes

#### Test Assignment Grading
1. Login as teacher
2. Go to `/teacher/assignments`
3. Click on an assignment
4. Click "Grade" on a submission
5. Enter marks and feedback
6. Submit

---

## Key URLs

### Student
- Attendance: `/student/attendance`
- Assignments: `/student/assignments`
- Grades: `/student/assignment-grades` (coming soon)

### Teacher
- Assignment Grading: `/teacher/assignments`
- Submissions: `/teacher/assignments/{id}/submissions`
- Grade Form: `/teacher/assignments/{id}/grade`

---

## Database Schema Changes

### assignment_submissions table
```sql
ALTER TABLE assignment_submissions ADD COLUMN marks INT NULL;
ALTER TABLE assignment_submissions ADD COLUMN feedback TEXT NULL;
ALTER TABLE assignment_submissions ADD COLUMN graded_at TIMESTAMP NULL;
ALTER TABLE assignment_submissions ADD COLUMN graded_by BIGINT UNSIGNED NULL;
ALTER TABLE assignment_submissions ADD FOREIGN KEY (graded_by) REFERENCES users(id);
```

### test_attempts table
```sql
ALTER TABLE test_attempts ADD COLUMN answers JSON NULL;
ALTER TABLE test_attempts ADD COLUMN score INT NULL;
ALTER TABLE test_attempts ADD COLUMN submitted_at TIMESTAMP NULL;
ALTER TABLE test_attempts ADD COLUMN time_taken INT NULL;
```

---

## Features Implemented

### Assignment Grading
- ✅ View all assignments
- ✅ View student submissions
- ✅ Grade submissions with marks
- ✅ Add feedback
- ✅ Track who graded and when
- ✅ Statistics dashboard
- ✅ Pagination
- ✅ Authorization checks

### Attendance Calendar
- ✅ Unified calendar view
- ✅ All batches in one place
- ✅ Color-coded by status
- ✅ Hover tooltips
- ✅ Mobile responsive

---

## What's Coming Next

### Test System (Week 2)
- Student test attempt interface
- Timer functionality
- Auto-submit on timeout
- Answer submission
- Score calculation

### Result Publishing (Week 3)
- Publish test results
- Publish assignment grades
- Student result view
- Performance analytics

### Progress Reports (Week 3)
- Generate student reports
- Export to PDF
- Email reports
- Performance trends

---

## Testing Checklist

### Attendance Calendar
- [ ] Login as student
- [ ] Go to `/student/attendance`
- [ ] Verify single calendar shows
- [ ] Verify all batches are included
- [ ] Hover over dates to see details
- [ ] Check mobile view

### Assignment Grading
- [ ] Login as teacher
- [ ] Go to `/teacher/assignments`
- [ ] Click on assignment
- [ ] View submissions
- [ ] Click "Grade" on submission
- [ ] Enter marks (0-100)
- [ ] Add feedback
- [ ] Submit
- [ ] Verify grade saved
- [ ] Check statistics updated

---

## Troubleshooting

### Issue: Migrations fail
**Solution**: 
```bash
php artisan migrate:rollback
php artisan migrate
```

### Issue: Can't see assignment grading
**Solution**: 
- Verify you're logged in as teacher
- Verify you have assignments in your batches
- Check URL: `/teacher/assignments`

### Issue: Attendance calendar shows multiple calendars
**Solution**: 
- Clear browser cache
- Hard refresh (Ctrl+Shift+R)
- Check if migrations ran

---

## Performance Tips

### For Teachers
- Grade assignments in batches
- Use feedback templates for common comments
- Check statistics to identify trends

### For Students
- Submit assignments before due date
- Check grades regularly
- Review feedback for improvement

---

## Security Notes

- ✅ Only teachers can grade assignments
- ✅ Only students can submit assignments
- ✅ Teachers can only see their own batches
- ✅ Students can only see their own submissions
- ✅ Marks are validated (0 to max_marks)

---

## API Endpoints

### Assignment Grading
```
GET    /teacher/assignments
GET    /teacher/assignments/{assignment}/submissions
GET    /teacher/assignments/{submission}/grade
POST   /teacher/assignments/{submission}/grade
PUT    /teacher/assignments/{submission}/grade
POST   /teacher/assignments/{assignment}/publish-grades
GET    /teacher/assignments/statistics
```

---

## File Structure

### New Controllers
- `app/Http/Controllers/Teacher/AssignmentGradingController.php`

### New Views
- `resources/views/teacher/assignments/index.blade.php`
- `resources/views/teacher/assignments/submissions.blade.php`
- `resources/views/teacher/assignments/grade.blade.php`

### Modified Views
- `resources/views/student/attendance-calendar.blade.php`

### New Migrations
- `database/migrations/2026_01_18_000001_add_grading_to_assignment_submissions.php`
- `database/migrations/2026_01_18_000002_add_fields_to_test_attempts.php`

---

## Support

For issues or questions:
1. Check the documentation files
2. Review the code comments
3. Check the error logs
4. Run tests to identify issues

---

**Last Updated**: January 18, 2026
**Version**: 1.0
**Status**: Ready for Testing

