# Teacher Leave Request - Quick Reference Guide

## 🚀 Quick Start

### Access the Feature
1. Login as teacher: `teacher@example.com` / `password`
2. Click **"Leave Request"** in navigation
3. Start managing your leaves!

## 📋 Main Routes

| Route | URL | Purpose |
|-------|-----|---------|
| Index | `/teacher/leave-request` | View all requests |
| Create | `/teacher/leave-request/create` | Submit new request |
| Show | `/teacher/leave-request/{id}` | View details |
| Edit | `/teacher/leave-request/{id}/edit` | Edit pending request |
| Availability | `/teacher/availability` | Check availability |

## 🎯 Key Features

### 1. Submit Leave Request
```
Path: /teacher/leave-request/create
Fields:
  - Leave Type (Sick, Casual, Emergency, Personal, Other)
  - Start Date (today or later)
  - End Date (after start date)
  - Reason (10-500 characters)
Status: Pending (awaiting admin approval)
```

### 2. View All Requests
```
Path: /teacher/leave-request
Shows:
  - All your leave requests
  - Status (Pending, Approved, Rejected)
  - Duration in days
  - Quick actions (View, Edit, Cancel)
  - Statistics dashboard
```

### 3. View Request Details
```
Path: /teacher/leave-request/{id}
Shows:
  - Full request information
  - Status with color coding
  - Admin remarks (if any)
  - Approval details
  - Edit/Cancel buttons (if pending)
```

### 4. Edit Pending Request
```
Path: /teacher/leave-request/{id}/edit
Allowed: Only for pending requests
Can Edit:
  - Leave type
  - Start date
  - End date
  - Reason
```

### 5. Check Availability
```
Path: /teacher/availability
Shows:
  - Upcoming approved leaves
  - Classes affected by leave
  - Leave duration and type
  - Batch names and dates
```

## 📊 Leave Types

| Type | Use Case |
|------|----------|
| **Sick** | Medical/health reasons |
| **Casual** | Personal reasons |
| **Emergency** | Urgent situations |
| **Personal** | Personal matters |
| **Other** | Other reasons |

## 🔄 Request Status Flow

```
Pending → Approved ✓
       ↘ Rejected ✗
```

- **Pending**: Awaiting admin review (can edit/cancel)
- **Approved**: Admin approved (cannot edit)
- **Rejected**: Admin rejected (cannot edit)

## 📅 Date Rules

- **Start Date**: Must be today or later
- **End Date**: Must be after or equal to start date
- **Duration**: Calculated automatically
- **Format**: YYYY-MM-DD

## ✅ Validation Rules

| Field | Rules |
|-------|-------|
| Type | Required, must be valid type |
| Start Date | Required, date, ≥ today |
| End Date | Required, date, ≥ start date |
| Reason | Required, 10-500 characters |

## 🎨 Status Colors

| Status | Color | Meaning |
|--------|-------|---------|
| Pending | 🟡 Yellow | Awaiting approval |
| Approved | 🟢 Green | Approved by admin |
| Rejected | 🔴 Red | Rejected by admin |

## 📱 Navigation

### Desktop Menu
```
Leave Request
├── View all requests
├── Request new leave
└── Check availability
```

### Mobile Menu
```
Leave Request (same as desktop)
```

## 🔐 Permissions

| Action | Permission |
|--------|-----------|
| View own requests | ✅ Yes |
| Create request | ✅ Yes |
| Edit pending request | ✅ Yes |
| Edit approved request | ❌ No |
| Cancel pending request | ✅ Yes |
| View availability | ✅ Yes |
| View others' requests | ❌ No |

## 💾 Database

### Table: teacher_leaves
```
Columns:
  - id (Primary Key)
  - teacher_id (Your ID)
  - branch_id (Your branch)
  - start_date
  - end_date
  - type
  - reason
  - status
  - admin_remarks
  - approved_by
  - approved_at
  - created_at
  - updated_at
```

## 🔍 Sample Data

Three sample leaves are pre-loaded:

1. **Approved Casual Leave**
   - Dates: 5-7 days from now
   - Status: ✅ Approved
   - Duration: 3 days

2. **Pending Sick Leave**
   - Dates: 15-16 days from now
   - Status: ⏳ Pending
   - Duration: 2 days

3. **Approved Emergency Leave**
   - Dates: Past dates
   - Status: ✅ Approved
   - Duration: 2 days

## 🛠️ Common Tasks

### Submit a Leave Request
1. Click "Leave Request" → "+ Request Leave"
2. Select leave type
3. Choose start and end dates
4. Write reason (min 10 chars)
5. Click "Submit Request"

### Edit a Pending Request
1. Click "Leave Request"
2. Find pending request
3. Click "Edit"
4. Update details
5. Click "Update Request"

### Cancel a Pending Request
1. Click "Leave Request"
2. Find pending request
3. Click "View"
4. Click "Cancel Request"
5. Confirm cancellation

### Check Affected Classes
1. Click "Leave Request"
2. Click "Check Schedule"
3. View approved leaves
4. See affected classes

## ⚠️ Important Notes

- ✅ Only pending requests can be edited
- ✅ Only pending requests can be cancelled
- ✅ Approved leaves cannot be modified
- ✅ Dates must be in future (except past leaves)
- ✅ Reason must be at least 10 characters
- ✅ Admin will review and approve/reject

## 🆘 Troubleshooting

### Issue: Can't edit request
**Solution**: Only pending requests can be edited. Approved/rejected requests are locked.

### Issue: Date validation error
**Solution**: Ensure start date is today or later, and end date is after start date.

### Issue: Reason too short
**Solution**: Reason must be at least 10 characters long.

### Issue: Leave not showing in availability
**Solution**: Only approved leaves show in availability. Pending requests don't appear.

### Issue: Classes not showing as affected
**Solution**: Ensure you have batches assigned and the leave dates match class schedule.

## 📞 Support

For issues or questions:
1. Check this quick reference
2. Read TEACHER_LEAVE_FEATURE.md for detailed docs
3. Contact admin support

## 🎓 Learning Resources

- **TEACHER_LEAVE_FEATURE.md** - Complete documentation
- **LEAVE_FEATURE_SUMMARY.md** - Feature overview
- **LEAVE_IMPLEMENTATION_CHECKLIST.md** - Implementation details

## 📊 Statistics

Your dashboard shows:
- **Pending**: Requests awaiting approval
- **Approved**: Approved requests
- **Rejected**: Rejected requests

## 🔗 Related Features

- Attendance Marking
- Batch Management
- Schedule Viewing
- Availability Calendar

## 💡 Tips & Tricks

1. **Plan Ahead**: Submit leave requests early
2. **Check Schedule**: Always check affected classes
3. **Detailed Reason**: Provide clear reason for approval
4. **Keep Records**: Save approval confirmations
5. **Update Early**: Edit requests before approval

## 📈 Future Features

Coming soon:
- Admin approval interface
- Email notifications
- Substitute teacher assignment
- Leave balance tracking
- Calendar view
- Leave reports

---

**Last Updated**: January 17, 2026
**Version**: 1.0
**Status**: ✅ Active and Ready to Use
