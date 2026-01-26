<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\LeadFollowup;
use App\Models\User;
use App\Models\CounsellorTask;
use App\Services\WhatsAppService;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Collection;
use Carbon\Carbon;

class LeadAutomationService
{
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
     * Process lead capture automation for new leads
     */
    public function processLeadCapture(): void
    {
        $newLeads = $this->getNewLeads();
        
        foreach ($newLeads as $lead) {
            $this->processNewLead($lead);
        }

        Log::info('Lead capture automation processed', [
            'leads_processed' => $newLeads->count(),
        ]);
    }

    /**
     * Get new leads that need initial processing
     */
    protected function getNewLeads(): Collection
    {
        return Lead::where('status', 'new')
            ->where('created_at', '>=', now()->subHour()) // Recent leads
            ->whereNull('last_contacted_at') // Not yet contacted
            ->with(['assignedTo', 'branch'])
            ->get();
    }

    /**
     * Process a new lead with immediate actions
     */
    protected function processNewLead(Lead $lead): void
    {
        // Calculate lead score
        $leadScore = $this->calculateLeadScore($lead);
        
        // Send immediate welcome message (Day 0)
        $this->sendWelcomeMessage($lead);
        
        // Assign to counsellor if not already assigned
        if (!$lead->assigned_to) {
            $this->autoAssignLead($lead, $leadScore);
        }
        
        // Schedule follow-up sequence
        $this->scheduleFollowUpSequence($lead);
        
        // Update lead with initial contact
        $lead->update([
            'last_contacted_at' => now(),
            'next_follow_up_at' => now()->addDays(2), // Next follow-up in 2 days
        ]);

        Log::info('New lead processed', [
            'lead_id' => $lead->id,
            'lead_score' => $leadScore,
            'assigned_to' => $lead->assigned_to,
        ]);
    }

    /**
     * Calculate lead score based on profile and engagement
     */
    public function calculateLeadScore(Lead $lead): float
    {
        $score = 0;
        
        // Source scoring (40 points max)
        $sourceScores = [
            'website' => 35,
            'referral' => 40,
            'walk_in' => 30,
            'phone' => 25,
            'social_media' => 20,
            'advertisement' => 15,
            'other' => 10,
        ];
        $score += $sourceScores[$lead->source] ?? 10;
        
        // Contact information completeness (30 points max)
        if ($lead->phone) $score += 15;
        if ($lead->email) $score += 15;
        
        // Program interest specificity (20 points max)
        if ($lead->interested_program && $lead->interested_program !== 'general') {
            $score += 20;
        } elseif ($lead->interested_program) {
            $score += 10;
        }
        
        // Timing factor (10 points max)
        $hourOfDay = now()->hour;
        if ($hourOfDay >= 9 && $hourOfDay <= 17) { // Business hours
            $score += 10;
        } elseif ($hourOfDay >= 18 && $hourOfDay <= 20) { // Evening
            $score += 5;
        }
        
        return min(100, $score); // Cap at 100
    }

    /**
     * Send welcome message to new lead
     */
    protected function sendWelcomeMessage(Lead $lead): bool
    {
        if (!$lead->phone) {
            return false;
        }

        $instituteName = $lead->branch->name ?? 'Our Institute';
        
        $message = "🎓 Welcome to {$instituteName}!\n\n";
        $message .= "Hi {$lead->name}! Thank you for your interest in our programs.\n\n";
        
        if ($lead->interested_program) {
            $message .= "We're excited to help you with {$lead->interested_program}.\n\n";
        }
        
        $message .= "What's next?\n";
        $message .= "• Our counsellor will contact you within 24 hours\n";
        $message .= "• We'll discuss your goals and program options\n";
        $message .= "• You'll get a personalized learning plan\n\n";
        $message .= "Questions? Reply to this message or call us!\n\n";
        $message .= "Looking forward to helping you succeed! 🚀";

        $success = $this->whatsAppService->sendText($lead->phone, $message);

        Log::info('Welcome message sent to lead', [
            'lead_id' => $lead->id,
            'phone' => $lead->phone,
            'success' => $success,
        ]);

        return $success;
    }

    /**
     * Auto-assign lead to best available counsellor
     */
    protected function autoAssignLead(Lead $lead, float $leadScore): void
    {
        $counsellor = $this->findBestCounsellor($lead, $leadScore);
        
        if ($counsellor) {
            $lead->update(['assigned_to' => $counsellor->id]);
            
            // Notify counsellor
            $this->notifyCounsellorOfNewLead($counsellor, $lead, $leadScore);
        }
    }

    /**
     * Find the best available counsellor for the lead
     */
    protected function findBestCounsellor(Lead $lead, float $leadScore): ?User
    {
        $counsellors = User::role('counsellor')
            ->where('branch_id', $lead->branch_id)
            ->with(['assignedLeads' => function ($query) {
                $query->whereIn('status', ['new', 'contacted', 'interested']);
            }])
            ->get();

        if ($counsellors->isEmpty()) {
            return null;
        }

        // Score counsellors based on workload and performance
        $scoredCounsellors = $counsellors->map(function ($counsellor) use ($leadScore) {
            $activeLeads = $counsellor->assignedLeads->count();
            $workloadScore = max(0, 100 - ($activeLeads * 10)); // Penalty for high workload
            
            // High-value leads go to less busy counsellors
            if ($leadScore >= 80) {
                $workloadScore *= 1.5;
            }
            
            return [
                'counsellor' => $counsellor,
                'score' => $workloadScore,
                'active_leads' => $activeLeads,
            ];
        });

        $bestCounsellor = $scoredCounsellors->sortByDesc('score')->first();
        
        return $bestCounsellor['counsellor'];
    }

    /**
     * Notify counsellor of new lead assignment
     */
    protected function notifyCounsellorOfNewLead(User $counsellor, Lead $lead, float $leadScore): bool
    {
        $message = "📋 New Lead Assigned!\n\n";
        $message .= "Lead: {$lead->name}\n";
        $message .= "Phone: {$lead->phone}\n";
        $message .= "Source: " . ucfirst($lead->source) . "\n";
        $message .= "Interest: {$lead->interested_program}\n";
        $message .= "Score: " . round($leadScore) . "/100\n\n";
        
        if ($leadScore >= 80) {
            $message .= "🔥 HIGH PRIORITY LEAD!\n";
        } elseif ($leadScore >= 60) {
            $message .= "⭐ GOOD QUALITY LEAD\n";
        }
        
        $message .= "\nAction Required:\n";
        $message .= "• Contact within 24 hours\n";
        $message .= "• Update lead status after contact\n";
        $message .= "• Schedule demo/counselling session\n\n";
        $message .= "Login to view full details.";

        // Send WhatsApp notification
        $whatsappSuccess = false;
        if ($counsellor->phone) {
            $whatsappSuccess = $this->whatsAppService->sendText($counsellor->phone, $message);
        }

        // Send dashboard notification
        $notificationSuccess = $this->notificationService->send(
            $counsellor->id,
            "New Lead Assigned: {$lead->name}",
            "High priority lead with score {$leadScore}/100. Contact within 24 hours.",
            $leadScore >= 80 ? 'urgent' : 'info'
        );

        return $whatsappSuccess || $notificationSuccess;
    }

    /**
     * Schedule automated follow-up sequence
     */
    protected function scheduleFollowUpSequence(Lead $lead): void
    {
        $followUps = [
            [
                'days' => 2,
                'type' => 'first_followup',
                'message' => 'Initial follow-up call'
            ],
            [
                'days' => 5,
                'type' => 'second_followup',
                'message' => 'Second follow-up and demo scheduling'
            ],
            [
                'days' => 10,
                'type' => 'final_followup',
                'message' => 'Final follow-up before marking as lost'
            ]
        ];

        foreach ($followUps as $followUp) {
            LeadFollowup::create([
                'lead_id' => $lead->id,
                'assigned_to' => $lead->assigned_to,
                'scheduled_date' => now()->addDays($followUp['days']),
                'followup_type' => $followUp['type'],
                'notes' => $followUp['message'],
                'status' => 'scheduled',
            ]);
        }
    }

    /**
     * Process follow-up automation
     */
    public function processFollowUpAutomation(): void
    {
        $dueFollowUps = $this->getDueFollowUps();
        
        foreach ($dueFollowUps as $followUp) {
            $this->processFollowUp($followUp);
        }

        Log::info('Follow-up automation processed', [
            'followups_processed' => $dueFollowUps->count(),
        ]);
    }

    /**
     * Get follow-ups that are due
     */
    protected function getDueFollowUps(): Collection
    {
        return LeadFollowup::scheduled()
            ->where('scheduled_date', '<=', now())
            ->with(['lead', 'assignedUser'])
            ->get();
    }

    /**
     * Process a due follow-up
     */
    protected function processFollowUp(LeadFollowup $followUp): void
    {
        $lead = $followUp->lead;
        $counsellor = $followUp->assignedUser;
        
        if (!$counsellor || !$lead) {
            return;
        }

        // Send reminder to counsellor
        $this->sendFollowUpReminder($counsellor, $lead, $followUp);
        
        // Create counsellor task if overdue
        if ($followUp->isOverdue()) {
            $this->createFollowUpTask($counsellor, $lead, $followUp);
        }
    }

    /**
     * Send follow-up reminder to counsellor
     */
    protected function sendFollowUpReminder(User $counsellor, Lead $lead, LeadFollowup $followUp): bool
    {
        $daysSinceLastContact = $lead->getDaysSinceLastContact();
        
        $message = "⏰ Follow-up Reminder\n\n";
        $message .= "Lead: {$lead->name}\n";
        $message .= "Phone: {$lead->phone}\n";
        $message .= "Status: " . ucfirst($lead->status) . "\n";
        $message .= "Last Contact: {$daysSinceLastContact} days ago\n";
        $message .= "Follow-up Type: " . $followUp->followup_type_display . "\n\n";
        
        if ($followUp->isOverdue()) {
            $message .= "🚨 OVERDUE FOLLOW-UP!\n";
        }
        
        $message .= "Action Required:\n";
        $message .= "• Contact the lead immediately\n";
        $message .= "• Update lead status\n";
        $message .= "• Mark follow-up as completed\n\n";
        $message .= "Don't let this lead go cold! 🔥";

        return $this->whatsAppService->sendText($counsellor->phone, $message);
    }

    /**
     * Create counsellor task for overdue follow-up
     */
    protected function createFollowUpTask(User $counsellor, Lead $lead, LeadFollowup $followUp): CounsellorTask
    {
        return CounsellorTask::create([
            'student_id' => null, // This is for a lead, not a student
            'task_type' => 'lead_followup',
            'priority' => 'high',
            'title' => "Overdue Lead Follow-up: {$lead->name}",
            'description' => "Lead {$lead->name} has an overdue follow-up ({$followUp->followup_type_display}). Last contacted {$lead->getDaysSinceLastContact()} days ago. Contact immediately to prevent lead loss.",
            'assigned_to' => $counsellor->id,
            'due_date' => now()->addHours(4), // 4 hours to complete
            'auto_created' => true,
        ]);
    }

    /**
     * Process lead nurturing automation
     */
    public function processLeadNurturing(): void
    {
        $nurtureLeads = $this->getLeadsForNurturing();
        
        foreach ($nurtureLeads as $lead) {
            $this->sendNurturingMessage($lead);
        }

        Log::info('Lead nurturing automation processed', [
            'leads_nurtured' => $nurtureLeads->count(),
        ]);
    }

    /**
     * Get leads that need nurturing messages
     */
    protected function getLeadsForNurturing(): Collection
    {
        return Lead::whereIn('status', ['contacted', 'interested'])
            ->where('last_contacted_at', '<=', now()->subDays(3)) // 3+ days since last contact
            ->where('last_contacted_at', '>=', now()->subDays(14)) // But not too old
            ->whereNotNull('phone')
            ->get();
    }

    /**
     * Send nurturing message to lead
     */
    protected function sendNurturingMessage(Lead $lead): bool
    {
        $daysSinceContact = $lead->getDaysSinceLastContact();
        $templates = $this->getNurturingTemplates();
        
        // Select template based on days since contact and lead status
        $template = $this->selectNurturingTemplate($templates, $lead, $daysSinceContact);
        
        $message = $this->personalizeNurturingMessage($template, $lead);
        
        $success = $this->whatsAppService->sendText($lead->phone, $message);
        
        if ($success) {
            $lead->update(['last_contacted_at' => now()]);
        }

        Log::info('Nurturing message sent', [
            'lead_id' => $lead->id,
            'days_since_contact' => $daysSinceContact,
            'template_used' => $template['name'],
            'success' => $success,
        ]);

        return $success;
    }

    /**
     * Get nurturing message templates
     */
    protected function getNurturingTemplates(): array
    {
        return [
            [
                'name' => 'value_proposition',
                'days_min' => 3,
                'days_max' => 5,
                'status' => ['contacted', 'interested'],
                'message' => "Hi {name}! 🌟\n\nJust wanted to share why students choose us:\n\n✅ Expert faculty with industry experience\n✅ Personalized attention & small batch sizes\n✅ 95% placement success rate\n✅ Flexible timing options\n\nStill thinking about {program}? We'd love to answer any questions!\n\nReply or call us anytime. 📞"
            ],
            [
                'name' => 'success_stories',
                'days_min' => 6,
                'days_max' => 8,
                'status' => ['contacted', 'interested'],
                'message' => "Hi {name}! 🎯\n\nThought you'd like to hear about Priya, who joined our {program} course last year:\n\n\"I was hesitant at first, but the personalized guidance and practical approach helped me land my dream job in just 6 months!\"\n\nReady to start your success story? Let's chat about your goals!\n\nCall us or reply here. 🚀"
            ],
            [
                'name' => 'limited_offer',
                'days_min' => 9,
                'days_max' => 12,
                'status' => ['contacted', 'interested'],
                'message' => "Hi {name}! ⏰\n\nSpecial opportunity for you:\n\n🎁 Early Bird Discount: 20% OFF\n🎁 Free study materials worth ₹5,000\n🎁 1-on-1 mentorship sessions\n\nValid only for this week! Don't miss out on starting your {program} journey.\n\nReady to secure your spot? Let's talk today! 📞"
            ],
            [
                'name' => 'final_check_in',
                'days_min' => 13,
                'days_max' => 14,
                'status' => ['contacted', 'interested'],
                'message' => "Hi {name}! 👋\n\nWe haven't heard from you in a while. We understand choosing the right program is a big decision.\n\nIf you have any concerns or questions about {program}, we're here to help!\n\nOr if you've decided to explore other options, we completely understand.\n\nJust let us know how we can assist you. 😊"
            ]
        ];
    }

    /**
     * Select appropriate nurturing template
     */
    protected function selectNurturingTemplate(array $templates, Lead $lead, int $daysSinceContact): array
    {
        $suitableTemplates = array_filter($templates, function ($template) use ($daysSinceContact, $lead) {
            return $daysSinceContact >= $template['days_min'] && 
                   $daysSinceContact <= $template['days_max'] &&
                   in_array($lead->status, $template['status']);
        });

        return !empty($suitableTemplates) ? reset($suitableTemplates) : $templates[0];
    }

    /**
     * Personalize nurturing message
     */
    protected function personalizeNurturingMessage(array $template, Lead $lead): string
    {
        $message = $template['message'];
        
        $replacements = [
            '{name}' => $lead->name,
            '{program}' => $lead->interested_program ?: 'our programs',
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $message);
    }

    /**
     * Process conversion and drop detection
     */
    public function processConversionDetection(): void
    {
        $this->detectConversions();
        $this->detectDroppedLeads();
    }

    /**
     * Detect and auto-mark conversions
     */
    protected function detectConversions(): void
    {
        // Leads that have been marked as interested and have recent positive activity
        $potentialConversions = Lead::where('status', 'interested')
            ->whereHas('followUps', function ($query) {
                $query->where('outcome', 'positive')
                    ->where('completed_at', '>=', now()->subDays(7));
            })
            ->get();

        foreach ($potentialConversions as $lead) {
            // Check if there's a student with matching details
            $existingStudent = \App\Models\Student::where('phone', $lead->phone)
                ->orWhere('email', $lead->email)
                ->first();

            if ($existingStudent) {
                $lead->update([
                    'status' => 'converted',
                    'converted_to_student_id' => $existingStudent->id,
                    'converted_at' => now(),
                ]);

                Log::info('Lead auto-converted', [
                    'lead_id' => $lead->id,
                    'student_id' => $existingStudent->id,
                ]);
            }
        }
    }

    /**
     * Detect and auto-mark dropped leads
     */
    protected function detectDroppedLeads(): void
    {
        $staleLeads = Lead::whereIn('status', ['new', 'contacted', 'interested'])
            ->where('created_at', '<=', now()->subDays(30)) // 30+ days old
            ->where('last_contacted_at', '<=', now()->subDays(14)) // No contact in 14+ days
            ->get();

        foreach ($staleLeads as $lead) {
            $lead->update([
                'status' => 'lost',
                'follow_up_notes' => 'Auto-marked as lost due to inactivity (30+ days old, no contact in 14+ days)',
            ]);

            Log::info('Lead auto-marked as lost', [
                'lead_id' => $lead->id,
                'days_since_creation' => $lead->created_at->diffInDays(now()),
                'days_since_contact' => $lead->getDaysSinceLastContact(),
            ]);
        }
    }

    /**
     * Calculate lead source ROI
     */
    public function calculateLeadSourceROI(int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        $sources = Lead::where('created_at', '>=', $startDate)
            ->selectRaw('source, COUNT(*) as total_leads, 
                        SUM(CASE WHEN status = "converted" THEN 1 ELSE 0 END) as converted_leads')
            ->groupBy('source')
            ->get();

        $roiData = [];
        
        foreach ($sources as $source) {
            $conversionRate = $source->total_leads > 0 ? 
                ($source->converted_leads / $source->total_leads) * 100 : 0;
            
            $roiData[] = [
                'source' => $source->source,
                'total_leads' => $source->total_leads,
                'converted_leads' => $source->converted_leads,
                'conversion_rate' => round($conversionRate, 2),
                'roi_score' => $this->calculateROIScore($source->source, $conversionRate),
            ];
        }

        return collect($roiData)->sortByDesc('roi_score')->values()->toArray();
    }

    /**
     * Calculate ROI score for lead source
     */
    protected function calculateROIScore(string $source, float $conversionRate): float
    {
        // Base score from conversion rate
        $score = $conversionRate;
        
        // Adjust based on source quality and cost
        $sourceMultipliers = [
            'referral' => 1.5,      // High quality, low cost
            'website' => 1.3,       // Good quality, low cost
            'walk_in' => 1.2,       // Good quality, no cost
            'social_media' => 1.1,  // Medium quality, low cost
            'phone' => 1.0,         // Medium quality, medium cost
            'advertisement' => 0.8, // Variable quality, high cost
            'other' => 0.9,         // Unknown quality
        ];

        return $score * ($sourceMultipliers[$source] ?? 1.0);
    }

    /**
     * Get lead automation statistics
     */
    public function getLeadAutomationStats(int $days = 7): array
    {
        $startDate = now()->subDays($days);
        
        return [
            'new_leads_processed' => Lead::where('created_at', '>=', $startDate)->count(),
            'welcome_messages_sent' => $this->getWelcomeMessagesSent($startDate),
            'follow_ups_processed' => LeadFollowup::where('updated_at', '>=', $startDate)->count(),
            'nurturing_messages_sent' => $this->getNurturingMessagesSent($startDate),
            'auto_conversions' => Lead::where('status', 'converted')
                ->where('converted_at', '>=', $startDate)
                ->count(),
            'auto_drops' => Lead::where('status', 'lost')
                ->where('updated_at', '>=', $startDate)
                ->whereNotNull('follow_up_notes')
                ->where('follow_up_notes', 'like', '%Auto-marked%')
                ->count(),
        ];
    }

    /**
     * Get welcome messages sent count
     */
    protected function getWelcomeMessagesSent($startDate): int
    {
        // This would be tracked in message logs
        // For now, estimate based on new leads
        return Lead::where('created_at', '>=', $startDate)
            ->whereNotNull('phone')
            ->count();
    }

    /**
     * Get nurturing messages sent count
     */
    protected function getNurturingMessagesSent($startDate): int
    {
        // This would be tracked in message logs
        // For now, estimate based on leads updated
        return Lead::whereIn('status', ['contacted', 'interested'])
            ->where('last_contacted_at', '>=', $startDate)
            ->count();
    }
}