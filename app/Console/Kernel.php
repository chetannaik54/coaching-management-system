<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Update fee statuses daily at 6 AM
        $schedule->command('fees:update-statuses')
                 ->dailyAt('06:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Generate fee reminders every Monday at 9 AM
        $schedule->command('fees:send-reminders')
                 ->weeklyOn(1, '09:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Automation System Schedules
        
        // Generate daily summaries at 8 PM every day
        $schedule->command('automation:daily-summary')
                 ->dailyAt('20:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Update risk scores twice daily (morning and evening)
        $schedule->command('automation:update-risk-scores')
                 ->twiceDaily(8, 20)
                 ->withoutOverlapping()
                 ->runInBackground();

        // Phase 3: Student Communication Automation
        
        // Process attendance automation daily at 6 PM (after classes)
        $schedule->command('automation:process-attendance')
                 ->dailyAt('18:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process fee reminders daily at 9 AM
        $schedule->command('automation:process-fee-reminders')
                 ->dailyAt('09:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process academic automation (test results) every 2 hours during school hours
        $schedule->command('automation:process-academic')
                 ->hourlyAt([10, 12, 14, 16, 18])
                 ->weekdays()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Retry failed WhatsApp messages every 30 minutes
        $schedule->call(function () {
            app(\App\Services\WhatsAppService::class)->retryFailedMessages();
        })->everyThirtyMinutes();

        // Retry failed automations every hour
        $schedule->call(function () {
            app(\App\Services\AutomationEngine::class)->retryFailedAutomations();
        })->hourly();

        // Phase 4: Teacher Automation Schedules
        
        // Process class logging prompts at end of school day (6 PM)
        $schedule->command('automation:process-class-logging')
                 ->dailyAt('18:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process teacher alerts twice daily (morning and evening)
        $schedule->command('automation:process-teacher-alerts')
                 ->twiceDaily(9, 17)
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process immediate critical alerts every 2 hours during school hours
        $schedule->command('automation:process-teacher-alerts --immediate')
                 ->hourlyAt([9, 11, 13, 15, 17])
                 ->weekdays()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process schedule changes every 30 minutes during school hours
        $schedule->command('automation:process-schedule --changes')
                 ->everyThirtyMinutes()
                 ->between('08:00', '18:00')
                 ->weekdays()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Detect schedule conflicts twice daily
        $schedule->command('automation:process-schedule --conflicts')
                 ->twiceDaily(8, 16)
                 ->withoutOverlapping()
                 ->runInBackground();

        // Send daily schedule reminders at 7 PM (for next day)
        $schedule->command('automation:process-schedule --reminders')
                 ->dailyAt('19:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process substitute management every 2 hours during business hours
        $schedule->command('automation:process-substitute-management')
                 ->hourlyAt([9, 11, 13, 15, 17])
                 ->weekdays()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Send weekly teacher summaries every Sunday at 8 PM
        $schedule->command('automation:send-weekly-teacher-summaries')
                 ->weeklyOn(0, '20:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Phase 5: Lead Automation Schedules
        
        // Process new lead capture every 30 minutes during business hours
        $schedule->command('automation:process-lead-capture')
                 ->everyThirtyMinutes()
                 ->between('09:00', '18:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process lead follow-ups every 2 hours during business hours
        $schedule->command('automation:process-lead-followup')
                 ->hourlyAt([9, 11, 13, 15, 17])
                 ->weekdays()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process lead nurturing daily at 10 AM and 3 PM
        $schedule->command('automation:process-lead-nurturing')
                 ->twiceDaily(10, 15)
                 ->withoutOverlapping()
                 ->runInBackground();

        // Process lead conversion detection daily at 11 PM
        $schedule->command('automation:process-lead-conversion')
                 ->dailyAt('23:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Generate lead ROI report weekly on Mondays at 9 AM
        $schedule->command('automation:generate-lead-roi-report --days=7')
                 ->weeklyOn(1, '09:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Generate monthly lead ROI report on 1st of every month
        $schedule->command('automation:generate-lead-roi-report --days=30')
                 ->monthlyOn(1, '09:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Phase 6: Advanced Features and Optimization Schedules
        
        // Monitor automation performance every 15 minutes
        $schedule->command('automation:monitor-performance')
                 ->everyFifteenMinutes()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Warm up caches every 4 hours
        $schedule->command('automation:warm-cache')
                 ->everyFourHours()
                 ->withoutOverlapping()
                 ->runInBackground();

        // Generate analytics report weekly on Sundays at 10 AM
        $schedule->command('automation:generate-analytics --days=7 --send')
                 ->weeklyOn(0, '10:00')
                 ->withoutOverlapping()
                 ->runInBackground();

        // Generate monthly analytics report on 1st of every month at 10 AM
        $schedule->command('automation:generate-analytics --days=30 --send')
                 ->monthlyOn(1, '10:00')
                 ->withoutOverlapping()
                 ->runInBackground();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}