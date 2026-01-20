# Commands Reference - Education Management System

## � Table of Contents
1. [Database Commands](#database-commands)
2. [Seeding Commands](#seeding-commands)
3. [Cache Commands](#cache-commands)
4. [Queue Commands](#queue-commands)
5. [Development Commands](#development-commands)
6. [Testing Commands](#testing-commands)
7. [Maintenance Commands](#maintenance-commands)
8. [Custom Commands](#custom-commands)

---

## Database Commands

### Fresh Database Setup
```bash
# Fresh migration with seeding
php artisan migrate:fresh --seed

# Fresh migration without seeding
php artisan migrate:fresh

# Fresh migration with specific seeder
php artisan migrate:fresh --seed --seeder=DatabaseSeeder
```

### Migration Management
```bash
# Run all pending migrations
php artisan migrate

# Rollback last batch of migrations
php artisan migrate:rollback

# Rollback all migrations
php artisan migrate:reset

# Rollback and re-run all migrations
php artisan migrate:refresh

# Rollback and re-run with seeding
php artisan migrate:refresh --seed

# Show migration status
php artisan migrate:status

# Create new migration
php artisan make:migration create_doubts_table
php artisan make:migration create_enrollments_table
```

### Database Queries
```bash
# Open Laravel Tinker (interactive shell)
php artisan tinker

# In Tinker - Check doubts
>>> Doubt::all();
>>> Doubt::where('status', 'pending')->get();
>>> Doubt::with('student', 'batch')->get();

# In Tinker - Check enrollments
>>> Enrollment::all();
>>> Enrollment::where('status', 'active')->get();
>>> Enrollment::with('student', 'batch')->get();

# In Tinker - Check batch assignments
>>> Batch::with('teacher')->get();
>>> User::role('teacher')->with('teachingBatches')->get();
```

---

## Seeding Commands

### Populate Sample Data
```bash
# Run all seeders
php artisan db:seed

# Run specific seeder
php artisan db:seed --class=StudentSeeder
php artisan db:seed --class=TeacherSeeder
php artisan db:seed --class=BatchSeeder
php artisan db:seed --class=EnrollmentSeeder
php artisan db:seed --class=DoubtSeeder

# Seed with fresh database
php artisan migrate:fresh --seed
```

### Create New Seeders
```bash
# Create seeder for doubts
php artisan make:seeder DoubtSeeder

# Create seeder for enrollments
php artisan make:seeder EnrollmentSeeder

# Create seeder for batch assignments
php artisan make:seeder BatchAssignmentSeeder
```

---

## Cache Commands

### Clear All Caches
```bash
# Clear application cache
php artisan cache:clear

# Clear config cache
php artisan config:clear

# Clear route cache
php artisan route:clear

# Clear view cache
php artisan view:clear

# Clear all caches at once
php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear
```

### Cache Optimization
```bash
# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache

# Optimize autoloader
php artisan optimize
```

---

## Queue Commands

### Process Queued Jobs
```bash
# Start queue worker
php artisan queue:work

# Start queue worker with specific queue
php artisan queue:work --queue=default

# Start queue worker with timeout
php artisan queue:work --timeout=60

# Start queue worker in daemon mode
php artisan queue:work --daemon

# Restart queue workers
php artisan queue:restart

# Show failed jobs
php artisan queue:failed

# Retry failed job
php artisan queue:retry {id}

# Flush all failed jobs
php artisan queue:flush
```

---

## Development Commands

### Server & Development
```bash
# Start development server
php artisan serve

# Start server on specific port
php artisan serve --port=8001

# Start server on specific host and port
php artisan serve --host=0.0.0.0 --port=8000

# Generate application key
php artisan key:generate

# Generate JWT secret (if using JWT)
php artisan jwt:secret
```

### Code Generation
```bash
# Create new controller
php artisan make:controller DoubtController
php artisan make:controller EnrollmentController
php artisan make:controller BatchAssignmentController

# Create model with migration
php artisan make:model Doubt -m
php artisan make:model Enrollment -m

# Create request class
php artisan make:request StoreDoubtRequest
php artisan make:request StoreEnrollmentRequest

# Create policy
php artisan make:policy DoubtPolicy
php artisan make:policy EnrollmentPolicy

# Create middleware
php artisan make:middleware CheckBatchAccess
php artisan make:middleware CheckEnrollment
```

### Routes & Views
```bash
# List all routes
php artisan route:list

# List routes for specific controller
php artisan route:list --name=doubt
php artisan route:list --name=enrollment
php artisan route:list --name=batch-assignment

# Create new view
php artisan make:view doubts.index
php artisan make:view enrollments.create
```

---

## Testing Commands

### Run Tests
```bash
# Run all tests
php artisan test

# Run tests with coverage
php artisan test --coverage

# Run specific test file
php artisan test tests/Feature/DoubtTest.php
php artisan test tests/Feature/EnrollmentTest.php

# Run tests matching pattern
php artisan test --filter=doubt
php artisan test --filter=enrollment

# Run tests in parallel
php artisan test --parallel

# Run tests with verbose output
php artisan test --verbose
```

### Create Tests
```bash
# Create feature test
php artisan make:test DoubtTest --feature
php artisan make:test EnrollmentTest --feature
php artisan make:test BatchAssignmentTest --feature

# Create unit test
php artisan make:test DoubtModelTest --unit
php artisan make:test EnrollmentModelTest --unit
```

### PHPUnit Commands
```bash
# Run PHPUnit directly
./vendor/bin/phpunit

# Run with coverage
./vendor/bin/phpunit --coverage-html coverage

# Run specific test
./vendor/bin/phpunit tests/Feature/DoubtTest.php
```

---

## Maintenance Commands

### Application Maintenance
```bash
# Put application in maintenance mode
php artisan down

# Put application in maintenance mode with message
php artisan down --message="Upgrading database"

# Put application in maintenance mode with retry
php artisan down --retry=60

# Bring application out of maintenance mode
php artisan up

# Check if in maintenance mode
php artisan down --check
```

### Cleanup Commands
```bash
# Clear expired password reset tokens
php artisan auth:clear-resets

# Prune model records
php artisan model:prune

# Prune soft deleted records
php artisan model:prune --model=Student
php artisan model:prune --model=Batch

# Clear old logs
php artisan logs:clear
```

### Storage Commands
```bash
# Create storage symlink
php artisan storage:link

# Recreate storage symlink
php artisan storage:link --force

# List storage links
php artisan storage:link --list
```

---

## Custom Commands

### Permission & Role Management
```bash
# Create permissions (if using Spatie Permission)
php artisan tinker
>>> use Spatie\Permission\Models\Permission;
>>> Permission::create(['name' => 'enrollments.view']);
>>> Permission::create(['name' => 'enrollments.create']);
>>> Permission::create(['name' => 'enrollments.edit']);
>>> Permission::create(['name' => 'enrollments.delete']);
>>> Permission::create(['name' => 'batches.view']);
>>> Permission::create(['name' => 'batches.edit']);

# Assign permissions to role
>>> use Spatie\Permission\Models\Role;
>>> $admin = Role::findByName('admin');
>>> $admin->givePermissionTo(['enrollments.view', 'enrollments.create', 'enrollments.edit', 'enrollments.delete', 'batches.view', 'batches.edit']);
```

### Data Management
```bash
# In Tinker - Create test data
>>> $student = Student::create(['name' => 'John', 'email' => 'john@test.com', 'phone' => '1234567890', 'branch_id' => 1]);
>>> $batch = Batch::create(['name' => 'Math 101', 'subject' => 'Mathematics', 'branch_id' => 1, 'teacher_id' => 1]);
>>> Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrolled_at' => now(), 'status' => 'active']);

# Create doubt
>>> Doubt::create(['student_id' => 1, 'batch_id' => 1, 'subject' => 'Algebra', 'question' => 'How to solve equations?', 'status' => 'pending']);

# Answer doubt
>>> $doubt = Doubt::find(1);
>>> $doubt->update(['answer' => 'Here is the answer...', 'answered_by' => 1, 'answered_at' => now(), 'status' => 'answered']);
```

### Batch Operations
```bash
# In Tinker - Bulk operations
>>> Enrollment::where('status', 'active')->update(['status' => 'completed']);
>>> Doubt::where('status', 'pending')->where('created_at', '<', now()->subDays(30))->delete();
>>> Batch::where('status', 'inactive')->delete();
```

---

## Useful Artisan Aliases

### Create a bash alias for common commands
```bash
# Add to ~/.bashrc or ~/.zshrc
alias art='php artisan'
alias artisan='php artisan'
alias serve='php artisan serve'
alias migrate='php artisan migrate'
alias seed='php artisan db:seed'
alias fresh='php artisan migrate:fresh --seed'
alias tinker='php artisan tinker'
alias test='php artisan test'
alias routes='php artisan route:list'
```

### Usage
```bash
art serve
art migrate
art seed
art fresh
art tinker
art test
art routes
```

---

## Debugging Commands

### Enable Debug Mode
```bash
# In .env file
APP_DEBUG=true

# Or via command
php artisan tinker
>>> config(['app.debug' => true]);
```

### Log Viewing
```bash
# Tail logs in real-time
tail -f storage/logs/laravel.log

# View last 100 lines
tail -100 storage/logs/laravel.log

# Search logs
grep "error" storage/logs/laravel.log
grep "doubt" storage/logs/laravel.log
```

### Database Debugging
```bash
# Enable query logging in Tinker
>>> DB::enableQueryLog();
>>> Doubt::all();
>>> dd(DB::getQueryLog());

# Check database connection
>>> DB::connection()->getPdo();
```

---

## Performance Commands

### Optimization
```bash
# Optimize application
php artisan optimize

# Optimize with composer
composer dump-autoload -o

# Clear and optimize
php artisan cache:clear && php artisan config:cache && php artisan route:cache && composer dump-autoload -o
```

### Monitoring
```bash
# Check application health
php artisan tinker
>>> health_check();

# Monitor queue
php artisan queue:monitor

# Show application info
php artisan about
```

---

## Deployment Commands

### Pre-Deployment
```bash
# Install dependencies
composer install --no-dev --optimize-autoloader

# Generate key
php artisan key:generate

# Cache configuration
php artisan config:cache

# Cache routes
php artisan route:cache

# Cache views
php artisan view:cache

# Optimize autoloader
composer dump-autoload -o
```

### Post-Deployment
```bash
# Run migrations
php artisan migrate --force

# Seed database
php artisan db:seed --force

# Clear caches
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear

# Create storage symlink
php artisan storage:link
```

---

## Troubleshooting Commands

### Common Issues
```bash
# Clear all caches if experiencing issues
php artisan cache:clear && php artisan config:clear && php artisan route:clear && php artisan view:clear

# Regenerate autoloader
composer dump-autoload

# Check Laravel version
php artisan --version

# Check PHP version
php --version

# Check database connection
php artisan tinker
>>> DB::connection()->getPdo();

# Check permissions
php artisan tinker
>>> Auth::user()->can('enrollments.view');
```

### File Permissions
```bash
# Fix storage permissions (Linux/Mac)
chmod -R 775 storage bootstrap/cache

# Fix storage permissions (Windows)
icacls "storage" /grant:r "%USERNAME%:F" /t
icacls "bootstrap/cache" /grant:r "%USERNAME%:F" /t
```

---

## Quick Reference Table

| Command | Purpose |
|---------|---------|
| `php artisan serve` | Start dev server |
| `php artisan migrate` | Run migrations |
| `php artisan migrate:fresh --seed` | Fresh DB with seeds |
| `php artisan tinker` | Interactive shell |
| `php artisan test` | Run tests |
| `php artisan route:list` | List all routes |
| `php artisan cache:clear` | Clear cache |
| `php artisan down` | Maintenance mode |
| `php artisan up` | Exit maintenance |
| `php artisan db:seed` | Run seeders |

---

## Environment Setup

### Initial Setup
```bash
# Clone repository
git clone <repo-url>
cd education-management-system

# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate key
php artisan key:generate

# Create database
# (Create database manually or use: php artisan db:create)

# Run migrations
php artisan migrate

# Seed database
php artisan db:seed

# Create storage symlink
php artisan storage:link

# Start server
php artisan serve
```

### Development Setup
```bash
# Install dev dependencies
composer install

# Setup environment
cp .env.example .env
php artisan key:generate

# Fresh database
php artisan migrate:fresh --seed

# Create symlink
php artisan storage:link

# Run tests
php artisan test

# Start server
php artisan serve
```

---

## Useful Resources

- [Laravel Documentation](https://laravel.com/docs)
- [Artisan Console](https://laravel.com/docs/artisan)
- [Database Migrations](https://laravel.com/docs/migrations)
- [Seeding](https://laravel.com/docs/seeding)
- [Testing](https://laravel.com/docs/testing)
- [Spatie Permission](https://spatie.be/docs/laravel-permission/v5/introduction)

---

## Notes

- Always backup database before running `migrate:fresh`
- Use `--force` flag for production deployments
- Keep `.env` file secure and never commit to version control
- Use `php artisan tinker` for quick database operations
- Enable query logging during development for optimization
- Run tests before deploying to production