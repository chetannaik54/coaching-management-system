# 🎓 Coaching Management System

A comprehensive Laravel-based education management system designed for coaching institutes, schools, and educational organizations. This system provides complete management capabilities for students, teachers, courses, payments, and academic operations.

## 🌟 Features

### 👨‍🎓 Student Management
- **Student Portal**: Comprehensive dashboard with class schedules, assignments, and progress tracking
- **Assignment Submission**: Upload and track assignment submissions with file attachments
- **Test System**: Take online tests with real-time timer and auto-grading
- **Attendance Tracking**: View attendance records and calendar
- **Payment Integration**: Razorpay integration for fee payments
- **Analytics Dashboard**: Performance insights and progress tracking
- **Support System**: Helpdesk and unified support center

### 👨‍🏫 Teacher Management
- **Teacher Portal**: Dedicated dashboard for class management
- **Assignment Grading**: Grade student submissions with detailed feedback
- **Test Creation**: Create comprehensive tests with multiple question types
- **Attendance Management**: Mark and track student attendance
- **Question Bank**: Manage reusable questions for tests
- **Leave Management**: Request and track leave applications
- **Analytics**: Class performance and student insights

### 🏢 Administrative Features
- **Multi-Branch Support**: Manage multiple institute branches
- **Role-Based Access Control**: Granular permissions for different user roles
- **Lead Management**: Track inquiries and convert leads to students
- **Fee Management**: Comprehensive fee structure and payment tracking
- **Batch Management**: Organize students into batches and classes
- **Communication System**: Automated notifications and announcements

### 🔒 Security & Performance
- **Enterprise Security**: 2FA, security headers, and threat detection
- **Performance Optimization**: Caching, query optimization, and monitoring
- **Audit Logging**: Complete system activity tracking
- **Data Protection**: Secure data handling and privacy compliance

## 🚀 Technology Stack

- **Backend**: Laravel 11.x (PHP 8.2+)
- **Frontend**: Blade Templates with Tailwind CSS
- **Database**: MySQL/PostgreSQL
- **Payment Gateway**: Razorpay Integration
- **Authentication**: Laravel Fortify with 2FA
- **Email**: SMTP with queue-based processing
- **File Storage**: Local/Cloud storage support

## 📋 Requirements

- PHP 8.2 or higher
- Composer
- Node.js & NPM
- MySQL 8.0+ or PostgreSQL 13+
- Redis (optional, for caching and queues)

## ⚡ Quick Installation

1. **Clone the repository**
   ```bash
   git clone https://github.com/chetannaik54/coaching-management-system.git
   cd coaching-management-system
   ```

2. **Install dependencies**
   ```bash
   composer install
   npm install && npm run build
   ```

3. **Environment setup**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Database configuration**
   ```bash
   # Update .env with your database credentials
   php artisan migrate
   php artisan db:seed
   ```

5. **Start the application**
   ```bash
   php artisan serve
   ```

Visit `http://localhost:8000` to access the application.

## 📚 Documentation

Comprehensive documentation is available in the `/docs` directory:

- **[Quick Start Guide](docs/QUICK_START_GUIDE.md)** - Get up and running quickly
- **[Setup Guide](docs/SETUP_AND_TEST_GUIDE.md)** - Detailed installation instructions
- **[Feature Overview](docs/FEATURES_OVERVIEW.md)** - Complete feature list
- **[System Architecture](docs/SYSTEM_ARCHITECTURE.md)** - Technical architecture details
- **[Phase Implementation Summaries](docs/)** - Development phase documentation

## 🎯 Key Modules

### Phase 1: Core Foundation
- ✅ User management and authentication
- ✅ Student and teacher portals
- ✅ Basic CRUD operations
- ✅ Role-based access control

### Phase 2: Academic Features
- ✅ Assignment management system
- ✅ Test creation and management
- ✅ Analytics dashboard
- ✅ Question bank system

### Phase 3: Payment Integration
- ✅ Razorpay payment gateway
- ✅ Fee management
- ✅ Payment tracking and receipts

### Phase 4: Communication System
- ✅ Email notifications
- ✅ Automated reminders
- ✅ System announcements

### Phase 5: Security & Performance
- ✅ Enterprise-grade security
- ✅ Performance optimization
- ✅ Monitoring and health checks

### Phase 6: Advanced Academic Features
- ✅ Comprehensive test management
- ✅ Auto-grading system
- ✅ Advanced analytics

## 🔧 Configuration

### Environment Variables
```env
# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=coaching_management
DB_USERNAME=root
DB_PASSWORD=

# Razorpay (for payments)
RAZORPAY_KEY_ID=your_key_id
RAZORPAY_KEY_SECRET=your_key_secret

# Mail Configuration
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your_email
MAIL_PASSWORD=your_password
```

### Default Users
After seeding, you can login with:

**Admin:**
- Email: admin@example.com
- Password: password

**Teacher:**
- Email: teacher@example.com
- Password: password

**Student:**
- Email: student@example.com
- Password: password

## 🧪 Testing

Run the test suite:
```bash
php artisan test
```

For specific test categories:
```bash
php artisan test --filter=StudentManagementTest
php artisan test --filter=RoleBasedAccessControlTest
```

## 📊 Sample Data

Generate sample data for testing:
```bash
php artisan db:seed --class=BasicDataSeeder
php artisan db:seed --class=TestSystemSeeder
php artisan db:seed --class=QuestionBankSeeder
```

## 🔄 Updates & Maintenance

### Database Migrations
```bash
php artisan migrate
```

### Clear Caches
```bash
php artisan optimize:clear
php artisan config:clear
php artisan cache:clear
```

### Queue Processing
```bash
php artisan queue:work
```

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](docs/LICENSE.md) file for details.

## 🆘 Support

For support and questions:
- 📧 Email: support@example.com
- 📖 Documentation: [docs/](docs/)
- 🐛 Issues: [GitHub Issues](https://github.com/chetannaik54/coaching-management-system/issues)

## 🏆 Acknowledgments

- Laravel Framework
- Tailwind CSS
- Razorpay Payment Gateway
- All contributors and testers

---

**Built with ❤️ for educational institutions worldwide**

## 📈 Project Status

- **Current Version**: 1.0.0
- **Development Status**: Production Ready
- **Last Updated**: January 2026
- **Total Features**: 50+ implemented
- **Test Coverage**: Comprehensive test suite
- **Documentation**: Complete with guides and references

## 🎯 Roadmap

- [ ] Mobile application (React Native/Flutter)
- [ ] Advanced reporting and analytics
- [ ] Integration with external LMS platforms
- [ ] Multi-language support
- [ ] Advanced proctoring features
- [ ] AI-powered insights and recommendations