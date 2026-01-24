<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\Student;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Carbon\Carbon;

class LeadService
{
    /**
     * Get leads with filtering and pagination
     */
    public function getLeads(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = Lead::with(['branch', 'assignedTo', 'convertedStudent']);

        // Apply filters
        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['source'])) {
            $query->where('source', $filters['source']);
        }

        if (isset($filters['assigned_to'])) {
            $query->where('assigned_to', $filters['assigned_to']);
        }

        if (isset($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    /**
     * Get lead statistics for a branch
     */
    public function getLeadStats(int $branchId): array
    {
        $baseQuery = Lead::where('branch_id', $branchId);

        return [
            'total_leads' => $baseQuery->count(),
            'new_leads' => $baseQuery->where('status', 'new')->count(),
            'contacted' => $baseQuery->where('status', 'contacted')->count(),
            'interested' => $baseQuery->where('status', 'interested')->count(),
            'converted' => $baseQuery->where('status', 'converted')->count(),
            'lost' => $baseQuery->where('status', 'lost')->count(),
            'pending_follow_up' => $baseQuery->pendingFollowUp()->count(),
            'conversion_rate' => $this->calculateConversionRate($branchId),
        ];
    }

    /**
     * Calculate conversion rate for a branch
     */
    public function calculateConversionRate(int $branchId): float
    {
        $totalLeads = Lead::where('branch_id', $branchId)->count();
        $convertedLeads = Lead::where('branch_id', $branchId)->where('status', 'converted')->count();

        return $totalLeads > 0 ? round(($convertedLeads / $totalLeads) * 100, 2) : 0;
    }

    /**
     * Get leads pending follow-up
     */
    public function getPendingFollowUpLeads(int $branchId): Collection
    {
        return Lead::where('branch_id', $branchId)
            ->pendingFollowUp()
            ->with(['branch', 'assignedTo'])
            ->orderBy('next_follow_up_at')
            ->get();
    }

    /**
     * Create a new lead
     */
    public function createLead(array $data): Lead
    {
        $data['last_contacted_at'] = now();
        
        return Lead::create($data);
    }

    /**
     * Update a lead
     */
    public function updateLead(Lead $lead, array $data): Lead
    {
        $data['last_contacted_at'] = now();
        
        $lead->update($data);
        
        return $lead->fresh();
    }

    /**
     * Convert lead to student
     */
    public function convertLeadToStudent(Lead $lead, array $studentData = []): Student
    {
        if ($lead->isConverted()) {
            return $lead->convertedStudent;
        }

        // Merge lead data with provided student data
        $studentData = array_merge([
            'branch_id' => $lead->branch_id,
            'name' => $lead->name,
            'email' => $lead->email,
            'phone' => $lead->phone,
            'status' => 'active',
        ], $studentData);

        // Create the student
        $student = Student::create($studentData);

        // Update the lead
        $lead->update([
            'status' => 'converted',
            'converted_to_student_id' => $student->id,
            'converted_at' => now(),
        ]);

        return $student;
    }

    /**
     * Mark lead as lost
     */
    public function markLeadAsLost(Lead $lead, string $reason = null): Lead
    {
        $notes = $lead->follow_up_notes ?? '';
        if ($reason) {
            $notes .= ($notes ? "\n" : '') . "Lost: " . $reason;
        }

        $lead->update([
            'status' => 'lost',
            'follow_up_notes' => $notes,
            'next_follow_up_at' => null,
        ]);

        return $lead->fresh();
    }

    /**
     * Assign lead to a user
     */
    public function assignLead(Lead $lead, User $user): Lead
    {
        $lead->update(['assigned_to' => $user->id]);
        
        return $lead->fresh();
    }

    /**
     * Get lead sources with counts
     */
    public function getLeadSourceStats(int $branchId): array
    {
        return Lead::where('branch_id', $branchId)
            ->selectRaw('source, COUNT(*) as count')
            ->groupBy('source')
            ->pluck('count', 'source')
            ->toArray();
    }

    /**
     * Get leads by date range
     */
    public function getLeadsByDateRange(int $branchId, Carbon $startDate, Carbon $endDate): Collection
    {
        return Lead::where('branch_id', $branchId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['assignedTo', 'convertedStudent'])
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Get conversion analytics
     */
    public function getConversionAnalytics(int $branchId, int $days = 30): array
    {
        $startDate = now()->subDays($days);
        
        $leads = Lead::where('branch_id', $branchId)
            ->where('created_at', '>=', $startDate)
            ->get();

        $converted = $leads->where('status', 'converted');
        $avgConversionTime = $converted->avg(function ($lead) {
            return $lead->created_at->diffInDays($lead->converted_at);
        });

        return [
            'total_leads' => $leads->count(),
            'converted_leads' => $converted->count(),
            'conversion_rate' => $leads->count() > 0 ? round(($converted->count() / $leads->count()) * 100, 2) : 0,
            'avg_conversion_time_days' => $avgConversionTime ? round($avgConversionTime, 1) : 0,
            'leads_by_source' => $leads->groupBy('source')->map->count(),
            'conversions_by_source' => $converted->groupBy('source')->map->count(),
        ];
    }

    /**
     * Get overdue follow-ups
     */
    public function getOverdueFollowUps(int $branchId): Collection
    {
        return Lead::where('branch_id', $branchId)
            ->whereNotNull('next_follow_up_at')
            ->where('next_follow_up_at', '<', now())
            ->whereIn('status', ['new', 'contacted', 'interested'])
            ->with(['assignedTo'])
            ->orderBy('next_follow_up_at')
            ->get();
    }

    /**
     * Bulk assign leads to a user
     */
    public function bulkAssignLeads(array $leadIds, User $user): int
    {
        return Lead::whereIn('id', $leadIds)->update(['assigned_to' => $user->id]);
    }

    /**
     * Get lead activity summary
     */
    public function getLeadActivitySummary(int $branchId, int $days = 7): array
    {
        $startDate = now()->subDays($days);
        
        return [
            'new_leads' => Lead::where('branch_id', $branchId)
                ->where('created_at', '>=', $startDate)
                ->count(),
            'contacted_leads' => Lead::where('branch_id', $branchId)
                ->where('last_contacted_at', '>=', $startDate)
                ->count(),
            'converted_leads' => Lead::where('branch_id', $branchId)
                ->where('converted_at', '>=', $startDate)
                ->count(),
            'lost_leads' => Lead::where('branch_id', $branchId)
                ->where('status', 'lost')
                ->where('updated_at', '>=', $startDate)
                ->count(),
        ];
    }
}