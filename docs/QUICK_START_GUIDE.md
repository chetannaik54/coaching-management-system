# Quick Start Guide - Doubt System & Enrollment Management

## 🎯 What Was Built

### 1. **Doubt/Q&A System** - Teachers can answer student questions
### 2. **Student Enrollment** - Assign students to batches
### 3. **Teacher Assignment** - Assign teachers to batches

---

## 🚀 Getting Started

### Step 1: Ensure Permissions are Set Up
The system uses Spatie Permission package. Make sure these permissions exist in your database:
- `enrollments.view`, `enrollments.create`, `enrollments.edit`, `enrollments.delete`
- `batches.view`, `batches.edit`

### Step 2: Access the Features

#### **For Students - Ask a Doubt**
```
URL: https://education-management-system.test/student/doubts
```
- Fill the form with your question
- Optionally attach images
- Submit and wait for teacher response

#### **For Teachers - Answer Doubts**
```
URL: https://education-management-system.test/teacher/doubts
```
- See all pending doubts from your students
- Click on each doubt and provide an answer
- Answered doubts appear in the "Answered Doubts" section

#### **For Admins - Manage Enrollments**
```
URL: https://education-management-system.test/admin/enrollments
```
- Create new enrollments (assign students to batches)
- Edit enrollment status (active, completed, dropped, transferred)
- Delete enrollments

#### **For Admins - Assign Teachers**
```
URL: https://education-management-system.test/admin/batch-assignments
```
- View all batches and their assigned teachers
- Click "Assign" to assign a teacher to a batch
- Click "Unassign" to remove a teacher

---

## 📋 Database Tables Used

| Table | Purpose |
|-------|---------|
| `doubts` | Stores student questions and teacher answers |
| `enrollments` | Links students to batches |
| `batches` | Represents classes/batches |
| `students` | Student information |
| `users` | Teachers and admins |

---

## 🔐 Permissions & Roles

| Role | Can Do |
|------|--------|
| **Student** | Ask doubts, view own doubts, delete own doubts |
| **Teacher** | Answer doubts in assigned batches, view pending doubts |
| **Admin** | Manage enrollments, assign teachers, view all doubts |
| **Owner** | Full access to all features |

---

## 📁 Files Created/Modified

### New Controllers:
- `app/Http/Controllers/DoubtController.php`
- `app/Http/Controllers/EnrollmentController.php`
- `app/Http/Controllers/BatchAssignmentController.php`

### New Views:
- `resources/views/enrollments/index.blade.php`
- `resources/views/enrollments/create.blade.php`
- `resources/views/enrollments/edit.blade.php`
- `resources/views/batch-assignments/index.blade.php`
- `resources/views/batch-assignments/edit.blade.php`

### Modified Views:
- `resources/views/student/doubts.blade.php` - Added functional form
- `resources/views/teacher/doubts.blade.php` - Added answer form

### Modified Routes:
- `routes/web.php` - Added doubt and enrollment routes

---

## 🔧 API Endpoints

### Doubt Management
```
POST   /student/doubts                    - Submit a doubt
GET    /student/doubts/{doubt}            - View doubt details
DELETE /student/doubts/{doubt}            - Delete doubt
POST   /teacher/doubts/{doubt}/answer     - Answer a doubt
```

### Enrollment Management
```
GET    /admin/enrollments                 - List enrollments
GET    /admin/enrollments/create          - Create form
POST   /admin/enrollments                 - Store enrollment
GET    /admin/enrollments/{id}/edit       - Edit form
PUT    /admin/enrollments/{id}            - Update enrollment
DELETE /admin/enrollments/{id}            - Delete enrollment
POST   /admin/enrollments/bulk-enroll     - Bulk enroll
```

### Batch Assignment
```
GET    /admin/batch-assignments           - List batches
GET    /admin/batch-assignments/{id}/edit - Assign form
PUT    /admin/batch-assignments/{id}      - Update assignment
DELETE /admin/batch-assignments/{id}      - Unassign teacher
GET    /admin/batch-assignments/{teacher}/batches - Teacher's batches
```

---

## ✅ Features Included

### Doubt System:
- ✅ Students ask questions with optional image attachments
- ✅ Teachers answer doubts from their batches
- ✅ Track who answered and when
- ✅ Enrollment validation (can only ask in enrolled batches)
- ✅ File storage for attachments
- ✅ Pagination for large lists

### Enrollment System:
- ✅ Enroll students to batches
- ✅ Batch capacity checking
- ✅ Track enrollment dates
- ✅ Support multiple statuses (active, completed, dropped, transferred)
- ✅ Bulk enrollment capability
- ✅ Prevent duplicate enrollments

### Teacher Assignment:
- ✅ Assign teachers to batches
- ✅ View batch details (schedule, students, capacity)
- ✅ Unassign teachers
- ✅ View teacher's batches
- ✅ Only active teachers can be assigned

---

## 🐛 Troubleshooting

### Issue: "Unauthorized" error
**Solution:** Check that the user has the required permission. Admins need `enrollments.view`, `enrollments.create`, etc.

### Issue: "Student not found"
**Solution:** Make sure the user has a corresponding Student record with matching email.

### Issue: File upload fails
**Solution:** Check that `storage/public/doubts/` directory exists and is writable.

### Issue: Teacher can't see doubts
**Solution:** Verify the teacher is assigned to the batch where the doubt was asked.

---

## 📞 Support

For issues or questions, check:
1. User has correct role and permissions
2. Student/Teacher records exist in database
3. Batch assignments are correct
4. File permissions on storage directory

---

## 🎓 Example Workflow

### Complete Student-Teacher Doubt Flow:

1. **Admin assigns teacher to batch**
   - Go to `/admin/batch-assignments`
   - Assign Teacher A to Math Batch

2. **Admin enrolls student to batch**
   - Go to `/admin/enrollments`
   - Enroll Student B to Math Batch

3. **Student asks a doubt**
   - Go to `/student/doubts`
   - Select Math Batch
   - Ask question about algebra
   - Submit

4. **Teacher answers doubt**
   - Go to `/teacher/doubts`
   - See pending doubt from Student B
   - Provide answer
   - Submit

5. **Student sees answer**
   - Go to `/student/doubts`
   - See answered doubt with teacher's response

---

## 📊 Database Schema

### Doubts Table
```sql
- id (primary key)
- student_id (foreign key)
- batch_id (foreign key)
- subject (string)
- question (text)
- attachments (json array)
- answer (text, nullable)
- answered_by (user_id, nullable)
- answered_at (timestamp, nullable)
- status (pending/answered)
- created_at, updated_at
```

### Enrollments Table
```sql
- id (primary key)
- student_id (foreign key)
- batch_id (foreign key)
- enrolled_at (date)
- completed_at (date, nullable)
- status (active/completed/dropped/transferred)
- notes (text, nullable)
- created_at, updated_at
```

---

## 🎉 You're All Set!

The system is ready to use. Start by:
1. Assigning teachers to batches
2. Enrolling students to batches
3. Having students ask doubts
4. Having teachers answer them
