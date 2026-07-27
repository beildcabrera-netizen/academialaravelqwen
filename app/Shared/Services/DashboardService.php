<?php

namespace App\Shared\Services;

use App\Shared\Models\CashSession;
use App\Shared\Models\StaffAttendance;
use App\Shared\Models\Student;
use App\Shared\Models\Person;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPayment;
use App\Academy\Models\AcademicEnrollment;
use App\Store\Models\StoreSale;
use App\Store\Models\StoreProduct;
use Carbon\Carbon;

class DashboardService
{
    /**
     * Get all dashboard statistics including academy, store, and cash data.
     *
     * @return array
     */
    public function getStats(): array
    {
        $today = Carbon::today();
        $startOfWeek = Carbon::now()->startOfWeek();
        $startOfMonth = Carbon::now()->startOfMonth();
        $yesterday = Carbon::yesterday();
        $lastWeek = Carbon::now()->subWeek();
        $lastMonth = Carbon::now()->subMonth();

        return [
            'academy' => $this->getAcademyStats($today, $startOfWeek, $startOfMonth, $yesterday, $lastWeek, $lastMonth),
            'store' => $this->getStoreStats($today, $startOfWeek, $startOfMonth, $yesterday, $lastWeek, $lastMonth),
            'cash' => $this->getCashStats($today),
            'employees_inside' => $this->getEmployeesInside(),
            'pending_discrepancies' => $this->getPendingDiscrepancies(),
            'force_closed_sessions' => $this->getForceClosedSessions(),
            'kpi_trends' => $this->getKpiTrends($today, $yesterday, $startOfWeek, $lastWeek, $startOfMonth, $lastMonth),
        ];
    }

    private function getAcademyStats(Carbon $today, Carbon $startOfWeek, Carbon $startOfMonth, Carbon $yesterday, Carbon $lastWeek, Carbon $lastMonth): array
    {
        $dayOfWeek = $today->dayOfWeek;

        $todayClasses = AcademicGroup::where('is_active', true)
            ->whereRaw("FIND_IN_SET(?, days_of_week)", [$dayOfWeek])
            ->count();

        $totalStudents = Student::where('is_active', true)->count();

        $monthlyPayments = AcademicPayment::whereDate('created_at', '>=', $startOfMonth)->sum('amount');

        $pendingEnrollments = AcademicEnrollment::where('status', 'active')
            ->where('end_date', '<=', $today->copy()->addDays(30))
            ->count();

        // New KPIs
        $newStudentsThisMonth = Student::whereDate('created_at', '>=', $startOfMonth)->count();
        $paymentsToday = AcademicPayment::whereDate('created_at', $today)->count();
        $activeGroups = AcademicGroup::where('is_active', true)->count();
        $attendanceToday = \App\Shared\Models\StudentAttendance::where('date', $today)->count();

        return [
            'today_classes' => $todayClasses,
            'total_students' => $totalStudents,
            'monthly_payments' => (float) $monthlyPayments,
            'pending_enrollments' => $pendingEnrollments,
            'new_students_this_month' => $newStudentsThisMonth,
            'payments_today' => $paymentsToday,
            'active_groups' => $activeGroups,
            'attendance_today' => $attendanceToday,
        ];
    }

    private function getStoreStats(Carbon $today, Carbon $startOfWeek, Carbon $startOfMonth, Carbon $yesterday, Carbon $lastWeek, Carbon $lastMonth): array
    {
        $dailySales = StoreSale::whereDate('created_at', $today)->sum('total');
        $dailySalesCount = StoreSale::whereDate('created_at', $today)->count();

        $weeklySales = StoreSale::whereDate('created_at', '>=', $startOfWeek)->sum('total');
        $weeklySalesCount = StoreSale::whereDate('created_at', '>=', $startOfWeek)->count();

        $monthlySales = StoreSale::whereDate('created_at', '>=', $startOfMonth)->sum('total');
        $monthlySalesCount = StoreSale::whereDate('created_at', '>=', $startOfMonth)->count();

        $lowStockProducts = StoreProduct::whereRaw('stock <= minimum_stock')
            ->where('is_active', true)
            ->count();

        // New KPIs
        $salesYesterday = StoreSale::whereDate('created_at', $yesterday)->sum('total');
        $salesLastWeek = StoreSale::whereDate('created_at', '>=', $lastWeek)->sum('total');
        $salesLastMonth = StoreSale::whereDate('created_at', '>=', $lastMonth)->sum('total');
        $totalProducts = StoreProduct::where('is_active', true)->count();
        $outOfStockProducts = StoreProduct::whereRaw('stock = 0')->where('is_active', true)->count();

        return [
            'daily_sales' => (float) $dailySales,
            'daily_sales_count' => $dailySalesCount,
            'weekly_sales' => (float) $weeklySales,
            'weekly_sales_count' => $weeklySalesCount,
            'monthly_sales' => (float) $monthlySales,
            'monthly_sales_count' => $monthlySalesCount,
            'low_stock_products' => $lowStockProducts,
            'sales_yesterday' => (float) $salesYesterday,
            'sales_last_week' => (float) $salesLastWeek,
            'sales_last_month' => (float) $salesLastMonth,
            'total_products' => $totalProducts,
            'out_of_stock_products' => $outOfStockProducts,
        ];
    }

    private function getCashStats(Carbon $today): array
    {
        $openSession = CashSession::where('status', 'open')->first();
        
        // Additional cash KPIs
        $cashToday = 0;
        $cashSessionsToday = 0;
        if ($openSession) {
            $cashToday = $openSession->movements()->sum('amount');
            $cashSessionsToday = CashSession::whereDate('created_at', $today)->count();
        } else {
            $cashToday = CashSession::whereDate('closed_at', $today)
                ->sum(fn($q) => $q->movements()->sum('amount'));
            $cashSessionsToday = CashSession::whereDate('closed_at', $today)->count();
        }

        return [
            'has_open_session' => $openSession !== null,
            'open_session' => $openSession,
            'cash_today' => (float) $cashToday,
            'cash_sessions_today' => $cashSessionsToday,
        ];
    }

    /**
     * Get KPI trends comparing current period vs previous periods.
     */
    private function getKpiTrends(Carbon $today, Carbon $yesterday, Carbon $startOfWeek, Carbon $lastWeek, Carbon $startOfMonth, Carbon $lastMonth): array
    {
        // Sales trends
        $salesToday = StoreSale::whereDate('created_at', $today)->sum('total');
        $salesYesterday = StoreSale::whereDate('created_at', $yesterday)->sum('total');
        $salesGrowthDaily = $salesYesterday > 0 ? (($salesToday - $salesYesterday) / $salesYesterday) * 100 : 0;

        $salesThisWeek = StoreSale::whereDate('created_at', '>=', $startOfWeek)->sum('total');
        $salesLastWeekPeriod = StoreSale::whereDate('created_at', '>=', $lastWeek)->whereDate('created_at', '<', $startOfWeek)->sum('total');
        $salesGrowthWeekly = $salesLastWeekPeriod > 0 ? (($salesThisWeek - $salesLastWeekPeriod) / $salesLastWeekPeriod) * 100 : 0;

        $salesThisMonth = StoreSale::whereDate('created_at', '>=', $startOfMonth)->sum('total');
        $salesLastMonthPeriod = StoreSale::whereDate('created_at', '>=', $lastMonth)->whereDate('created_at', '<', $startOfMonth)->sum('total');
        $salesGrowthMonthly = $salesLastMonthPeriod > 0 ? (($salesThisMonth - $salesLastMonthPeriod) / $salesLastMonthPeriod) * 100 : 0;

        // Payment trends
        $paymentsToday = AcademicPayment::whereDate('created_at', $today)->sum('amount');
        $paymentsYesterday = AcademicPayment::whereDate('created_at', $yesterday)->sum('amount');
        $paymentsGrowthDaily = $paymentsYesterday > 0 ? (($paymentsToday - $paymentsYesterday) / $paymentsYesterday) * 100 : 0;

        $paymentsThisMonth = AcademicPayment::whereDate('created_at', '>=', $startOfMonth)->sum('amount');
        $paymentsLastMonth = AcademicPayment::whereDate('created_at', '>=', $lastMonth)->whereDate('created_at', '<', $startOfMonth)->sum('amount');
        $paymentsGrowthMonthly = $paymentsLastMonth > 0 ? (($paymentsThisMonth - $paymentsLastMonth) / $paymentsLastMonth) * 100 : 0;

        // Student growth
        $studentsThisMonth = Student::whereDate('created_at', '>=', $startOfMonth)->count();
        $studentsLastMonth = Student::whereDate('created_at', '>=', $lastMonth)->whereDate('created_at', '<', $startOfMonth)->count();
        $studentsGrowth = $studentsLastMonth > 0 ? (($studentsThisMonth - $studentsLastMonth) / $studentsLastMonth) * 100 : 0;

        return [
            'sales_growth_daily' => round($salesGrowthDaily, 2),
            'sales_growth_weekly' => round($salesGrowthWeekly, 2),
            'sales_growth_monthly' => round($salesGrowthMonthly, 2),
            'payments_growth_daily' => round($paymentsGrowthDaily, 2),
            'payments_growth_monthly' => round($paymentsGrowthMonthly, 2),
            'students_growth_monthly' => round($studentsGrowth, 2),
        ];
    }

    /**
     * Get upcoming student birthdays within a given number of days.
     *
     * @param int $daysAhead Number of days ahead to look for birthdays
     *
     * @return \Illuminate\Support\Collection
     */
    public function getBirthdays(int $daysAhead = 7): \Illuminate\Support\Collection
    {
        $today = Carbon::today();
        $endDate = $today->copy()->addDays($daysAhead);

        return Person::where('is_active', true)
            ->whereNotNull('birth_date')
            ->where(function ($query) use ($today, $endDate) {
                $query->whereRaw("MONTH(birth_date) = ? AND DAY(birth_date) >= ?", [$today->month, $today->day])
                    ->orWhereRaw("MONTH(birth_date) = ? AND DAY(birth_date) <= ?", [$endDate->month, $endDate->day])
                    ->orWhereRaw("MONTH(birth_date) > ? AND MONTH(birth_date) < ?", [$today->month, $endDate->month]);
            })
            ->with('student')
            ->get()
            ->filter(fn(Person $person) => $person->student !== null)
            ->map(fn(Person $person) => [
                'student' => $person->student,
                'age' => $person->birth_date ? $person->birth_date->age : 0,
                'days_until' => (int) max(0, $today->diffInDays($person->birth_date->copy()->addYear(), false)),
            ])
            ->values();
    }

    /**
     * Get enrollments expiring within a given number of days.
     *
     * @param int $daysAhead Number of days ahead to look for expirations
     *
     * @return \Illuminate\Support\Collection
     */
    public function getExpirations(int $daysAhead = 30): \Illuminate\Support\Collection
    {
        $today = Carbon::today();
        $endDate = $today->copy()->addDays($daysAhead);

        return AcademicEnrollment::where('status', 'active')
            ->where('end_date', '>=', $today)
            ->where('end_date', '<=', $endDate)
            ->with(['student.person', 'group', 'plan', 'payments'])
            ->orderBy('end_date')
            ->get()
            ->map(fn(AcademicEnrollment $enrollment) => [
                'student' => $enrollment->student,
                'enrollment' => $enrollment,
                'days_remaining' => (int) max(0, $today->diffInDays($enrollment->end_date, false)),
                'has_pending_payment' => $enrollment->payments->where('status', 'pending')->count() > 0,
                'last_payment_date' => $enrollment->payments->sortByDesc('created_at')->first()?->created_at?->format('Y-m-d'),
            ]);
    }

    /**
     * Get students with pending payments (monthly fees about to expire or expired).
     *
     * @param int $daysAhead Number of days to look ahead for expiring payments
     *
     * @return \Illuminate\Support\Collection
     */
    public function getPendingPayments(int $daysAhead = 7): \Illuminate\Support\Collection
    {
        $today = Carbon::today();
        $endDate = $today->copy()->addDays($daysAhead);

        // Get active enrollments with pending payments
        return AcademicEnrollment::where('status', 'active')
            ->whereHas('payments', function ($query) {
                $query->whereIn('status', ['pending', 'partial']);
            })
            ->with(['student.person', 'group', 'plan', 'payments'])
            ->get()
            ->map(function (AcademicEnrollment $enrollment) use ($today) {
                $pendingPayments = $enrollment->payments->whereIn('status', ['pending', 'partial']);
                $totalPending = $pendingPayments->sum('amount');
                $oldestPending = $pendingPayments->sortBy('payment_date')->first();
                
                return [
                    'student' => $enrollment->student,
                    'enrollment' => $enrollment,
                    'group' => $enrollment->group,
                    'plan' => $enrollment->plan,
                    'pending_amount' => (float) $totalPending,
                    'pending_count' => $pendingPayments->count(),
                    'oldest_pending_date' => $oldestPending?->payment_date?->format('Y-m-d'),
                    'days_overdue' => $oldestPending && $oldestPending->payment_date 
                        ? (int) max(0, $today->diffInDays($oldestPending->payment_date, false))
                        : 0,
                    'whatsapp_phone' => $enrollment->student->person->whatsapp_phone ?? $enrollment->student->person->phone,
                ];
            })
            ->filter(fn($item) => $item['pending_amount'] > 0)
            ->sortBy('days_overdue')
            ->values();
    }

    /**
     * Get employees currently inside the facility.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getEmployeesInside(): \Illuminate\Support\Collection
    {
        return StaffAttendance::where('date', Carbon::today())
            ->whereIn('status', ['inside', 'paused'])
            ->with('employee.person')
            ->get();
    }

    /**
     * Get closed cash sessions with pending discrepancies.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getPendingDiscrepancies(): \Illuminate\Support\Collection
    {
        return CashSession::where('discrepancy_pending_review', true)
            ->where('status', 'closed')
            ->with('user.person')
            ->orderByDesc('closed_at')
            ->get();
    }

    /**
     * Get cash sessions that were force-closed.
     *
     * @return \Illuminate\Support\Collection
     */
    public function getForceClosedSessions(): \Illuminate\Support\Collection
    {
        return CashSession::whereNotNull('force_closed_by')
            ->with(['user.person', 'forceClosedBy.person'])
            ->orderByDesc('closed_at')
            ->get();
    }

    /**
     * Generate a WhatsApp message URL for a person.
     *
     * @param string $type The message type ('birthday', 'expiration', 'payment_reminder', 'general')
     * @param int $personId The person's ID
     * @param string|null $templateId Optional reminder message template ID
     *
     * @return string|null
     */
    public function getWhatsAppUrl(string $type, int $personId, ?string $templateId = null): ?string
    {
        $person = Person::find($personId);
        if (! $person || ! $person->whatsapp_phone) {
            return null;
        }

        $phone = preg_replace('/[^0-9]/', '', $person->whatsapp_phone);

        $templates = [
            'birthday' => "Feliz cumpleaños {$person->first_name}! 🎂",
            'expiration' => "Hola {$person->first_name}, su inscripción está por vencer.",
            'payment_reminder' => "Hola {$person->first_name}, le recordamos que tiene un pago pendiente.",
            'general' => "Hola {$person->first_name}",
        ];

        $message = $templates[$type] ?? $templates['general'];

        if ($templateId) {
            $template = \App\Shared\Models\ReminderMessage::find($templateId);
            if ($template) {
                    $message = str_replace(
                        ['{nombre}', '{apellido}', '{fecha}', '{grupo}', '{plan}'],
                        [$person->first_name, $person->last_name, now()->format('d/m/Y'), '', ''],
                        $template->message_template ?? $message
                    );
            }
        }

        return "https://wa.me/{$phone}?text=" . urlencode($message);
    }
}
