# System Architecture
## Education Management System

---

## 🏗️ High-Level Architecture

```
┌─────────────────────────────────────────────────────────────┐
│                    USER INTERFACE LAYER                      │
│  ┌──────────────┬──────────────┬──────────────┬────────────┐ │
│  │   Student    │   Teacher    │    Admin     │   Owner    │ │
│  │  Dashboard   │  Dashboard   │  Dashboard   │ Dashboard  │ │
│  └──────────────┴──────────────┴──────────────┴────────────┘ │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                   APPLICATION LAYER                          │
│  ┌──────────────────────────────────────────────────────┐   │
│  │              Laravel Controllers                      │   │
│  │  ┌─────────────┬──────────────┬──────────────────┐   │   │
│  │  │  Student    │   Teacher    │     Admin        │   │   │
│  │  │ Controllers │ Controllers  │  Controllers     │   │   │
│  │  └─────────────┴──────────────┴──────────────────┘   │   │
│  └──────────────────────────────────────────────────────┘   │
│  ┌──────────────────────────────────────────────────────┐   │
│  │              Business Logic Layer                     │   │
│  │  ┌─────────────┬──────────────┬──────────────────┐   │   │
│  │  │ Assignment  │  Attendance  │  Support         │   │   │
│  │  │  Services   │  Services    │  Services        │   │   │
│  │  └─────────────┴──────────────┴──────────────────┘   │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                    DATA ACCESS LAYER                         │
│  ┌──────────────────────────────────────────────────────┐   │
│  │              Eloquent Models                         │   │
│  │  ┌──────────┬──────────┬──────────┬──────────────┐   │   │
│  │  │ Student  │ Teacher  │ Batch    │ Assignment   │   │   │
│  │  │ Attendance│ Doubt   │ Fee      │ Support      │   │   │
│  │  └──────────┴──────────┴──────────┴──────────────┘   │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
                            ↓
┌─────────────────────────────────────────────────────────────┐
│                   DATABASE LAYER                             │
│  ┌──────────────────────────────────────────────────────┐   │
│  │              MySQL Database                          │   │
│  │  ┌──────────┬──────────┬──────────┬──────────────┐   │   │
│  │  │ Academic │ Support  │ Financial│ System       │   │   │
│  │  │ Tables   │ Tables   │ Tables   │ Tables       │   │   │
│  │  └──────────┴──────────┴──────────┴──────────────┘   │   │
│  └──────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────┘
```

---

## 📊 Data Flow Architecture

```
┌─────────────┐
│   Browser   │
└──────┬──────┘
       │ HTTP Request
       ↓
┌─────────────────────────────────────┐
│   Laravel Router (routes/web.php)   │
└──────┬──────────────────────────────┘
       │ Route Matching
       ↓
┌─────────────────────────────────────┐
│   Middleware Stack                  │
│  ├─ Authentication                  │
│  ├─ Authorization                   │
│  ├─ Branch Scope                    │
│  └─ CSRF Protection                 │
└──────┬──────────────────────────────┘
       │ Validated Request
       ↓
┌─────────────────────────────────────┐
│   Controller Action                 │
│  ├─ Validate Input                  │
│  ├─ Call Services/Models            │
│  └─ Prepare Data                    │
└──────┬──────────────────────────────┘
       │ Data
       ↓
┌─────────────────────────────────────┐
│   Eloquent Models                   │
│  ├─ Query Database                  │
│  ├─ Apply Relationships             │
│  └─ Return Data                     │
└──────┬──────────────────────────────┘
       │ Database Query
       ↓
┌─────────────────────────────────────┐
│   MySQL Database                    │
│  ├─ Execute Query                   │
│  ├─ Fetch Results                   │
│  └─ Return Data                     │
└──────┬──────────────────────────────┘
       │ Results
       ↓
┌─────────────────────────────────────┐
│   Blade Template                    │
│  ├─ Render HTML                     │
│  ├─ Apply Styling                   │
│  └─ Generate Response               │
└──────┬──────────────────────────────┘
       │ HTML Response
       ↓
┌─────────────┐
│   Browser   │ Display Page
└─────────────┘
```

---

## 🗂️ Directory Structure

```
education-management-system/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Student/
│   │   │   │   ├── StudentDashboardController.php
│   │   │   │   ├── StudentPortalController.php
│   │   │   │   ├── AssignmentSubmissionController.php
│   │   │   │   └── UnifiedSupportController.php
│   │   │   ├── Teacher/
│   │   │   │   ├── TeacherDashboardController.php
│   │   │   │   ├── AttendanceController.php
│   │   │   │   └── AssignmentGradingController.php
│   │   │   ├── DashboardController.php
│   │   │   ├── StudentController.php
│   │   │   ├── BatchController.php
│   │   │   ├── AssignmentController.php
│   │   │   ├── DoubtController.php
│   │   │   └── FeeController.php
│   │   ├── Middleware/
│   │   │   ├── Authenticate.php
│   │   │   ├── BranchScope.php
│   │   │   └── CheckRole.php
│   │   └── Requests/
│   │       ├── StoreStudentRequest.php
│   │       └── UpdateStudentRequest.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Student.php
│   │   ├── Batch.php
│   │   ├── Branch.php
│   │   ├── Assignment.php
│   │   ├── AssignmentSubmission.php
│   │   ├── Attendance.php
│   │   ├── Doubt.php
│   │   ├── SupportTicket.php
│   │   ├── Fee.php
│   │   ├── FeeRecord.php
│   │   ├── Certificate.php
│   │   ├── Leaderboard.php
│   │   ├── Referral.php
│   │   ├── Lead.php
│   │   ├── Announcement.php
│   │   ├── Test.php
│   │   ├── TestAttempt.php
│   │   ├── StudyMaterial.php
│   │   └── Enrollment.php
│   └── Services/
│       ├── NotificationService.php
│       └── ReportService.php
├── database/
│   ├── migrations/
│   │   ├── 2024_01_01_000000_create_users_table.php
│   │   ├── 2024_01_01_000001_create_students_table.php
│   │   ├── 2024_01_01_000002_create_batches_table.php
│   │   ├── 2024_01_01_000003_create_assignments_table.php
│   │   ├── 2024_01_01_000004_create_attendances_table.php
│   │   ├── 2024_01_01_000005_create_fees_table.php
│   │   └── ... (more migrations)
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── UserSeeder.php
│       ├── StudentSeeder.php
│       ├── BatchSeeder.php
│       └── AssignmentSeeder.php
├── resources/
│   ├── views/
│   │   ├── student/
│   │   │   ├── dashboard.blade.php
│   │   │   ├── attendance-calendar.blade.php
│   │   │   ├── assignment-submit.blade.php
│   │   │   ├── doubts.blade.php
│   │   │   └── support/
│   │   │       └── unified-support.blade.php
│   │   ├── teacher/
│   │   │   ├── dashboard.blade.php
│   │   │   ├── assignments/
│   │   │   │   ├── index.blade.php
│   │   │   │   ├── grade.blade.php
│   │   │   │   └── submissions.blade.php
│   │   │   └── attendance/
│   │   │       ├── mark-attendance.blade.php
│   │   │       └── history.blade.php
│   │   ├── layouts/
│   │   │   ├── app.blade.php
│   │   │   ├── guest.blade.php
│   │   │   └── navigation.blade.php
│   │   ├── components/
│   │   │   ├── app-layout.blade.php
│   │   │   ├── nav-link.blade.php
│   │   │   └── application-logo.blade.php
│   │   └── ... (more views)
│   ├── css/
│   │   └── app.css
│   └── js/
│       └── app.js
├── routes/
│   ├── web.php
│   ├── api.php
│   └── auth.php
├── config/
│   ├── app.php
│   ├── database.php
│   ├── auth.php
│   └── ... (more configs)
├── storage/
│   ├── app/
│   │   ├── public/
│   │   │   ├── assignments/
│   │   │   ├── submissions/
│   │   │   ├── doubts/
│   │   │   └── materials/
│   │   └── logs/
│   └── framework/
├── tests/
│   ├── Feature/
│   │   ├── StudentTest.php
│   │   ├── TeacherTest.php
│   │   └── AdminTest.php
│   └── Unit/
│       ├── StudentModelTest.php
│       └── BatchModelTest.php
├── .env
├── .env.example
├── composer.json
├── package.json
├── artisan
├── vite.config.js
├── tailwind.config.js
└── README.md
```

---

## 🔄 Request/Response Cycle

### Student Assignment Submission Flow

```
1. Student clicks "Submit Assignment"
   ↓
2. Browser sends GET request to /student/assignment/{id}/submit
   ↓
3. AssignmentSubmissionController@create
   ├─ Verify student is enrolled
   ├─ Load assignment details
   └─ Return submission form
   ↓
4. Blade template renders form
   ├─ Display assignment info
   ├─ Show submission form
   └─ Include file upload
   ↓
5. Student fills form and submits
   ↓
6. Browser sends POST request to /student/assignment/{id}/submit
   ↓
7. AssignmentSubmissionController@store
   ├─ Validate input
   ├─ Handle file uploads
   ├─ Create AssignmentSubmission record
   └─ Redirect with success message
   ↓
8. Database stores submission
   ├─ Insert into assignment_submissions table
   ├─ Store file paths
   └─ Set status to 'submitted'
   ↓
9. Student redirected to assignments list
   ↓
10. Success message displayed
```

---

## 🔐 Security Architecture

```
┌─────────────────────────────────────────────────────────┐
│                  SECURITY LAYERS                         │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  Layer 1: HTTPS/TLS                                     │
│  ├─ Encrypted communication                             │
│  └─ Certificate validation                              │
│                                                          │
│  Layer 2: Authentication                                │
│  ├─ Login validation                                    │
│  ├─ Password hashing (bcrypt)                           │
│  └─ Session management                                  │
│                                                          │
│  Layer 3: Authorization                                 │
│  ├─ Role checking                                       │
│  ├─ Permission verification                             │
│  └─ Data isolation                                      │
│                                                          │
│  Layer 4: Input Validation                              │
│  ├─ Form validation                                     │
│  ├─ Type checking                                       │
│  └─ Sanitization                                        │
│                                                          │
│  Layer 5: CSRF Protection                               │
│  ├─ Token generation                                    │
│  ├─ Token validation                                    │
│  └─ Double-submit cookies                               │
│                                                          │
│  Layer 6: SQL Injection Prevention                       │
│  ├─ Parameterized queries                               │
│  ├─ ORM usage (Eloquent)                                │
│  └─ Input escaping                                      │
│                                                          │
│  Layer 7: XSS Prevention                                │
│  ├─ Output escaping                                     │
│  ├─ HTML encoding                                       │
│  └─ Content Security Policy                             │
│                                                          │
│  Layer 8: Audit Logging                                 │
│  ├─ User actions logged                                 │
│  ├─ Data changes tracked                                │
│  └─ Access logs maintained                              │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 📈 Database Schema Overview

```
┌─────────────────────────────────────────────────────────┐
│                  CORE TABLES                             │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  users                                                  │
│  ├─ id (PK)                                             │
│  ├─ name                                                │
│  ├─ email (UNIQUE)                                      │
│  ├─ password                                            │
│  ├─ branch_id (FK)                                      │
│  └─ timestamps                                          │
│                                                          │
│  students                                               │
│  ├─ id (PK)                                             │
│  ├─ branch_id (FK)                                      │
│  ├─ name                                                │
│  ├─ email                                               │
│  ├─ phone                                               │
│  ├─ status                                              │
│  └─ timestamps                                          │
│                                                          │
│  batches                                                │
│  ├─ id (PK)                                             │
│  ├─ branch_id (FK)                                      │
│  ├─ teacher_id (FK)                                     │
│  ├─ name                                                │
│  ├─ subject                                             │
│  ├─ days_of_week (JSON)                                 │
│  ├─ start_time                                          │
│  ├─ end_time                                            │
│  ├─ status                                              │
│  └─ timestamps                                          │
│                                                          │
│  enrollments                                            │
│  ├─ id (PK)                                             │
│  ├─ student_id (FK)                                     │
│  ├─ batch_id (FK)                                       │
│  ├─ enrolled_at                                         │
│  ├─ status                                              │
│  └─ timestamps                                          │
│                                                          │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                ACADEMIC TABLES                           │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  assignments                                            │
│  ├─ id (PK)                                             │
│  ├─ batch_id (FK)                                       │
│  ├─ teacher_id (FK)                                     │
│  ├─ title                                               │
│  ├─ description                                         │
│  ├─ due_date                                            │
│  ├─ max_marks                                           │
│  ├─ status                                              │
│  └─ timestamps                                          │
│                                                          │
│  assignment_submissions                                 │
│  ├─ id (PK)                                             │
│  ├─ assignment_id (FK)                                  │
│  ├─ student_id (FK)                                     │
│  ├─ content                                             │
│  ├─ attachments (JSON)                                  │
│  ├─ submitted_at                                        │
│  ├─ marks_obtained                                      │
│  ├─ feedback                                            │
│  ├─ status                                              │
│  └─ timestamps                                          │
│                                                          │
│  attendances                                            │
│  ├─ id (PK)                                             │
│  ├─ student_id (FK)                                     │
│  ├─ batch_id (FK)                                       │
│  ├─ date                                                │
│  ├─ status (present/absent/late/excused)                │
│  ├─ marked_by (FK)                                      │
│  ├─ notes                                               │
│  └─ timestamps                                          │
│                                                          │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                SUPPORT TABLES                            │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  doubts                                                 │
│  ├─ id (PK)                                             │
│  ├─ student_id (FK)                                     │
│  ├─ batch_id (FK)                                       │
│  ├─ subject                                             │
│  ├─ question                                            │
│  ├─ answer                                              │
│  ├─ answered_by (FK)                                    │
│  ├─ status (pending/answered)                           │
│  └─ timestamps                                          │
│                                                          │
│  support_tickets                                        │
│  ├─ id (PK)                                             │
│  ├─ student_id (FK)                                     │
│  ├─ ticket_number (UNIQUE)                              │
│  ├─ subject                                             │
│  ├─ description                                         │
│  ├─ category                                            │
│  ├─ priority                                            │
│  ├─ status                                              │
│  ├─ assigned_to (FK)                                    │
│  └─ timestamps                                          │
│                                                          │
└─────────────────────────────────────────────────────────┘

┌─────────────────────────────────────────────────────────┐
│                FINANCIAL TABLES                          │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  fees                                                   │
│  ├─ id (PK)                                             │
│  ├─ branch_id (FK)                                      │
│  ├─ batch_id (FK)                                       │
│  ├─ name                                                │
│  ├─ amount                                              │
│  ├─ type (monthly/quarterly/yearly/one-time)            │
│  ├─ applicable_to (batch/student)                       │
│  ├─ status                                              │
│  └─ timestamps                                          │
│                                                          │
│  fee_records                                            │
│  ├─ id (PK)                                             │
│  ├─ student_id (FK)                                     │
│  ├─ fee_id (FK)                                         │
│  ├─ amount                                              │
│  ├─ paid_amount                                         │
│  ├─ due_date                                            │
│  ├─ payment_date                                        │
│  ├─ status (pending/paid/overdue)                       │
│  └─ timestamps                                          │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 🔌 Integration Points

```
┌─────────────────────────────────────────────────────────┐
│              EXTERNAL INTEGRATIONS                       │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  Email Service                                          │
│  ├─ Notifications                                       │
│  ├─ Announcements                                       │
│  └─ Reports                                             │
│                                                          │
│  File Storage                                           │
│  ├─ Local storage                                       │
│  ├─ Cloud storage (S3)                                  │
│  └─ CDN integration                                     │
│                                                          │
│  Payment Gateway                                        │
│  ├─ Fee collection                                      │
│  ├─ Payment processing                                  │
│  └─ Receipt generation                                  │
│                                                          │
│  SMS Service                                            │
│  ├─ Notifications                                       │
│  ├─ Alerts                                              │
│  └─ Reminders                                           │
│                                                          │
│  Analytics                                              │
│  ├─ User tracking                                       │
│  ├─ Performance metrics                                 │
│  └─ Usage reports                                       │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 🚀 Deployment Architecture

```
┌─────────────────────────────────────────────────────────┐
│                  PRODUCTION SETUP                        │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  Load Balancer                                          │
│  ├─ Nginx/Apache                                        │
│  └─ SSL/TLS termination                                 │
│         ↓                                                │
│  Application Servers (Multiple)                         │
│  ├─ PHP-FPM                                             │
│  ├─ Laravel Application                                 │
│  └─ Session management                                  │
│         ↓                                                │
│  Database Server                                        │
│  ├─ MySQL Master                                        │
│  ├─ MySQL Replicas                                      │
│  └─ Backup system                                       │
│         ↓                                                │
│  Cache Layer                                            │
│  ├─ Redis                                               │
│  ├─ Memcached                                           │
│  └─ Query caching                                       │
│         ↓                                                │
│  File Storage                                           │
│  ├─ Local storage                                       │
│  ├─ S3 backup                                           │
│  └─ CDN distribution                                    │
│         ↓                                                │
│  Monitoring & Logging                                   │
│  ├─ Error tracking                                      │
│  ├─ Performance monitoring                              │
│  └─ Log aggregation                                     │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 📊 Performance Optimization

```
┌─────────────────────────────────────────────────────────┐
│            OPTIMIZATION STRATEGIES                       │
├─────────────────────────────────────────────────────────┤
│                                                          │
│  Database Optimization                                  │
│  ├─ Indexes on frequently queried columns               │
│  ├─ Query optimization                                  │
│  ├─ Connection pooling                                  │
│  └─ Caching queries                                     │
│                                                          │
│  Application Optimization                              │
│  ├─ Eager loading relationships                         │
│  ├─ Pagination for large datasets                       │
│  ├─ Lazy loading where appropriate                      │
│  └─ Service caching                                     │
│                                                          │
│  Frontend Optimization                                  │
│  ├─ CSS minification                                    │
│  ├─ JavaScript bundling                                 │
│  ├─ Image optimization                                  │
│  └─ Lazy loading images                                 │
│                                                          │
│  Infrastructure Optimization                           │
│  ├─ CDN for static assets                               │
│  ├─ Compression (gzip)                                  │
│  ├─ HTTP/2 support                                      │
│  └─ Server-side caching                                 │
│                                                          │
└─────────────────────────────────────────────────────────┘
```

---

## 🎯 Conclusion

This architecture provides:
- ✅ Scalable design
- ✅ Secure implementation
- ✅ High performance
- ✅ Easy maintenance
- ✅ Future extensibility

---

**Last Updated**: January 18, 2026  
**Version**: 2.0  
**Status**: Production Ready ✅
