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

        return [
            'academy' => $this->getAcademyStats($today, $startOfWeek, $startOfMonth),
            'store' => $this->getStoreStats($today, $startOfWeek, $startOfMonth),
            'cash' => $this->getCashStats(),
            'employees_inside' => $this->getEmployeesInside(),
            'pending_discrepancies' => $this->getPendingDiscrepancies(),
            'force_closed_sessions' => $this->getForceClosedSessions(),
        ];
    }

    private function getAcademyStats(Carbon $today, Carbon $startOfWeek, Carbon $startOfMonth): array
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

        return [
            'today_classes' => $todayClasses,
            'total_students' => $totalStudents,
            'monthly_payments' => (float) $monthlyPayments,
            'pending_enrollments' => $pendingEnrollments,
        ];
    }

    private function getStoreStats(Carbon $today, Carbon $startOfWeek, Carbon $startOfMonth): array
    {
        $dailySales = StoreSale::whereDate('created_at', $today)->sum('total');

        $weeklySales = StoreSale::whereDate('created_at', '>=', $startOfWeek)->sum('total');

        $monthlySales = StoreSale::whereDate('created_at', '>=', $startOfMonth)->sum('total');

        $lowStockProducts = StoreProduct::whereRaw('stock <= minimum_stock')
            ->where('is_active', true)
            ->count();

        return [
            'daily_sales' => (float) $dailySales,
            'weekly_sales' => (float) $weeklySales,
            'monthly_sales' => (float) $monthlySales,
            'low_stock_products' => $lowStockProducts,
        ];
    }

    private function getCashStats(): array
    {
        $openSession = CashSession::where('status', 'open')->first();

        return [
            'has_open_session' => $openSession !== null,
            'open_session' => $openSession,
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
            ->with(['student.person', 'group', 'plan'])
            ->orderBy('end_date')
            ->get()
            ->map(fn(AcademicEnrollment $enrollment) => [
                'student' => $enrollment->student,
                'enrollment' => $enrollment,
                'days_remaining' => (int) max(0, $today->diffInDays($enrollment->end_date, false)),
            ]);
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
