<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\EmployeeShift;
use App\Models\LeaveApproval;
use App\Models\TimeUpdate;
use App\Models\ShortLeave;
use App\Models\OvertimeApproval;
use App\Models\OnDuty;
use App\Models\SpecialDays;
use App\Models\LoanAndAdvanceApproval;
use Carbon\Carbon;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware(['auth', 'verified']);
    }

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        if (auth()->user()->role == 'Employee') {
            return redirect('/employee/dashboard');
        }

        $today = date('Y-m-d');
        $todayCarbon = Carbon::parse($today);
        $currentDay = (int) $todayCarbon->day;
        $currentMonth = (int) $todayCarbon->month;
        $currentYear = (int) $todayCarbon->year;

        // 1. Determine Today's Calendar Status (Working Day / Holiday / Weekoff / Halfday)
        $specialDayToday = SpecialDays::where('special_day', $today)->first();
        $isSunday = $todayCarbon->dayOfWeek === Carbon::SUNDAY;

        if ($specialDayToday && $specialDayToday->day_type === 'Holiday') {
            $dayStatus = [
                'type' => 'Holiday',
                'label' => 'Holiday' . ($specialDayToday->remark ? ' • ' . $specialDayToday->remark : ''),
                'is_off' => true,
            ];
        } elseif (($specialDayToday && $specialDayToday->day_type === 'Weekoff') || $isSunday) {
            $dayStatus = [
                'type' => 'Weekoff',
                'label' => $isSunday ? 'Sunday Weekoff' : ('Weekly Off' . ($specialDayToday->remark && strtolower($specialDayToday->remark) !== 'wo' ? ' • ' . $specialDayToday->remark : '')),
                'is_off' => true,
            ];
        } elseif ($specialDayToday && $specialDayToday->day_type === 'Halfday') {
            $dayStatus = [
                'type' => 'Halfday',
                'label' => 'Half-Day' . ($specialDayToday->remark ? ' • ' . $specialDayToday->remark : ''),
                'is_off' => false,
            ];
        } else {
            $dayStatus = [
                'type' => 'Working Day',
                'label' => 'Working Day',
                'is_off' => false,
            ];
        }

        // 2. Smart Live Attendance Breakdown (No double-counting, Holiday & Leave aware)
        $activeEmployees = Employee::active()
            ->with('employee_photo')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name', 'employee_code', 'dob', 'doj']);

        $activeIds = $activeEmployees->pluck('id');
        $totalEmployee = $activeEmployees->count();

        $todayShifts = EmployeeShift::where('dt', $today)
            ->whereIn('employee_id', $activeIds)
            ->with(['employee_attendance', 'time_update'])
            ->get()
            ->keyBy('employee_id');

        $approvedLeaveEmpIds = LeaveApproval::where('on_date', $today)
            ->where('status', 'Approved')
            ->whereIn('employee_id', $activeIds)
            ->pluck('employee_id')
            ->unique();

        $onDutyEmpIds = OnDuty::where('on_date', $today)
            ->whereIn('employee_id', $activeIds)
            ->pluck('employee_id')
            ->unique();

        $present = 0;
        $lateToday = 0;
        $onLeaveToday = 0;
        $onDutyToday = 0;
        $absent = 0;
        $unassignedShiftEmployees = [];

        foreach ($activeEmployees as $emp) {
            $shift = $todayShifts->get($emp->id);
            $hasPunch = $shift && (
                $shift->employee_attendance->isNotEmpty() ||
                ($shift->time_update && $shift->time_update->status === 'Approved')
            );

            if ($hasPunch) {
                $present++;
                if (($shift->late ?? 0) > 0) {
                    $lateToday++;
                }
            } elseif ($onDutyEmpIds->contains($emp->id)) {
                $onDutyToday++;
            } elseif ($approvedLeaveEmpIds->contains($emp->id)) {
                $onLeaveToday++;
            } elseif (!$shift) {
                $unassignedShiftEmployees[] = [
                    'name' => trim($emp->first_name . ' ' . $emp->last_name),
                    'code' => $emp->employee_code,
                ];
            } else {
                if (!$dayStatus['is_off'] && !in_array($shift->status, ['Weekoff', 'Holiday'])) {
                    $absent++;
                }
            }
        }

        // 3. Pending Approvals Summary & Recent Items (for 1-click Approve / Reject)
        $leavePendingCount = LeaveApproval::whereHas('employee')->where('status', 'Pending')->count();
        $timePendingCount = TimeUpdate::whereHas('employee')->where('status', 'Pending')->count();
        $shortPendingCount = ShortLeave::whereHas('employee')->where('status', 'Pending')->count();
        $otPendingCount = OvertimeApproval::whereHas('employee')->where('status', 'Pending')->count();
        $pendingCount = $leavePendingCount + $timePendingCount + $shortPendingCount + $otPendingCount;

        $formatPendingItem = function ($r, string $type, string $details, ?string $reason) {
            return [
                'uid' => $type . '-' . $r->id,
                'id' => $r->id,
                'type' => $type,
                'employee_name' => trim(($r->employee?->first_name ?? '') . ' ' . ($r->employee?->last_name ?? '')) ?: 'Unknown',
                'employee_code' => $r->employee?->employee_code ?? 'N/A',
                'on_date' => $r->on_date,
                'date_formatted' => $r->on_date ? Carbon::parse($r->on_date)->format('d M, Y') : '--',
                'details' => $details,
                'reason' => $reason ?: '',
                'sort_ts' => $r->created_at ? $r->created_at->timestamp : 0,
                'created_human' => $r->created_at ? $r->created_at->diffForHumans() : 'Recently',
            ];
        };

        $leaves = LeaveApproval::with(['employee', 'leave_master'])
            ->whereHas('employee')
            ->where('status', 'Pending')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($r) => $formatPendingItem(
                $r,
                'Leave',
                ($r->leave_master ? $r->leave_master->leave_type : 'Leave') . ($r->is_halfday === 'Yes' ? ' (Half Day)' : ''),
                $r->reason
            ));

        $times = TimeUpdate::with('employee')
            ->whereHas('employee')
            ->where('status', 'Pending')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($r) => $formatPendingItem(
                $r,
                'Time Update',
                "{$r->in_time} - {$r->out_time}",
                $r->reason
            ));

        $shorts = ShortLeave::with('employee')
            ->whereHas('employee')
            ->where('status', 'Pending')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($r) => $formatPendingItem(
                $r,
                'Short Leave',
                "{$r->in_time} - {$r->out_time}",
                $r->reason
            ));

        $ots = OvertimeApproval::with('employee')
            ->whereHas('employee')
            ->where('status', 'Pending')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn($r) => $formatPendingItem(
                $r,
                'Overtime',
                "{$r->hrs} Hours",
                $r->note
            ));

        $recentPending = $leaves
            ->concat($times)
            ->concat($shorts)
            ->concat($ots)
            ->sortByDesc('sort_ts')
            ->take(8)
            ->values();

        // 4. Proactive Payroll Readiness & Health Alerts + Active Loans Tracker
        $missingSalaryStaff = Employee::active()
            ->doesntHave('employee_salaries')
            ->get(['id', 'first_name', 'last_name', 'employee_code'])
            ->map(fn($e) => ['name' => trim($e->first_name . ' ' . $e->last_name), 'code' => $e->employee_code])
            ->values();

        $missingBankStaff = Employee::active()
            ->doesntHave('employee_bank')
            ->get(['id', 'first_name', 'last_name', 'employee_code'])
            ->map(fn($e) => ['name' => trim($e->first_name . ' ' . $e->last_name), 'code' => $e->employee_code])
            ->values();

        $activeLoans = LoanAndAdvanceApproval::whereHas('employee', fn($q) => $q->whereNull('doe'))
            ->where('status', 'Approved')
            ->where(function ($q) use ($today) {
                $q->whereNull('close_date')->orWhere('close_date', '>=', $today);
            })
            ->get();

        $healthData = [
            'unassigned_shifts_count' => count($unassignedShiftEmployees),
            'unassigned_shifts_sample' => array_slice($unassignedShiftEmployees, 0, 3),
            'missing_salary_count' => $missingSalaryStaff->count(),
            'missing_salary_sample' => $missingSalaryStaff->take(3)->values(),
            'missing_bank_count' => $missingBankStaff->count(),
            'missing_bank_sample' => $missingBankStaff->take(3)->values(),
            'active_loans_count' => $activeLoans->count(),
            'monthly_emi_total' => round($activeLoans->where('is_pause', 'No')->whereNotNull('disbursed_date')->sum('emi_amount')),
            'pending_disbursal_count' => $activeLoans->whereNull('disbursed_date')->count(),
        ];

        // 5. Upcoming Holidays from Calendar
        $upcomingHolidays = SpecialDays::where('day_type', 'Holiday')
            ->where('special_day', '>=', $today)
            ->orderBy('special_day', 'asc')
            ->take(5)
            ->get()
            ->map(function ($h) use ($todayCarbon) {
                $dt = Carbon::parse($h->special_day);
                $daysAway = (int) $todayCarbon->diffInDays($dt, false);
                return [
                    'id' => $h->id,
                    'day_num' => $dt->format('d'),
                    'month_short' => strtoupper($dt->format('M')),
                    'weekday' => $dt->format('l'),
                    'date_formatted' => $dt->format('d M, Y'),
                    'remark' => $h->remark ?: 'Scheduled Holiday',
                    'days_away' => $daysAway,
                    'countdown' => $daysAway === 0 ? 'Today!' : ($daysAway === 1 ? 'Tomorrow' : "In {$daysAway} days"),
                ];
            })
            ->values();

        // 6. Birthdays & Work Anniversaries This Month (Today first, then upcoming, then earlier this month)
        $birthdays = $activeEmployees
            ->filter(fn($e) => !empty($e->dob) && Carbon::parse($e->dob)->month === $currentMonth)
            ->map(function ($e) use ($currentDay) {
                $dob = Carbon::parse($e->dob);
                $day = (int) $dob->day;
                return [
                    'id' => $e->id,
                    'name' => trim($e->first_name . ' ' . $e->last_name),
                    'code' => $e->employee_code,
                    'initials' => strtoupper(substr($e->first_name ?? '', 0, 1) . substr($e->last_name ?? '', 0, 1)),
                    'photo_url' => ($e->employee_photo && $e->employee_photo->media) ? asset('storage' . $e->employee_photo->media) : null,
                    'date_badge' => $dob->format('d M'),
                    'day' => $day,
                    'is_today' => $day === $currentDay,
                    'sort_order' => $day === $currentDay ? 0 : ($day > $currentDay ? $day : 100 + $day),
                ];
            })
            ->sortBy('sort_order')
            ->values();

        $anniversaries = $activeEmployees
            ->filter(function ($e) use ($currentMonth, $currentYear) {
                if (empty($e->doj)) return false;
                $doj = Carbon::parse($e->doj);
                return $doj->month === $currentMonth && $doj->year < $currentYear;
            })
            ->map(function ($e) use ($currentDay, $currentYear) {
                $doj = Carbon::parse($e->doj);
                $day = (int) $doj->day;
                $years = $currentYear - (int) $doj->year;
                return [
                    'id' => $e->id,
                    'name' => trim($e->first_name . ' ' . $e->last_name),
                    'code' => $e->employee_code,
                    'initials' => strtoupper(substr($e->first_name ?? '', 0, 1) . substr($e->last_name ?? '', 0, 1)),
                    'photo_url' => ($e->employee_photo && $e->employee_photo->media) ? asset('storage' . $e->employee_photo->media) : null,
                    'date_badge' => $doj->format('d M'),
                    'years' => $years,
                    'years_label' => $years === 1 ? '1 Yr' : "{$years} Yrs",
                    'day' => $day,
                    'is_today' => $day === $currentDay,
                    'sort_order' => $day === $currentDay ? 0 : ($day > $currentDay ? $day : 100 + $day),
                ];
            })
            ->sortBy('sort_order')
            ->values();

        $dashboardPayload = [
            'user_name' => auth()->user()->name,
            'today_formatted' => $todayCarbon->format('l, d M Y'),
            'month_name' => $todayCarbon->format('F'),
            'day_status' => $dayStatus,
            'stats' => [
                'total_employees' => $totalEmployee,
                'present' => $present,
                'late_today' => $lateToday,
                'on_leave' => $onLeaveToday,
                'on_duty' => $onDutyToday,
                'leave_or_duty' => $onLeaveToday + $onDutyToday,
                'absent' => $absent,
                'pending_count' => $pendingCount,
                'pending_breakdown' => [
                    'leave' => $leavePendingCount,
                    'time' => $timePendingCount,
                    'short' => $shortPendingCount,
                    'overtime' => $otPendingCount,
                ],
            ],
            'recent_pending' => $recentPending,
            'health' => $healthData,
            'upcoming_holidays' => $upcomingHolidays,
            'birthdays' => $birthdays,
            'anniversaries' => $anniversaries,
        ];

        return view('home', compact('dashboardPayload'));
    }
}
