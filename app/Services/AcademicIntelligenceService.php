<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\CourseRegistration;
use App\Models\Result;
use App\Models\Semester;
use App\Models\User;

class AcademicIntelligenceService
{
    /**
     * Calculate GPA for a specific semester
     */
    public function calculateSemesterGpa(User $student, Semester $semester): array
    {
        $results = Result::where('student_user_id', $student->id)
            ->where('semester_id', $semester->id)
            ->where('status', 'published')
            ->get();

        if ($results->isEmpty()) {
            return [
                'gpa' => 0.00,
                'total_credits' => 0.0,
                'earned_credits' => 0.0,
                'course_count' => 0,
            ];
        }

        $totalWeightedPoints = 0.0;
        $totalCreditsAttempted = 0.0;
        $totalCreditsEarned = 0.0;

        foreach ($results as $res) {
            $course = $res->course;
            $credits = (float) ($course ? $course->credit_hours : 3.0);
            $gradePoint = (float) $res->grade_point;

            $totalCreditsAttempted += $credits;
            $totalWeightedPoints += ($gradePoint * $credits);

            if ($gradePoint > 0.0) {
                $totalCreditsEarned += $credits;
            }
        }

        $gpa = $totalCreditsAttempted > 0 ? round($totalWeightedPoints / $totalCreditsAttempted, 2) : 0.00;

        return [
            'gpa' => $gpa,
            'total_credits' => $totalCreditsAttempted,
            'earned_credits' => $totalCreditsEarned,
            'course_count' => $results->count(),
        ];
    }

    /**
     * Calculate Cumulative GPA (CGPA) and update student profile
     */
    public function calculateCumulativeGpa(User $student): float
    {
        $allResults = Result::where('student_user_id', $student->id)
            ->where('status', 'published')
            ->get();

        if ($allResults->isEmpty()) {
            return 0.00;
        }

        $totalWeightedPoints = 0.0;
        $totalCreditsAttempted = 0.0;
        $totalCreditsEarned = 0.0;

        // Group by course_id to handle retakes properly (take best grade)
        $courseResults = $allResults->groupBy('course_id');

        foreach ($courseResults as $courseId => $attempts) {
            $bestAttempt = $attempts->sortByDesc('grade_point')->first();
            $course = $bestAttempt->course;
            $credits = (float) ($course ? $course->credit_hours : 3.0);
            $gradePoint = (float) $bestAttempt->grade_point;

            $totalCreditsAttempted += $credits;
            $totalWeightedPoints += ($gradePoint * $credits);

            if ($gradePoint > 0.0) {
                $totalCreditsEarned += $credits;
            }
        }

        $cgpa = $totalCreditsAttempted > 0 ? round($totalWeightedPoints / $totalCreditsAttempted, 2) : 0.00;

        // Update student profile
        if ($student->studentProfile) {
            $student->studentProfile->update([
                'current_cgpa' => $cgpa,
                'completed_credits' => $totalCreditsEarned,
                'remaining_credits' => max(0, 140.0 - $totalCreditsEarned),
                'academic_status' => $cgpa < 2.00 ? 'probation' : 'good_standing',
            ]);
        }

        return $cgpa;
    }

    /**
     * Calculate attendance percentage across all courses or for a section
     */
    public function calculateAttendancePercentage(User $student, ?int $sectionId = null): array
    {
        $query = AttendanceRecord::where('student_user_id', $student->id);

        if ($sectionId) {
            $query->whereHas('session', fn($q) => $q->where('section_id', $sectionId));
        }

        $totalSessions = $query->count();
        if ($totalSessions === 0) {
            return [
                'percentage' => 100.0,
                'total_sessions' => 0,
                'present_count' => 0,
                'late_count' => 0,
                'absent_count' => 0,
            ];
        }

        $presentCount = (clone $query)->where('status', 'present')->count();
        $lateCount = (clone $query)->where('status', 'late')->count();
        $absentCount = (clone $query)->where('status', 'absent')->count();
        $excusedCount = (clone $query)->where('status', 'excused')->count();

        // 2 late attendances = 1 present equivalent, excused does not penalize
        $effectiveAttended = $presentCount + ($lateCount * 0.5) + $excusedCount;
        $percentage = round(($effectiveAttended / $totalSessions) * 100, 1);

        return [
            'percentage' => min(100.0, $percentage),
            'total_sessions' => $totalSessions,
            'present_count' => $presentCount,
            'late_count' => $lateCount,
            'absent_count' => $absentCount,
        ];
    }

    /**
     * Compute academic risk assessment with transparent indicators
     */
    public function assessAcademicRisk(User $student): array
    {
        $cgpa = (float) ($student->studentProfile?->current_cgpa ?? 0.00);
        $attendance = $this->calculateAttendancePercentage($student);
        $attendancePct = $attendance['percentage'];

        // Course failures
        $failedCoursesCount = Result::where('student_user_id', $student->id)
            ->where('letter_grade', 'F')
            ->count();

        $riskScore = 0;
        $indicators = [];

        if ($cgpa > 0.0 && $cgpa < 2.25) {
            $riskScore += 40;
            $indicators[] = "Critically low CGPA ({$cgpa}) - below academic minimum standard";
        } elseif ($cgpa >= 2.25 && $cgpa < 2.75) {
            $riskScore += 20;
            $indicators[] = "Borderline CGPA ({$cgpa}) requires academic coaching";
        }

        if ($attendancePct < 70.0 && $attendance['total_sessions'] >= 5) {
            $riskScore += 35;
            $indicators[] = "Severe attendance shortage ({$attendancePct}%) - risk of exam debarment";
        } elseif ($attendancePct < 80.0 && $attendance['total_sessions'] >= 5) {
            $riskScore += 15;
            $indicators[] = "Low attendance percentage ({$attendancePct}%)";
        }

        if ($failedCoursesCount >= 2) {
            $riskScore += 30;
            $indicators[] = "{$failedCoursesCount} course failures recorded";
        } elseif ($failedCoursesCount === 1) {
            $riskScore += 15;
            $indicators[] = "1 course failure recorded requiring retake";
        }

        $level = match (true) {
            $riskScore >= 60 => 'Critical Risk',
            $riskScore >= 35 => 'Moderate Risk',
            $riskScore > 0 => 'Low Risk',
            default => 'Good Standing',
        };

        $badgeColor = match ($level) {
            'Critical Risk' => 'danger',
            'Moderate Risk' => 'warning',
            'Low Risk' => 'info',
            default => 'success',
        };

        return [
            'level' => $level,
            'score' => min(100, $riskScore),
            'badge_color' => $badgeColor,
            'indicators' => $indicators,
            'cgpa' => $cgpa,
            'attendance_percentage' => $attendancePct,
            'failed_count' => $failedCoursesCount,
        ];
    }
}

