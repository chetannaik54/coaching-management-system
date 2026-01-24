<?php

namespace App\Services;

use App\Models\Test;
use App\Models\TestAttempt;
use App\Models\Batch;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TestAnalyticsService
{
    /**
     * Get comprehensive test performance analytics
     */
    public function getTestPerformanceAnalytics($filters = [])
    {
        $query = Test::with(['batch', 'attempts.student']);

        // Apply filters
        if (isset($filters['test_id']) && $filters['test_id'] !== 'all') {
            $query->where('id', $filters['test_id']);
        }

        if (isset($filters['batch_id']) && $filters['batch_id'] !== 'all') {
            $query->where('batch_id', $filters['batch_id']);
        }

        if (isset($filters['date_from'])) {
            $query->where('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('created_at', '<=', $filters['date_to']);
        }

        // Apply branch scope for non-owners
        if (auth()->user() && !auth()->user()->hasRole('owner')) {
            $query->whereHas('batch', function ($q) {
                $q->where('branch_id', auth()->user()->branch_id);
            });
        }

        $tests = $query->get();

        return [
            'overview' => $this->getOverviewStats($tests),
            'test_breakdown' => $this->getTestBreakdown($tests),
            'performance_trends' => $this->getPerformanceTrends($tests),
            'difficulty_analysis' => $this->getDifficultyAnalysis($tests),
            'student_performance' => $this->getStudentPerformanceDistribution($tests),
            'batch_comparison' => $this->getBatchComparison($tests),
        ];
    }

    /**
     * Get overview statistics
     */
    private function getOverviewStats($tests)
    {
        $totalTests = $tests->count();
        $totalAttempts = $tests->sum(function ($test) {
            return $test->attempts->where('status', 'submitted')->count();
        });

        $allAttempts = collect();
        foreach ($tests as $test) {
            $allAttempts = $allAttempts->merge($test->attempts->where('status', 'submitted'));
        }

        if ($allAttempts->isEmpty()) {
            return [
                'total_tests' => $totalTests,
                'total_attempts' => 0,
                'average_score' => 0,
                'highest_score' => 0,
                'lowest_score' => 0,
                'pass_rate' => 0,
                'completion_rate' => 0,
            ];
        }

        $scores = $allAttempts->pluck('marks_obtained');
        $totalMarks = $allAttempts->map(function ($attempt) {
            return $attempt->test->total_marks;
        });

        $percentages = $allAttempts->map(function ($attempt) {
            return $attempt->getPercentage();
        });

        $passedAttempts = $allAttempts->filter(function ($attempt) {
            return $attempt->hasPassedTest();
        });

        return [
            'total_tests' => $totalTests,
            'total_attempts' => $totalAttempts,
            'average_score' => round($percentages->average(), 2),
            'highest_score' => $percentages->max(),
            'lowest_score' => $percentages->min(),
            'pass_rate' => $totalAttempts > 0 ? round(($passedAttempts->count() / $totalAttempts) * 100, 2) : 0,
            'completion_rate' => $this->getCompletionRate($tests),
        ];
    }

    /**
     * Get test-wise breakdown
     */
    private function getTestBreakdown($tests)
    {
        return $tests->map(function ($test) {
            $attempts = $test->attempts->where('status', 'submitted');
            $stats = $test->getStatistics();
            
            return [
                'id' => $test->id,
                'title' => $test->title,
                'batch_name' => $test->batch->name,
                'total_marks' => $test->total_marks,
                'passing_marks' => $test->passing_marks,
                'attempts_count' => $attempts->count(),
                'average_score' => $stats['average_score'],
                'highest_score' => $stats['highest_score'],
                'lowest_score' => $stats['lowest_score'],
                'pass_rate' => $stats['pass_rate'],
                'difficulty_level' => $this->calculateDifficultyLevel($stats['average_score']),
                'created_at' => $test->created_at->format('Y-m-d'),
            ];
        })->sortByDesc('created_at')->values();
    }

    /**
     * Get performance trends over time
     */
    private function getPerformanceTrends($tests)
    {
        $monthlyData = [];
        
        foreach ($tests as $test) {
            $month = $test->created_at->format('Y-m');
            
            if (!isset($monthlyData[$month])) {
                $monthlyData[$month] = [
                    'month' => $month,
                    'tests_count' => 0,
                    'total_attempts' => 0,
                    'total_score' => 0,
                    'passed_attempts' => 0,
                ];
            }
            
            $attempts = $test->attempts->where('status', 'submitted');
            $monthlyData[$month]['tests_count']++;
            $monthlyData[$month]['total_attempts'] += $attempts->count();
            
            foreach ($attempts as $attempt) {
                $monthlyData[$month]['total_score'] += $attempt->getPercentage();
                if ($attempt->hasPassedTest()) {
                    $monthlyData[$month]['passed_attempts']++;
                }
            }
        }

        // Calculate averages and format data
        return collect($monthlyData)->map(function ($data) {
            return [
                'month' => $data['month'],
                'tests_count' => $data['tests_count'],
                'average_score' => $data['total_attempts'] > 0 ? 
                    round($data['total_score'] / $data['total_attempts'], 2) : 0,
                'pass_rate' => $data['total_attempts'] > 0 ? 
                    round(($data['passed_attempts'] / $data['total_attempts']) * 100, 2) : 0,
            ];
        })->sortBy('month')->values();
    }

    /**
     * Get difficulty analysis
     */
    private function getDifficultyAnalysis($tests)
    {
        $difficulty = ['Easy' => 0, 'Medium' => 0, 'Hard' => 0];
        
        foreach ($tests as $test) {
            $stats = $test->getStatistics();
            $level = $this->calculateDifficultyLevel($stats['average_score']);
            $difficulty[$level]++;
        }

        return $difficulty;
    }

    /**
     * Get student performance distribution
     */
    private function getStudentPerformanceDistribution($tests)
    {
        $distribution = [
            'Excellent (90-100%)' => 0,
            'Good (80-89%)' => 0,
            'Average (70-79%)' => 0,
            'Below Average (60-69%)' => 0,
            'Poor (50-59%)' => 0,
            'Fail (<50%)' => 0,
        ];

        foreach ($tests as $test) {
            $attempts = $test->attempts->where('status', 'submitted');
            
            foreach ($attempts as $attempt) {
                $percentage = $attempt->getPercentage();
                
                if ($percentage >= 90) {
                    $distribution['Excellent (90-100%)']++;
                } elseif ($percentage >= 80) {
                    $distribution['Good (80-89%)']++;
                } elseif ($percentage >= 70) {
                    $distribution['Average (70-79%)']++;
                } elseif ($percentage >= 60) {
                    $distribution['Below Average (60-69%)']++;
                } elseif ($percentage >= 50) {
                    $distribution['Poor (50-59%)']++;
                } else {
                    $distribution['Fail (<50%)']++;
                }
            }
        }

        return $distribution;
    }

    /**
     * Get batch-wise comparison
     */
    private function getBatchComparison($tests)
    {
        $batchData = [];
        
        foreach ($tests as $test) {
            $batchId = $test->batch_id;
            $batchName = $test->batch->name;
            
            if (!isset($batchData[$batchId])) {
                $batchData[$batchId] = [
                    'batch_id' => $batchId,
                    'batch_name' => $batchName,
                    'tests_count' => 0,
                    'total_attempts' => 0,
                    'total_score' => 0,
                    'passed_attempts' => 0,
                ];
            }
            
            $attempts = $test->attempts->where('status', 'submitted');
            $batchData[$batchId]['tests_count']++;
            $batchData[$batchId]['total_attempts'] += $attempts->count();
            
            foreach ($attempts as $attempt) {
                $batchData[$batchId]['total_score'] += $attempt->getPercentage();
                if ($attempt->hasPassedTest()) {
                    $batchData[$batchId]['passed_attempts']++;
                }
            }
        }

        return collect($batchData)->map(function ($data) {
            return [
                'batch_name' => $data['batch_name'],
                'tests_count' => $data['tests_count'],
                'average_score' => $data['total_attempts'] > 0 ? 
                    round($data['total_score'] / $data['total_attempts'], 2) : 0,
                'pass_rate' => $data['total_attempts'] > 0 ? 
                    round(($data['passed_attempts'] / $data['total_attempts']) * 100, 2) : 0,
            ];
        })->sortByDesc('average_score')->values();
    }

    /**
     * Calculate difficulty level based on average score
     */
    private function calculateDifficultyLevel($averageScore)
    {
        if ($averageScore >= 80) {
            return 'Easy';
        } elseif ($averageScore >= 60) {
            return 'Medium';
        } else {
            return 'Hard';
        }
    }

    /**
     * Calculate completion rate
     */
    private function getCompletionRate($tests)
    {
        $totalExpectedAttempts = 0;
        $actualAttempts = 0;

        foreach ($tests as $test) {
            // Get enrolled students for this test's batch
            $enrolledStudents = $test->batch->students()
                ->wherePivot('status', 'active')
                ->count();
            
            $totalExpectedAttempts += $enrolledStudents;
            $actualAttempts += $test->attempts->where('status', 'submitted')->count();
        }

        return $totalExpectedAttempts > 0 ? 
            round(($actualAttempts / $totalExpectedAttempts) * 100, 2) : 0;
    }

    /**
     * Get individual student performance report
     */
    public function getStudentPerformanceReport($studentId, $filters = [])
    {
        $student = Student::findOrFail($studentId);
        
        $query = TestAttempt::with(['test.batch'])
            ->where('student_id', $studentId)
            ->where('status', 'submitted');

        if (isset($filters['date_from'])) {
            $query->where('submitted_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('submitted_at', '<=', $filters['date_to']);
        }

        $attempts = $query->orderBy('submitted_at', 'desc')->get();

        return [
            'student' => $student,
            'summary' => [
                'total_tests' => $attempts->count(),
                'average_score' => $attempts->avg(function ($attempt) {
                    return $attempt->getPercentage();
                }),
                'highest_score' => $attempts->max(function ($attempt) {
                    return $attempt->getPercentage();
                }),
                'lowest_score' => $attempts->min(function ($attempt) {
                    return $attempt->getPercentage();
                }),
                'pass_rate' => $attempts->count() > 0 ? 
                    ($attempts->filter(function ($attempt) {
                        return $attempt->hasPassedTest();
                    })->count() / $attempts->count()) * 100 : 0,
            ],
            'attempts' => $attempts->map(function ($attempt) {
                return [
                    'test_title' => $attempt->test->title,
                    'batch_name' => $attempt->test->batch->name,
                    'marks_obtained' => $attempt->marks_obtained,
                    'total_marks' => $attempt->test->total_marks,
                    'percentage' => $attempt->getPercentage(),
                    'grade' => $attempt->getGrade(),
                    'passed' => $attempt->hasPassedTest(),
                    'submitted_at' => $attempt->submitted_at->format('Y-m-d H:i'),
                ];
            }),
        ];
    }

    /**
     * Export analytics data
     */
    public function exportAnalytics($filters = [])
    {
        $analytics = $this->getTestPerformanceAnalytics($filters);
        
        return [
            'generated_at' => now()->format('Y-m-d H:i:s'),
            'filters_applied' => $filters,
            'data' => $analytics,
        ];
    }
}