# Testing Guide - Doubt System & Enrollment Management

## 🧪 How to Test All Features

---

## 1️⃣ TESTING DOUBT SYSTEM

### Prerequisites
- Student account with email in system
- Teacher account assigned to a batch
- Student enrolled in a batch

### Test Case 1: Student Asks a Doubt

**URL**: `https://education-management-system.test/student/doubts`

**Steps**:
1. Login as a student
2. Navigate to `/student/doubts`
3. Fill the form:
   - Select Class: Choose an enrolled batch
   - Subject/Topic: "Algebra - Quadratic Equations"
   - Your Question: "How do I solve x² + 5x + 6 = 0?"
   - Attach Image: (Optional) Upload a photo
4. Click "Submit Doubt"

**Expected Result**:
- ✅ Success message appears
- ✅ Doubt appears in "My Doubts" section with "Pending" status
- ✅ Doubt shows creation time

**Validation Tests**:
- Try submitting without selecting batch → Error: "Batch is required"
- Try submitting without question → Error: "Question is required"
- Try uploading non-image file → Error: "File must be an image"
- Try uploading file > 5MB → Error: "File too large"

---

### Test Case 2: Teacher Answers a Doubt

**URL**: `https://education-management-system.test/teacher/doubts`

**Steps**:
1. Login as a teacher
2. Navigate to `/teacher/doubts`
3. In "Pending Doubts" section, find the doubt from Test Case 1
4. Scroll down to the answer form
5. Type answer: "To solve x² + 5x + 6 = 0, factor it as (x+2)(x+3)=0, so x=-2 or x=-3"
6. Click "Submit Answer"

**Expected Result**:
- ✅ Success message appears
- ✅ Doubt moves to "Answered Doubts" section
- ✅ Shows "Answered by: [Teacher Name]"
- ✅ Shows timestamp of answer

**Validation Tests**:
- Try answering without text → Error: "Answer is required"
- Try answering doubt from different batch → Error: "Unauthorized"

---

### Test Case 3: Student Views Answered Doubt

**URL**: `https://education-management-system.test/student/doubts`

**Steps**:
1. Login as the same student from Test Case 1
2. Navigate to `/student/doubts`
3. Scroll to "My Doubts" section
4. Find the doubt that was answered

**Expected Result**:
- ✅ Doubt shows "Answered" status (green badge)
- ✅ Shows teacher's answer in blue box
- ✅ Shows "Answered by: [Teacher Name]"
- ✅ Shows when answer was provided

---

### Test Case 4: Student Deletes Own Doubt

**URL**: `https://education-management-system.test/student/doubts`

**Steps**:
1. Login as student
2. Navigate to `/student/doubts`
3. Find a doubt (pending or answered)
4. Click delete button (if available)

**Expected Result**:
- ✅ Confirmation dialog appears
- ✅ Doubt is deleted
- ✅ Success message shown

---

### Test Case 5: Authorization - Student Can't Answer

**URL**: `https://education-management-system.test/teacher/doubts`

**Steps**:
1. Login as a student
2. Try to access `/teacher/doubts`

**Expected Result**:
- ✅ Access denied (403 or redirect to dashboard)

---

## 2️⃣ TESTING ENROLLMENT MANAGEMENT

### Prerequisites
- Admin account
- Multiple student records
- Multiple batch records

### Test Case 6: Admin Creates Enrollment

**URL**: `https://education-management-system.test/admin/enrollments/create`

**Steps**:
1. Login as admin
2. Navigate to `/admin/enrollments`
3. Click "New Enrollment"
4. Fill form:
   - Student: Select "Alice"
   - Batch: Select "Math 101"
   - Notes: "Transferred from Math 100"
5. Click "Enroll Student"

**Expected Result**:
- ✅ Redirects to enrollments list
- ✅ Success message: "Student enrolled successfully"
- ✅ New enrollment appears in table
- ✅ Status shows "Active"
- ✅ Enrolled date is today

**Validation Tests**:
- Try enrolling same student twice → Error: "Already enrolled"
- Try enrolling to full batch → Error: "Batch at full capacity"
- Try without selecting student → Error: "Student is required"
- Try without selecting batch → Error: "Batch is required"

---

### Test Case 7: Admin Views All Enrollments

**URL**: `https://education-management-system.test/admin/enrollments`

**Steps**:
1. Login as admin
2. Navigate to `/admin/enrollments`

**Expected Result**:
- ✅ Table shows all enrollments
- ✅ Columns: Student, Batch, Enrolled Date, Status, Actions
- ✅ Pagination shows (20 per page)
- ✅ Each row has Edit and Delete buttons

---

### Test Case 8: Admin Edits Enrollment Status

**URL**: `https://education-management-system.test/admin/enrollments/{id}/edit`

**Steps**:
1. Login as admin
2. Navigate to `/admin/enrollments`
3. Click "Edit" on an enrollment
4. Change Status from "Active" to "Completed"
5. Set Completion Date: Today's date
6. Click "Update Enrollment"

**Expected Result**:
- ✅ Redirects to enrollments list
- ✅ Success message: "Enrollment updated successfully"
- ✅ Status now shows "Completed"
- ✅ Completion date is saved

**Test Different Statuses**:
- Active → Completed (with date)
- Active → Dropped (with date)
- Active → Transferred (with date)

---

### Test Case 9: Admin Deletes Enrollment

**URL**: `https://education-management-system.test/admin/enrollments`

**Steps**:
1. Login as admin
2. Navigate to `/admin/enrollments`
3. Click "Delete" on an enrollment
4. Confirm deletion

**Expected Result**:
- ✅ Confirmation dialog appears
- ✅ Enrollment is deleted
- ✅ Success message shown
- ✅ Enrollment no longer in list

---

### Test Case 10: Bulk Enroll Students

**URL**: `https://education-management-system.test/admin/enrollments/bulk-enroll`

**Steps**:
1. Login as admin
2. Send POST request with:
   ```json
   {
     "batch_id": 1,
     "student_ids": [1, 2, 3, 4, 5]
   }
   ```

**Expected Result**:
- ✅ Success message: "Enrolled X students. Skipped Y (already enrolled)."
- ✅ All students enrolled to batch
- ✅ Duplicates skipped

---

## 3️⃣ TESTING TEACHER ASSIGNMENT

### Prerequisites
- Admin account
- Multiple teacher accounts
- Multiple batch records

### Test Case 11: Admin Views Batch Assignments

**URL**: `https://education-management-system.test/admin/batch-assignments`

**Steps**:
1. Login as admin
2. Navigate to `/admin/batch-assignments`

**Expected Result**:
- ✅ Table shows all batches
- ✅ Columns: Batch Name, Subject, Assigned Teacher, Students, Status, Actions
- ✅ Shows "Unassigned" for batches without teacher
- ✅ Shows teacher name for assigned batches
- ✅ Shows student count and capacity

---

### Test Case 12: Admin Assigns Teacher to Batch

**URL**: `https://education-management-system.test/admin/batch-assignments/{id}/edit`

**Steps**:
1. Login as admin
2. Navigate to `/admin/batch-assignments`
3. Click "Assign" on a batch
4. Select a teacher from dropdown
5. Click "Assign Teacher"

**Expected Result**:
- ✅ Redirects to batch assignments list
- ✅ Success message: "Teacher assigned successfully"
- ✅ Batch now shows assigned teacher
- ✅ Teacher can now see this batch

**Validation Tests**:
- Try assigning inactive teacher → Error: "User is not a teacher"
- Try assigning non-teacher user → Error: "User is not a teacher"

---

### Test Case 13: Admin Unassigns Teacher

**URL**: `https://education-management-system.test/admin/batch-assignments`

**Steps**:
1. Login as admin
2. Navigate to `/admin/batch-assignments`
3. Find a batch with assigned teacher
4. Click "Unassign"
5. Confirm

**Expected Result**:
- ✅ Success message: "Teacher unassigned"
- ✅ Batch now shows "Unassigned"
- ✅ Teacher no longer sees this batch

---

### Test Case 14: View Teacher's Batches

**URL**: `https://education-management-system.test/admin/batch-assignments/{teacher}/batches`

**Steps**:
1. Login as admin
2. Navigate to `/admin/batch-assignments`
3. Click on teacher name or use URL with teacher ID

**Expected Result**:
- ✅ Shows all batches assigned to that teacher
- ✅ Shows batch details (subject, schedule, students)
- ✅ Pagination if many batches

---

## 4️⃣ INTEGRATION TESTS

### Test Case 15: Complete Workflow

**Scenario**: Set up a class and have a student ask a doubt

**Steps**:
1. **Admin Setup**:
   - Create batch "Physics 101"
   - Assign Teacher "Dr. Smith"
   - Enroll Student "John"

2. **Student Action**:
   - Login as John
   - Go to `/student/doubts`
   - Ask doubt: "What is Newton's first law?"
   - Submit

3. **Teacher Action**:
   - Login as Dr. Smith
   - Go to `/teacher/doubts`
   - See John's doubt
   - Answer: "An object at rest stays at rest..."
   - Submit

4. **Student Verification**:
   - Login as John
   - Go to `/student/doubts`
   - See answered doubt

**Expected Result**:
- ✅ All steps complete successfully
- ✅ Doubt flows from pending to answered
- ✅ Student sees teacher's answer

---

## 5️⃣ PERMISSION TESTS

### Test Case 16: Student Can't Access Admin Features

**Steps**:
1. Login as student
2. Try to access `/admin/enrollments`
3. Try to access `/admin/batch-assignments`

**Expected Result**:
- ✅ Access denied (403 or redirect)

---

### Test Case 17: Teacher Can't Manage Enrollments

**Steps**:
1. Login as teacher
2. Try to access `/admin/enrollments`

**Expected Result**:
- ✅ Access denied

---

### Test Case 18: Teacher Can Only See Own Doubts

**Steps**:
1. Login as Teacher A
2. Go to `/teacher/doubts`
3. Should only see doubts from Teacher A's batches

**Expected Result**:
- ✅ Only doubts from assigned batches visible
- ✅ Can't see doubts from other teachers' batches

---

## 6️⃣ ERROR HANDLING TESTS

### Test Case 19: Invalid Batch Selection

**Steps**:
1. Student tries to ask doubt in batch they're not enrolled in
2. Submit form

**Expected Result**:
- ✅ Error: "You are not enrolled in this batch"

---

### Test Case 20: File Upload Errors

**Steps**:
1. Try uploading PDF instead of image
2. Try uploading 10MB image
3. Try uploading corrupted image

**Expected Result**:
- ✅ Error: "File must be an image"
- ✅ Error: "File too large"
- ✅ Error: "Invalid image file"

---

## 📋 Test Checklist

### Doubt System
- [ ] Student can ask doubt
- [ ] Student can attach image
- [ ] Teacher can answer doubt
- [ ] Student can see answer
- [ ] Student can delete doubt
- [ ] Validation works (required fields)
- [ ] File upload validation works
- [ ] Authorization works (student can't answer)

### Enrollment Management
- [ ] Admin can create enrollment
- [ ] Duplicate prevention works
- [ ] Capacity checking works
- [ ] Admin can edit status
- [ ] Admin can delete enrollment
- [ ] Bulk enroll works
- [ ] Pagination works
- [ ] Authorization works

### Teacher Assignment
- [ ] Admin can view batches
- [ ] Admin can assign teacher
- [ ] Admin can unassign teacher
- [ ] Teacher can see assigned batches
- [ ] Only active teachers can be assigned
- [ ] Authorization works

### Integration
- [ ] Complete workflow works
- [ ] Permissions enforced
- [ ] Error handling works
- [ ] Validation works

---

## 🐛 Debugging Tips

### Check Database
```sql
-- View all doubts
SELECT * FROM doubts;

-- View all enrollments
SELECT * FROM enrollments;

-- View batch-teacher assignments
SELECT id, name, teacher_id FROM batches;
```

### Check Logs
```bash
tail -f storage/logs/laravel.log
```

### Check Permissions
```php
// In tinker
$user = User::find(1);
$user->can('enrollments.view');
$user->hasRole('admin');
```

### Test Routes
```bash
php artisan route:list | grep doubt
php artisan route:list | grep enrollment
php artisan route:list | grep batch-assignment
```

---

## ✅ Success Criteria

All tests pass when:
- ✅ Students can ask doubts with attachments
- ✅ Teachers can answer doubts in their batches
- ✅ Admins can manage enrollments
- ✅ Admins can assign teachers
- ✅ All validations work
- ✅ All permissions enforced
- ✅ No errors in logs
- ✅ Database records created correctly

---

## 🎉 You're Ready to Test!

Start with Test Case 1 and work through all 20 test cases to ensure everything works correctly.
