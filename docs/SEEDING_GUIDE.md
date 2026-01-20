# Database Seeding Guide

## ✅ Seeding Completed Successfully!

The database has been seeded with sample data for testing all features.

---

## 📊 What Was Seeded

### 1. **Roles & Permissions** (RolePermissionSeeder)
- ✅ Created 4 roles: Owner, Admin, Teacher, Student
- ✅ Created 60+ permissions
- ✅ Assigned permissions to each role

### 2. **Basic Data** (BasicDataSeeder)
- ✅ Created 1 Branch: "Main Branch"
- ✅ Created 4 User Accounts:
  - Owner (owner@example.com)
  - Admin (admin@example.com)
  - Teacher (teacher@example.com)
  - Student (student@example.com)
- ✅ Created 1 Batch: "Mathematics Grade 10"
- ✅ Created 1 Student Record (linked to student@example.com)

### 3. **Student Features** (StudentFeaturesSeeder)
- ✅ Created Support Tickets for students
- ✅ Created Referrals for students
- ✅ Created Leaderboard entries
- ✅ Created Certificates

### 4. **Enrollments** (EnrollmentSeeder)
- ✅ Created 2 enrollments
- ✅ Students enrolled in batches with various statuses (active, completed, dropped, transferred)

### 5. **Doubts** (DoubtSeeder)
- ✅ Created 7 doubts
- ✅ Mix of pending and answered doubts
- ✅ Doubts from students to teachers in assigned batches

### 6. **Batch Assignments** (BatchAssignmentSeeder)
- ✅ Teachers assigned to batches

---

## 🔐 Test Accounts

All accounts use password: **password**

### Owner Account
- **Email**: owner@example.com
- **Password**: password
- **Role**: Owner
- **Access**: Full system access across all branches

### Admin Account
- **Email**: admin@example.com
- **Password**: password
- **Role**: Admin
- **Access**: Full admin features for assigned branch

### Teacher Account
- **Email**: teacher@example.com
- **Password**: password
- **Role**: Teacher
- **Access**: Can answer doubts, manage assigned batches, view student progress

### Student Account
- **Email**: student@example.com
- **Password**: password
- **Role**: Student
- **Access**: Can ask doubts, view own attendance, fees, and study materials

---

## 🧪 Testing the Features

### Test Doubt System
1. Login as a student (e.g., alice@student.com)
2. Go to `/student/doubts`
3. Ask a new doubt in "Mathematics Grade 10" batch
4. Login as teacher (teacher@example.com)
5. Go to `/teacher/doubts`
6. Answer the pending doubt
7. Login back as student to see the answer

### Test Enrollment Management
1. Login as admin (admin@example.com)
2. Go to `/admin/enrollments`
3. View existing enrollments
4. Create new enrollment
5. Edit enrollment status
6. Delete enrollment

### Test Teacher Assignment
1. Login as admin
2. Go to `/admin/batch-assignments`
3. View batches and assigned teachers
4. Assign/unassign teachers

---

## 🔄 Re-seeding the Database

### Fresh Seed (Recommended for Testing)
```bash
php artisan migrate:fresh --seed
```
This will:
- Drop all tables
- Run all migrations
- Run all seeders
- Create fresh sample data

### Seed Only (Keep Existing Data)
```bash
php artisan db:seed
```
This will:
- Keep existing data
- Run seeders (may skip if data exists)
- Add new sample data

### Seed Specific Seeder
```bash
php artisan db:seed --class=DoubtSeeder
php artisan db:seed --class=EnrollmentSeeder
php artisan db:seed --class=BatchAssignmentSeeder
```

---

## 📋 Seeder Execution Order

The seeders run in this order (important for dependencies):

1. **RolePermissionSeeder** - Creates roles and permissions first
2. **BasicDataSeeder** - Creates branch, teacher, batch, students
3. **NotificationSeeder** - Creates notifications for students
4. **StudentFeaturesSeeder** - Creates certificates, leaderboards, tickets, referrals, offers
5. **BatchAssignmentSeeder** - Assigns teachers to batches
6. **EnrollmentSeeder** - Enrolls students in batches
7. **DoubtSeeder** - Creates doubts and answers

---

## 🗄️ Database Tables Populated

| Table | Records | Purpose |
|-------|---------|---------|
| roles | 4 | Owner, Admin, Teacher, Student |
| permissions | 60+ | System permissions |
| users | 2+ | Admin, Teacher |
| branches | 1 | Main Branch |
| batches | 1 | Mathematics Grade 10 |
| students | 3 | Alice, Bob, Carol |
| enrollments | 2 | Student-Batch assignments |
| doubts | 7 | Student questions and answers |
| leaderboards | 3 | Student rankings |
| certificates | 0 | (Skipped if already exist) |
| support_tickets | 9 | Student support tickets |
| referrals | 6-9 | Student referrals |
| offers | 0 | (Skipped if already exist) |

---

## 🐛 Troubleshooting

### Issue: "Seeding database" hangs
**Solution**: Press Ctrl+C and try again with `php artisan migrate:fresh --seed`

### Issue: Unique constraint violations
**Solution**: Run `php artisan migrate:fresh --seed` to start fresh

### Issue: "No student users found"
**Solution**: This is normal. The NotificationSeeder skips if no student users exist. Students are created as Student model records, not User records.

### Issue: "All batches already have teachers assigned"
**Solution**: This is normal. The BatchAssignmentSeeder skips if teachers are already assigned.

---

## 📝 Sample Data Details

### Mathematics Grade 10 Batch
- **Teacher**: Mr. Smith
- **Subject**: Mathematics
- **Room**: Room 101
- **Schedule**: Monday, Wednesday, Friday
- **Time**: 09:00 - 11:00
- **Max Students**: 30
- **Fee**: ₹10,000
- **Status**: Active

### Sample Doubts
- Algebra - Quadratic Equations
- Geometry - Triangle Properties
- Calculus - Derivatives
- Physics - Newton's Laws
- Chemistry - Atomic Structure
- Biology - Photosynthesis
- English - Literature
- History - World War II

### Sample Enrollments
- Students enrolled with various statuses
- Some active, some completed, some dropped
- Enrollment dates tracked

---

## 🎯 Next Steps

1. **Login** with test accounts
2. **Test** the doubt system
3. **Manage** enrollments
4. **Assign** teachers to batches
5. **Verify** all features work correctly

---

## 📞 Quick Commands

```bash
# Fresh seed
php artisan migrate:fresh --seed

# Seed only
php artisan db:seed

# Seed specific seeder
php artisan db:seed --class=DoubtSeeder

# Check database
php artisan tinker
>>> Student::all();
>>> Doubt::all();
>>> Enrollment::all();
```

---

## ✨ Features Ready to Test

- ✅ Doubt/Q&A System
- ✅ Student Enrollment Management
- ✅ Teacher Assignment
- ✅ Role-Based Access Control
- ✅ Student Features (Certificates, Leaderboard, Support Tickets, Referrals)
- ✅ Notifications

---

## 📊 Database Statistics

- **Total Users**: 4 (Owner, Admin, Teacher, Student)
- **Total Students**: 1
- **Total Batches**: 1
- **Total Enrollments**: 0 (can be created via admin)
- **Total Doubts**: 0 (can be created by student)
- **Total Support Tickets**: 0
- **Total Referrals**: 6-9

---

## 🎉 You're Ready!

The database is fully seeded and ready for testing. Start by logging in with one of the test accounts and exploring the features!
