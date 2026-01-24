<?php

namespace Tests\Property;

use Tests\Property\PropertyTestCase;
use App\Contracts\AttendanceMonitorInterface;
use App\Contracts\ProfileManagerInterface;
use App\Contracts\CalendarServiceInterface;
use App\Contracts\ScheduleServiceInterface;
use App\Contracts\AssignmentManagerInterface;
use App\Contracts\DoubtSystemInterface;
use App\Contracts\AnnouncementSystemInterface;
use App\Contracts\TeacherAttendanceInterface;

/**
 * Feature: education-dashboard-enhancements, Property 1: Interface implementation consistency
 * 
 * Property-based tests to verify that all interfaces are properly defined
 * and have consistent method signatures across the system.
 */
class InterfaceComplianceTest extends PropertyTestCase
{
    /**
     * Test that all interfaces have the expected methods
     * 
     * **Validates: Requirements (foundational)**
     */
    public function test_all_interfaces_have_required_methods(): void
    {
        $interfaceMethodMap = [
            AttendanceMonitorInterface::class => [
                'checkThresholds',
                'getAlertsForDashboard',
                'updateThreshold',
                'getThreshold',
                'getStudentsExceedingThreshold'
            ],
            ProfileManagerInterface::class => [
                'getProfileFields',
                'updateProfile',
                'getEmergencyContacts',
                'updateEmergencyContacts',
                'getValidationRules'
            ],
            CalendarServiceInterface::class => [
                'getEventsForUser',
                'getUpcomingEvents',
                'createEvent',
                'getEventsForDate',
                'getRoleSpecificEventTypes'
            ],
            ScheduleServiceInterface::class => [
                'getTeacherSchedule',
                'getStudentSchedule',
                'getBatchSchedule',
                'getCurrentOrNextClass',
                'detectConflicts',
                'formatForTable'
            ],
            AssignmentManagerInterface::class => [
                'getAssignmentsForGrading',
                'updateGrades',
                'notifyStudents',
                'getSubmissionsWithGradingStatus',
                'performBulkGrading'
            ],
            DoubtSystemInterface::class => [
                'getFilteredDoubts',
                'archiveDoubt',
                'getOpenDoubtsCount',
                'getDoubtsByStatus',
                'searchArchivedDoubts'
            ],
            AnnouncementSystemInterface::class => [
                'submitForApproval',
                'approveAnnouncement',
                'rejectAnnouncement',
                'getPendingAnnouncements',
                'getApprovalHistory'
            ],
            TeacherAttendanceInterface::class => [
                'markPresent',
                'getPendingApprovals',
                'approveAttendance',
                'rejectAttendance',
                'processEndOfDayAbsences',
                'getAttendanceHistory'
            ]
        ];

        foreach ($interfaceMethodMap as $interface => $expectedMethods) {
            $this->assertTrue(
                interface_exists($interface),
                "Interface {$interface} should exist"
            );

            $reflection = new \ReflectionClass($interface);
            $actualMethods = array_map(
                fn($method) => $method->getName(),
                $reflection->getMethods()
            );

            foreach ($expectedMethods as $expectedMethod) {
                $this->assertContains(
                    $expectedMethod,
                    $actualMethods,
                    "Interface {$interface} should have method {$expectedMethod}"
                );
            }
        }
    }

    /**
     * Test that interface methods have consistent return type patterns
     * 
     * **Validates: Requirements (foundational)**
     */
    public function test_interface_methods_have_consistent_return_types(): void
    {
        $interfaces = [
            AttendanceMonitorInterface::class,
            ProfileManagerInterface::class,
            CalendarServiceInterface::class,
            ScheduleServiceInterface::class,
            AssignmentManagerInterface::class,
            DoubtSystemInterface::class,
            AnnouncementSystemInterface::class,
            TeacherAttendanceInterface::class,
        ];

        foreach ($interfaces as $interface) {
            $reflection = new \ReflectionClass($interface);
            $methods = $reflection->getMethods();

            foreach ($methods as $method) {
                // Verify that methods have return type declarations where expected
                $methodName = $method->getName();
                
                // Methods that should return boolean
                if (in_array($methodName, ['updateThreshold', 'updateProfile', 'archiveDoubt', 'submitForApproval', 'approveAnnouncement', 'rejectAnnouncement', 'approveAttendance', 'rejectAttendance', 'updateGrades', 'performBulkGrading', 'updateEmergencyContacts'])) {
                    $this->assertTrue(
                        $method->hasReturnType(),
                        "Method {$interface}::{$methodName} should have a return type declaration"
                    );
                }

                // Methods that should return Collection
                if (in_array($methodName, ['checkThresholds', 'getAlertsForDashboard', 'getEmergencyContacts', 'getEventsForUser', 'getUpcomingEvents', 'getEventsForDate', 'getAssignmentsForGrading', 'getSubmissionsWithGradingStatus', 'getFilteredDoubts', 'getDoubtsByStatus', 'searchArchivedDoubts', 'getPendingAnnouncements', 'getApprovalHistory', 'getPendingApprovals', 'getAttendanceHistory', 'getStudentsExceedingThreshold'])) {
                    $this->assertTrue(
                        $method->hasReturnType(),
                        "Method {$interface}::{$methodName} should have a return type declaration"
                    );
                }

                // Methods that should return int
                if (in_array($methodName, ['getThreshold', 'getOpenDoubtsCount', 'processEndOfDayAbsences'])) {
                    $this->assertTrue(
                        $method->hasReturnType(),
                        "Method {$interface}::{$methodName} should have a return type declaration"
                    );
                }
            }
        }
    }

    /**
     * Test that all interfaces are properly namespaced
     * 
     * **Validates: Requirements (foundational)**
     */
    public function test_interfaces_are_properly_namespaced(): void
    {
        $interfaces = [
            AttendanceMonitorInterface::class,
            ProfileManagerInterface::class,
            CalendarServiceInterface::class,
            ScheduleServiceInterface::class,
            AssignmentManagerInterface::class,
            DoubtSystemInterface::class,
            AnnouncementSystemInterface::class,
            TeacherAttendanceInterface::class,
        ];

        foreach ($interfaces as $interface) {
            $reflection = new \ReflectionClass($interface);
            
            $this->assertEquals(
                'App\\Contracts',
                $reflection->getNamespaceName(),
                "Interface {$interface} should be in App\\Contracts namespace"
            );

            $this->assertStringEndsWith(
                'Interface',
                $reflection->getShortName(),
                "Interface {$interface} should end with 'Interface'"
            );
        }
    }
}