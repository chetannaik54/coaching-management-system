<?php

namespace App\Services;

use App\Models\AutomationRule;
use App\Models\AutomationLog;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;

class AutomationEngine
{
    protected array $triggers = [];
    protected WhatsAppService $whatsAppService;
    protected NotificationService $notificationService;

    public function __construct(
        WhatsAppService $whatsAppService,
        NotificationService $notificationService
    ) {
        $this->whatsAppService = $whatsAppService;
        $this->notificationService = $notificationService;
    }

    /**
     * Register a trigger handler
     */
    public function registerTrigger(string $event, callable $handler): void
    {
        if (!isset($this->triggers[$event])) {
            $this->triggers[$event] = [];
        }
        
        $this->triggers[$event][] = $handler;
    }

    /**
     * Fire a trigger event
     */
    public function fireTrigger(string $event, array $data): void
    {
        Log::info("Automation trigger fired", ['event' => $event, 'data' => $data]);

        // Execute registered handlers
        if (isset($this->triggers[$event])) {
            foreach ($this->triggers[$event] as $handler) {
                try {
                    $handler($data);
                } catch (\Exception $e) {
                    Log::error("Trigger handler failed", [
                        'event' => $event,
                        'error' => $e->getMessage(),
                        'data' => $data
                    ]);
                }
            }
        }

        // Evaluate automation rules
        $this->evaluateRules($event, $data);
    }

    /**
     * Evaluate automation rules for a trigger
     */
    public function evaluateRules(string $triggerType, array $data): void
    {
        $branchId = $data['branch_id'] ?? null;
        
        $rules = AutomationRule::active()
            ->byTriggerType($triggerType)
            ->byBranch($branchId)
            ->get();

        foreach ($rules as $rule) {
            if ($rule->evaluateConditions($data)) {
                $this->executeRule($rule, $data);
            }
        }
    }

    /**
     * Execute an automation rule
     */
    protected function executeRule(AutomationRule $rule, array $data): void
    {
        $log = AutomationLog::create([
            'rule_id' => $rule->id,
            'trigger_data' => $data,
            'status' => 'pending',
        ]);

        try {
            $executedActions = [];
            
            foreach ($rule->getActions() as $action) {
                $result = $this->executeAction($action, $data);
                $executedActions[] = [
                    'action' => $action,
                    'result' => $result,
                    'executed_at' => now()->toISOString(),
                ];
            }

            $log->markCompleted($executedActions);
            
            Log::info("Automation rule executed successfully", [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'actions_count' => count($executedActions)
            ]);

        } catch (\Exception $e) {
            $log->markFailed($e->getMessage());
            
            Log::error("Automation rule execution failed", [
                'rule_id' => $rule->id,
                'rule_name' => $rule->name,
                'error' => $e->getMessage(),
                'data' => $data
            ]);
        }
    }

    /**
     * Execute a single action
     */
    protected function executeAction(array $action, array $context): array
    {
        $actionType = $action['type'];
        $actionData = $action['data'] ?? [];

        return match ($actionType) {
            'send_whatsapp' => $this->executeSendWhatsApp($actionData, $context),
            'create_task' => $this->executeCreateTask($actionData, $context),
            'send_notification' => $this->executeSendNotification($actionData, $context),
            'update_risk_score' => $this->executeUpdateRiskScore($actionData, $context),
            'create_alert' => $this->executeCreateAlert($actionData, $context),
            default => throw new \InvalidArgumentException("Unknown action type: {$actionType}")
        };
    }

    /**
     * Execute WhatsApp message action
     */
    protected function executeSendWhatsApp(array $actionData, array $context): array
    {
        $phone = $this->resolveValue($actionData['phone'], $context);
        $message = $this->resolveValue($actionData['message'], $context);
        $templateName = $actionData['template'] ?? null;
        $templateData = $actionData['template_data'] ?? [];

        if ($templateName) {
            $result = $this->whatsAppService->sendTemplate($phone, $templateName, $templateData);
        } else {
            $result = $this->whatsAppService->sendText($phone, $message);
        }

        return [
            'success' => $result,
            'phone' => $phone,
            'message_type' => $templateName ? 'template' : 'text',
        ];
    }

    /**
     * Execute create task action
     */
    protected function executeCreateTask(array $actionData, array $context): array
    {
        $taskData = [
            'student_id' => $this->resolveValue($actionData['student_id'], $context),
            'task_type' => $actionData['task_type'],
            'priority' => $actionData['priority'] ?? 'medium',
            'title' => $this->resolveValue($actionData['title'], $context),
            'description' => $this->resolveValue($actionData['description'], $context),
            'assigned_to' => $actionData['assigned_to'] ?? null,
            'due_date' => $actionData['due_date'] ?? now()->addDays(3),
            'auto_created' => true,
        ];

        $task = \App\Models\CounsellorTask::create($taskData);

        return [
            'success' => true,
            'task_id' => $task->id,
            'task_type' => $task->task_type,
        ];
    }

    /**
     * Execute send notification action
     */
    protected function executeSendNotification(array $actionData, array $context): array
    {
        $userId = $this->resolveValue($actionData['user_id'], $context);
        $title = $this->resolveValue($actionData['title'], $context);
        $message = $this->resolveValue($actionData['message'], $context);
        $type = $actionData['type'] ?? 'info';

        $result = $this->notificationService->send($userId, $title, $message, $type);

        return [
            'success' => $result,
            'user_id' => $userId,
            'type' => $type,
        ];
    }

    /**
     * Execute update risk score action
     */
    protected function executeUpdateRiskScore(array $actionData, array $context): array
    {
        $studentId = $this->resolveValue($actionData['student_id'], $context);
        $riskType = $actionData['risk_type'];
        $riskValue = $actionData['risk_value'];

        // This would integrate with RiskCalculationService
        // For now, just return success
        return [
            'success' => true,
            'student_id' => $studentId,
            'risk_type' => $riskType,
            'risk_value' => $riskValue,
        ];
    }

    /**
     * Execute create alert action
     */
    protected function executeCreateAlert(array $actionData, array $context): array
    {
        $alertData = [
            'type' => $actionData['alert_type'],
            'title' => $this->resolveValue($actionData['title'], $context),
            'message' => $this->resolveValue($actionData['message'], $context),
            'priority' => $actionData['priority'] ?? 'medium',
            'target_role' => $actionData['target_role'] ?? 'owner',
        ];

        // Create dashboard alert - this would integrate with existing alert system
        return [
            'success' => true,
            'alert_type' => $alertData['type'],
            'priority' => $alertData['priority'],
        ];
    }

    /**
     * Resolve dynamic values in action data
     */
    protected function resolveValue($value, array $context)
    {
        if (!is_string($value)) {
            return $value;
        }

        // Replace placeholders like {{student.name}} with actual values
        return preg_replace_callback('/\{\{([^}]+)\}\}/', function ($matches) use ($context) {
            $path = $matches[1];
            return data_get($context, $path, $matches[0]);
        }, $value);
    }

    /**
     * Retry failed automations
     */
    public function retryFailedAutomations(): void
    {
        $failedLogs = AutomationLog::readyForRetry()->get();

        foreach ($failedLogs as $log) {
            $log->markRetrying();
            
            try {
                $this->executeRule($log->rule, $log->trigger_data);
            } catch (\Exception $e) {
                $log->markFailed($e->getMessage());
            }
        }
    }

    /**
     * Get automation statistics
     */
    public function getStatistics(int $days = 7): array
    {
        $startDate = now()->subDays($days);

        return [
            'total_executions' => AutomationLog::where('created_at', '>=', $startDate)->count(),
            'successful_executions' => AutomationLog::where('created_at', '>=', $startDate)
                ->where('status', 'completed')->count(),
            'failed_executions' => AutomationLog::where('created_at', '>=', $startDate)
                ->where('status', 'failed')->count(),
            'pending_executions' => AutomationLog::where('status', 'pending')->count(),
            'active_rules' => AutomationRule::active()->count(),
        ];
    }
}