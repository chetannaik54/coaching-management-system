# Student Features Implementation Guide

## Quick Start

### Step 1: Run Migrations
```bash
php artisan migrate
```

This will create 5 new tables:
- `certificates`
- `leaderboards`
- `support_tickets`
- `referrals`
- `offers`

### Step 2: Update Navigation
Edit `resources/views/layouts/navigation.blade.php` and add the menu items from `NAVIGATION_UPDATES.md`

### Step 3: Test Routes
Access the new student features:
- `/student/certificates` - View certificates
- `/student/leaderboard` - View leaderboard
- `/student/helpdesk` - View support tickets
- `/student/referral` - View referrals and offers

---

## File Structure

### Models (5 new models)
```
app/Models/
├── Certificate.php
├── Leaderboard.php
├── SupportTicket.php
├── Referral.php
└── Offer.php
```

### Migrations (5 new migrations)
```
database/migrations/
├── 2026_01_17_140000_create_certificates_table.php
├── 2026_01_17_140100_create_leaderboards_table.php
├── 2026_01_17_140200_create_referrals_table.php
├── 2026_01_17_140300_create_support_tickets_table.php
└── 2026_01_17_140400_create_offers_table.php
```

### Controller (1 new controller)
```
app/Http/Controllers/Student/
└── StudentFeaturesController.php
```

### Views (4 new feature pages)
```
resources/views/student/
├── certificates/
│   └── index.blade.php
├── leaderboard/
│   └── index.blade.php
├── support/
│   └── helpdesk.blade.php
└── referral/
    └── index.blade.php
```

### Routes
Added to `routes/web.php` in the student middleware group

---

## Database Schema

### Certificates Table
```sql
CREATE TABLE certificates (
    id BIGINT PRIMARY KEY,
    student_id BIGINT FOREIGN KEY,
    batch_id BIGINT FOREIGN KEY,
    certificate_number VARCHAR UNIQUE,
    title VARCHAR,
    description TEXT,
    issued_date DATE,
    expiry_date DATE,
    file_path VARCHAR,
    status ENUM('active', 'expired', 'revoked'),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Leaderboards Table
```sql
CREATE TABLE leaderboards (
    id BIGINT PRIMARY KEY,
    student_id BIGINT FOREIGN KEY,
    batch_id BIGINT FOREIGN KEY,
    points INT,
    rank INT,
    assignments_completed INT,
    tests_completed INT,
    average_score DECIMAL(5,2),
    attendance_percentage INT,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    UNIQUE(student_id, batch_id)
);
```

### Support Tickets Table
```sql
CREATE TABLE support_tickets (
    id BIGINT PRIMARY KEY,
    student_id BIGINT FOREIGN KEY,
    ticket_number VARCHAR UNIQUE,
    subject VARCHAR,
    description TEXT,
    category ENUM('technical', 'academic', 'billing', 'general'),
    priority ENUM('low', 'medium', 'high', 'urgent'),
    status ENUM('open', 'in_progress', 'resolved', 'closed'),
    assigned_to BIGINT FOREIGN KEY (users),
    resolution TEXT,
    resolved_at DATETIME,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Referrals Table
```sql
CREATE TABLE referrals (
    id BIGINT PRIMARY KEY,
    referrer_id BIGINT FOREIGN KEY (students),
    referred_student_id BIGINT FOREIGN KEY (students),
    referral_code VARCHAR UNIQUE,
    referred_email VARCHAR,
    referral_bonus DECIMAL(10,2),
    status ENUM('pending', 'converted', 'expired'),
    expiry_date DATE,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### Offers Table
```sql
CREATE TABLE offers (
    id BIGINT PRIMARY KEY,
    title VARCHAR,
    description TEXT,
    type ENUM('discount', 'cashback', 'free_course', 'bonus_points'),
    value DECIMAL(10,2),
    code VARCHAR UNIQUE,
    max_uses INT,
    current_uses INT,
    start_date DATE,
    end_date DATE,
    status ENUM('active', 'inactive', 'expired'),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

---

## Model Relationships

### Student Model
```php
public function certificates()
public function leaderboards()
public function supportTickets()
public function referrals()
public function referredBy()
```

### Certificate Model
```php
public function student()
public function batch()
```

### Leaderboard Model
```php
public function student()
public function batch()
```

### SupportTicket Model
```php
public function student()
public function assignedTo()
```

### Referral Model
```php
public function referrer()
public function referredStudent()
```

---

## Controller Methods

### StudentFeaturesController

#### certificates()
- Lists all certificates for the student
- Supports pagination
- Filters by status

#### leaderboard()
- Displays student's leaderboard entries
- Shows top performers
- Displays achievements

#### helpdesk()
- Lists all support tickets
- Shows ticket statistics
- Filters by status

#### createTicket()
- Shows ticket creation form

#### storeTicket()
- Creates new support ticket
- Generates unique ticket number
- Sets initial status to 'open'

#### referral()
- Displays referral code
- Lists all referrals
- Shows active offers
- Calculates referral statistics

---

## API Endpoints

### Student Features Routes

```
GET    /student/certificates              - List certificates
GET    /student/leaderboard               - View leaderboard
GET    /student/helpdesk                  - List support tickets
GET    /student/helpdesk/create           - Create ticket form
POST   /student/helpdesk                  - Store new ticket
GET    /student/referral                  - View referrals & offers
```

---

## Usage Examples

### Create a Certificate
```php
Certificate::create([
    'student_id' => $student->id,
    'batch_id' => $batch->id,
    'certificate_number' => 'CERT-' . uniqid(),
    'title' => 'Advanced Mathematics',
    'issued_date' => now(),
    'status' => 'active',
]);
```

### Update Leaderboard
```php
$leaderboard = Leaderboard::firstOrCreate(
    ['student_id' => $student->id, 'batch_id' => $batch->id],
    ['points' => 0]
);

$leaderboard->update([
    'points' => $leaderboard->points + 100,
    'assignments_completed' => $assignments->count(),
    'average_score' => $avgScore,
]);

$leaderboard->updateRank();
```

### Create Support Ticket
```php
SupportTicket::create([
    'student_id' => $student->id,
    'ticket_number' => 'TKT-' . strtoupper(uniqid()),
    'subject' => 'Cannot access course',
    'description' => 'I cannot access the course materials',
    'category' => 'technical',
    'priority' => 'high',
    'status' => 'open',
]);
```

### Create Referral
```php
Referral::create([
    'referrer_id' => $student->id,
    'referral_code' => 'REF-' . strtoupper(substr(md5($student->id), 0, 6)),
    'referred_email' => 'friend@example.com',
    'referral_bonus' => 500,
    'status' => 'pending',
    'expiry_date' => now()->addDays(30),
]);
```

### Create Offer
```php
Offer::create([
    'title' => '20% Discount',
    'description' => 'Get 20% off on any course',
    'type' => 'discount',
    'value' => 20,
    'code' => 'SAVE20',
    'max_uses' => 100,
    'start_date' => now(),
    'end_date' => now()->addDays(30),
    'status' => 'active',
]);
```

---

## Testing Checklist

### Certificates
- [ ] Create certificate for student
- [ ] View certificate list
- [ ] Filter by status
- [ ] Download certificate
- [ ] Share certificate
- [ ] Check expiry date handling

### Leaderboard
- [ ] View student rank
- [ ] View top performers
- [ ] Check point calculations
- [ ] View achievements
- [ ] Filter by batch
- [ ] Verify rank updates

### Support Tickets
- [ ] Create new ticket
- [ ] View ticket list
- [ ] Filter by status
- [ ] Check ticket number generation
- [ ] Assign ticket to staff
- [ ] Update ticket status
- [ ] Add resolution

### Referral & Offers
- [ ] Generate referral code
- [ ] View referral list
- [ ] Track conversions
- [ ] Calculate bonus
- [ ] View active offers
- [ ] Copy offer code
- [ ] Check offer expiry

---

## Troubleshooting

### Migration Errors
```bash
# Rollback migrations
php artisan migrate:rollback

# Re-run migrations
php artisan migrate
```

### Route Not Found
- Ensure routes are added to `routes/web.php`
- Check middleware is applied correctly
- Verify student role is assigned to user

### Model Not Found
- Ensure models are in `app/Models/` directory
- Check namespace is correct
- Verify model is imported in controller

### View Not Found
- Check file paths match exactly
- Ensure views are in correct directories
- Verify blade syntax is correct

---

## Performance Optimization

### Database Indexes
All tables have proper indexes on:
- Foreign keys
- Status fields
- Date fields
- Frequently queried columns

### Query Optimization
Use eager loading:
```php
Certificate::with(['student', 'batch'])->get();
Leaderboard::with(['student', 'batch'])->get();
SupportTicket::with(['student', 'assignedTo'])->get();
```

### Caching
Consider caching:
- Leaderboard rankings
- Active offers
- Student statistics

---

## Security Considerations

1. **Authorization**: All routes protected with `role:student` middleware
2. **Data Validation**: Validate all input in controller
3. **SQL Injection**: Use Eloquent ORM (parameterized queries)
4. **CSRF Protection**: Forms include CSRF tokens
5. **Rate Limiting**: Consider adding rate limiting to ticket creation

---

## Future Enhancements

1. **Notifications**
   - Email notifications for ticket updates
   - SMS alerts for referral conversions
   - Push notifications for rank changes

2. **Analytics**
   - Referral conversion dashboard
   - Offer performance metrics
   - Ticket resolution analytics

3. **Integrations**
   - Social media sharing for certificates
   - Payment gateway for referral bonuses
   - Email service integration

4. **Advanced Features**
   - Referral tiers and multipliers
   - Custom achievement system
   - Leaderboard filters and sorting
   - Ticket priority escalation

---

## Support

For issues or questions:
1. Check this guide
2. Review model documentation
3. Check database schema
4. Verify routes are correct
5. Test with sample data
