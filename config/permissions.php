<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Permission Groups
    |--------------------------------------------------------------------------
    |
    | This configuration defines permission groups for the education management
    | system. Each group contains related permissions that can be assigned
    | to roles based on their responsibilities.
    |
    */

    'groups' => [
        'students' => [
            'label' => 'Student Management',
            'permissions' => [
                'students.view' => 'View students',
                'students.create' => 'Create students',
                'students.edit' => 'Edit students',
                'students.delete' => 'Delete students',
                'students.view-own' => 'View own profile',
            ],
        ],

        'batches' => [
            'label' => 'Batch Management',
            'permissions' => [
                'batches.view' => 'View all batches',
                'batches.create' => 'Create batches',
                'batches.edit' => 'Edit batches',
                'batches.delete' => 'Delete batches',
                'batches.view-assigned' => 'View assigned batches',
            ],
        ],

        'enrollments' => [
            'label' => 'Enrollment Management',
            'permissions' => [
                'enrollments.view' => 'View enrollments',
                'enrollments.create' => 'Create enrollments',
                'enrollments.edit' => 'Edit enrollments',
                'enrollments.delete' => 'Delete enrollments',
            ],
        ],

        'attendance' => [
            'label' => 'Attendance Management',
            'permissions' => [
                'attendance.view' => 'View all attendance',
                'attendance.mark' => 'Mark attendance',
                'attendance.edit' => 'Edit attendance',
                'attendance.view-own' => 'View own attendance',
                'attendance.view-assigned' => 'View attendance for assigned batches',
            ],
        ],

        'fees' => [
            'label' => 'Fee Management',
            'permissions' => [
                'fees.view' => 'View fee plans',
                'fees.create' => 'Create fee plans',
                'fees.edit' => 'Edit fee plans',
                'fees.delete' => 'Delete fee plans',
                'fees.assign' => 'Assign fees to students',
                'fee-records.view' => 'View fee records',
                'fee-records.create' => 'Create fee records',
                'fee-records.edit' => 'Edit fee records',
                'fee-records.delete' => 'Delete fee records',
                'payments.record' => 'Record payments',
                'payments.view' => 'View payments',
                'fees.view-own' => 'View own fees',
            ],
        ],

        'leads' => [
            'label' => 'Lead Management (CRM)',
            'permissions' => [
                'leads.view' => 'View all leads',
                'leads.create' => 'Create leads',
                'leads.edit' => 'Edit leads',
                'leads.delete' => 'Delete leads',
                'leads.convert' => 'Convert leads to students',
                'leads.assign' => 'Assign leads to users',
                'leads.view-assigned' => 'View assigned leads',
            ],
        ],

        'tests' => [
            'label' => 'Test & Assessment Management',
            'permissions' => [
                'tests.view' => 'View tests',
                'tests.create' => 'Create tests',
                'tests.edit' => 'Edit tests',
                'tests.delete' => 'Delete tests',
                'tests.grade' => 'Grade tests',
                'test-results.view' => 'View test results',
                'test-results.create' => 'Create test results',
                'test-results.edit' => 'Edit test results',
                'tests.view-own' => 'View own test results',
            ],
        ],

        'materials' => [
            'label' => 'Study Material Management',
            'permissions' => [
                'materials.view' => 'View study materials',
                'materials.upload' => 'Upload study materials',
                'materials.edit' => 'Edit study materials',
                'materials.delete' => 'Delete study materials',
                'materials.download' => 'Download study materials',
            ],
        ],

        'communication' => [
            'label' => 'Communication & Notifications',
            'permissions' => [
                'messages.send' => 'Send messages',
                'messages.view' => 'View messages',
                'messages.create' => 'Create messages',
                'messages.edit' => 'Edit messages',
                'messages.delete' => 'Delete messages',
                'notifications.send' => 'Send notifications',
                'notifications.view' => 'View notifications',
            ],
        ],

        'reports' => [
            'label' => 'Reports & Analytics',
            'permissions' => [
                'reports.view' => 'View reports',
                'reports.export' => 'Export reports',
                'reports.attendance' => 'View attendance reports',
                'reports.fees' => 'View fee reports',
                'reports.students' => 'View student reports',
                'reports.batches' => 'View batch reports',
                'analytics.view' => 'View analytics',
            ],
        ],

        'branches' => [
            'label' => 'Branch Management',
            'permissions' => [
                'branches.view' => 'View branches',
                'branches.create' => 'Create branches',
                'branches.edit' => 'Edit branches',
                'branches.delete' => 'Delete branches',
                'branches.view-all' => 'View all branches',
                'branches.view-own' => 'View own branch',
            ],
        ],

        'users' => [
            'label' => 'User Management',
            'permissions' => [
                'users.view' => 'View users',
                'users.create' => 'Create users',
                'users.edit' => 'Edit users',
                'users.delete' => 'Delete users',
                'users.assign-roles' => 'Assign roles to users',
                'users.manage-permissions' => 'Manage user permissions',
            ],
        ],

        'system' => [
            'label' => 'System Administration',
            'permissions' => [
                'system.settings' => 'Manage system settings',
                'system.backup' => 'Manage system backups',
                'system.maintenance' => 'System maintenance',
                'system.logs' => 'View system logs',
            ],
        ],

        'dashboard' => [
            'label' => 'Dashboard Access',
            'permissions' => [
                'dashboard.owner' => 'Owner dashboard access',
                'dashboard.admin' => 'Admin dashboard access',
                'dashboard.teacher' => 'Teacher dashboard access',
                'dashboard.student' => 'Student dashboard access',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Definitions
    |--------------------------------------------------------------------------
    |
    | This section defines the default roles and their characteristics.
    |
    */

    'roles' => [
        'owner' => [
            'label' => 'System Owner',
            'description' => 'Full system access across all branches',
            'level' => 1,
            'color' => 'red',
        ],

        'admin' => [
            'label' => 'Branch Administrator',
            'description' => 'Branch-level management access',
            'level' => 2,
            'color' => 'blue',
        ],

        'teacher' => [
            'label' => 'Teacher',
            'description' => 'Teaching and student management for assigned batches',
            'level' => 3,
            'color' => 'green',
        ],

        'student' => [
            'label' => 'Student',
            'description' => 'Self-service access to own information',
            'level' => 4,
            'color' => 'purple',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Permission Middleware Mapping
    |--------------------------------------------------------------------------
    |
    | Maps permission names to middleware for route protection.
    |
    */

    'middleware_mapping' => [
        'students' => 'permission:students.view',
        'batches' => 'permission:batches.view',
        'attendance' => 'permission:attendance.view',
        'fees' => 'permission:fees.view',
        'leads' => 'permission:leads.view',
        'tests' => 'permission:tests.view',
        'materials' => 'permission:materials.view',
        'reports' => 'permission:reports.view',
        'users' => 'permission:users.view',
        'branches' => 'permission:branches.view',
    ],
];