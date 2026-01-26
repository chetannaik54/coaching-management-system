<?php

namespace Database\Seeders;

use App\Models\AutomationRule;
use App\Models\Branch;
use Illuminate\Database\Seeder;

class AutomationRulesSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        $branches = Branch::all();

        foreach ($branches as $branch) {
            $this->createAttendanceRules($branch);
            $this->createFeeReminderRules($branch);
            $this->createPerformanceRules($branch);
        }
    }

    /**
     * Create attendance-based automation rules
     */
    protected function createAttendanceRules(Branch $branch): void
    {
        // Single class miss rule
        AutomationRule::create([
            'name' => 'Single Class Miss Alert',
            'description' => 'Send WhatsApp message to student and parent when they miss a single class',
            'trigger_type' => 'attendance',
            'conditions' => [
                [
                    'field' => 'status',
                    'operator' => '=',
                    'value' => 'absent'
                ],
                [
                    'field' => 'consecutive_absences',
                    'operator' => '=',
                    'value' => 1
                ]
            ],
            'actions' => [
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.phone}}',
                        'template' => 'single_class_miss',
                        'template_data' => [
                            'body' => ['{{student.name}}', '{{class.subject}}', '{{class.date}}']
                        ]
                    ]
                ],
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.parent_phone}}',
                        'template' => 'parent_class_miss_alert',
                        'template_data' => [
                            'body' => ['{{student.name}}', '{{class.subject}}', '{{class.date}}']
                        ]
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'medium',
        ]);

        // Consecutive absences rule
        AutomationRule::create([
            'name' => 'Consecutive Absences Alert',
            'description' => 'Create counsellor task when student misses 2 consecutive classes',
            'trigger_type' => 'attendance',
            'conditions' => [
                [
                    'field' => 'consecutive_absences',
                    'operator' => '>=',
                    'value' => 2
                ]
            ],
            'actions' => [
                [
                    'type' => 'create_task',
                    'data' => [
                        'student_id' => '{{student.id}}',
                        'task_type' => 'attendance_followup',
                        'priority' => 'high',
                        'title' => 'Follow up on consecutive absences - {{student.name}}',
                        'description' => 'Student has missed {{consecutive_absences}} consecutive classes. Please contact and provide support.',
                        'due_date' => '{{now.addDays(1)}}'
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'high',
        ]);

        // Chronic absenteeism rule
        AutomationRule::create([
            'name' => 'Chronic Absenteeism Alert',
            'description' => 'Alert owner when student misses 3 classes in 7 days',
            'trigger_type' => 'attendance',
            'conditions' => [
                [
                    'field' => 'absences_in_week',
                    'operator' => '>=',
                    'value' => 3
                ]
            ],
            'actions' => [
                [
                    'type' => 'create_alert',
                    'data' => [
                        'alert_type' => 'chronic_absenteeism',
                        'title' => 'Chronic Absenteeism Alert',
                        'message' => '{{student.name}} has missed {{absences_in_week}} classes this week',
                        'priority' => 'urgent',
                        'target_role' => 'owner'
                    ]
                ],
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.parent_phone}}',
                        'message' => 'URGENT: {{student.name}} has missed {{absences_in_week}} classes this week. Please contact the institute immediately.'
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'urgent',
        ]);
    }

    /**
     * Create fee reminder automation rules
     */
    protected function createFeeReminderRules(Branch $branch): void
    {
        // 3 days before due date
        AutomationRule::create([
            'name' => 'Fee Due Reminder (3 Days)',
            'description' => 'Send fee reminder 3 days before due date',
            'trigger_type' => 'fee',
            'conditions' => [
                [
                    'field' => 'days_until_due',
                    'operator' => '=',
                    'value' => 3
                ],
                [
                    'field' => 'status',
                    'operator' => '=',
                    'value' => 'pending'
                ]
            ],
            'actions' => [
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.phone}}',
                        'template' => 'fee_reminder_3_days',
                        'template_data' => [
                            'body' => ['{{student.name}}', '{{fee.amount}}', '{{fee.due_date}}'],
                            'buttons' => ['{{payment_link}}']
                        ]
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'medium',
        ]);

        // On due date
        AutomationRule::create([
            'name' => 'Fee Due Today Reminder',
            'description' => 'Send fee reminder on due date',
            'trigger_type' => 'fee',
            'conditions' => [
                [
                    'field' => 'days_until_due',
                    'operator' => '=',
                    'value' => 0
                ],
                [
                    'field' => 'status',
                    'operator' => '=',
                    'value' => 'pending'
                ]
            ],
            'actions' => [
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.phone}}',
                        'template' => 'fee_due_today',
                        'template_data' => [
                            'body' => ['{{student.name}}', '{{fee.amount}}'],
                            'buttons' => ['{{payment_link}}']
                        ]
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'high',
        ]);

        // 7 days overdue
        AutomationRule::create([
            'name' => 'Fee Overdue Escalation',
            'description' => 'Escalate to parent and create counsellor task for 7 days overdue',
            'trigger_type' => 'fee',
            'conditions' => [
                [
                    'field' => 'days_overdue',
                    'operator' => '=',
                    'value' => 7
                ],
                [
                    'field' => 'status',
                    'operator' => '=',
                    'value' => 'pending'
                ]
            ],
            'actions' => [
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.parent_phone}}',
                        'message' => 'Dear Parent, {{student.name}}\'s fee of ₹{{fee.amount}} is 7 days overdue. Please make payment immediately to avoid late charges.'
                    ]
                ],
                [
                    'type' => 'create_task',
                    'data' => [
                        'student_id' => '{{student.id}}',
                        'task_type' => 'fee_overdue',
                        'priority' => 'high',
                        'title' => 'Follow up on overdue fee - {{student.name}}',
                        'description' => 'Fee of ₹{{fee.amount}} is 7 days overdue. Contact student/parent for payment.',
                        'due_date' => '{{now.addDays(2)}}'
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'high',
        ]);

        // 15 days overdue - owner alert
        AutomationRule::create([
            'name' => 'Revenue Risk Alert',
            'description' => 'Alert owner about revenue risk for 15 days overdue fees',
            'trigger_type' => 'fee',
            'conditions' => [
                [
                    'field' => 'days_overdue',
                    'operator' => '=',
                    'value' => 15
                ],
                [
                    'field' => 'status',
                    'operator' => '=',
                    'value' => 'pending'
                ]
            ],
            'actions' => [
                [
                    'type' => 'create_alert',
                    'data' => [
                        'alert_type' => 'revenue_risk',
                        'title' => 'Revenue Risk Alert',
                        'message' => '₹{{fee.amount}} revenue at risk - {{student.name}} fee 15 days overdue',
                        'priority' => 'urgent',
                        'target_role' => 'owner'
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'urgent',
        ]);
    }

    /**
     * Create performance-based automation rules
     */
    protected function createPerformanceRules(Branch $branch): void
    {
        // Test result published
        AutomationRule::create([
            'name' => 'Test Result Published',
            'description' => 'Send test result to student and parent when published',
            'trigger_type' => 'test',
            'conditions' => [
                [
                    'field' => 'status',
                    'operator' => '=',
                    'value' => 'published'
                ]
            ],
            'actions' => [
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.phone}}',
                        'template' => 'test_result_published',
                        'template_data' => [
                            'body' => ['{{student.name}}', '{{test.title}}', '{{result.percentage}}%']
                        ]
                    ]
                ],
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.parent_phone}}',
                        'template' => 'parent_test_result',
                        'template_data' => [
                            'body' => ['{{student.name}}', '{{test.title}}', '{{result.percentage}}%', '{{result.rank}}']
                        ]
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'medium',
        ]);

        // Performance drop alert
        AutomationRule::create([
            'name' => 'Performance Drop Alert',
            'description' => 'Create intervention task for consecutive poor performance',
            'trigger_type' => 'test',
            'conditions' => [
                [
                    'field' => 'consecutive_poor_results',
                    'operator' => '>=',
                    'value' => 2
                ]
            ],
            'actions' => [
                [
                    'type' => 'create_task',
                    'data' => [
                        'student_id' => '{{student.id}}',
                        'task_type' => 'performance_drop',
                        'priority' => 'urgent',
                        'title' => 'Performance intervention needed - {{student.name}}',
                        'description' => 'Student has shown declining performance in {{consecutive_poor_results}} consecutive tests. Immediate intervention required.',
                        'due_date' => '{{now.addDays(1)}}'
                    ]
                ],
                [
                    'type' => 'create_alert',
                    'data' => [
                        'alert_type' => 'performance_drop',
                        'title' => 'Student Performance Alert',
                        'message' => '{{student.name}} needs immediate academic intervention',
                        'priority' => 'high',
                        'target_role' => 'teacher'
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'urgent',
        ]);

        // Top performer appreciation
        AutomationRule::create([
            'name' => 'Top Performer Appreciation',
            'description' => 'Send appreciation message to top 10% performers',
            'trigger_type' => 'test',
            'conditions' => [
                [
                    'field' => 'percentile_rank',
                    'operator' => '>=',
                    'value' => 90
                ]
            ],
            'actions' => [
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.phone}}',
                        'message' => '🎉 Congratulations {{student.name}}! You scored {{result.percentage}}% in {{test.title}} and are in the top 10% of your batch. Keep up the excellent work!'
                    ]
                ],
                [
                    'type' => 'send_whatsapp',
                    'data' => [
                        'phone' => '{{student.parent_phone}}',
                        'message' => '🌟 Great news! {{student.name}} scored {{result.percentage}}% in {{test.title}} and is among the top performers. We\'re proud of their achievement!'
                    ]
                ]
            ],
            'is_active' => true,
            'branch_id' => $branch->id,
            'priority' => 'low',
        ]);
    }
}