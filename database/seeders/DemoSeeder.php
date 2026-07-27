<?php

namespace Database\Seeders;

use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPayment;
use App\Academy\Models\AcademicPlan;
use App\Shared\Models\Card;
use App\Shared\Models\CashMovement;
use App\Shared\Models\CashSession;
use App\Shared\Models\Employee;
use App\Shared\Models\Person;
use App\Shared\Models\Setting;
use App\Shared\Models\StaffAttendance;
use App\Shared\Models\Student;
use App\Shared\Models\StudentAttendance;
use App\Shared\Models\User;
use App\Store\Models\StoreCategory;
use App\Store\Models\StoreInventoryMovement;
use App\Store\Models\StoreProduct;
use App\Store\Models\StorePurchaseOrder;
use App\Store\Models\StoreSupplier;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    private array $studentPeople = [];
    private array $professorPeople = [];
    private array $professors = [];
    private array $students = [];
    private array $groups = [];
    private array $suppliers = [];
    private $cashSession = null;
    private User $receptionistUser;
    private User $professorUser;

    public function run(): void
    {
        // Check if demo data already exists to prevent duplicates
        if (Person::where('ci', '18456789')->exists()) {
            $this->command->info('Demo data already exists. Skipping DemoSeeder.');
            return;
        }

        $this->seedProfessors();
        $this->seedReceptionist();
        $this->seedStudents();
        $this->seedAcademicGroups();
        $this->seedEnrollments();
        $this->seedCards();
        $this->seedStoreProducts();
        $this->seedSuppliers();
        $this->seedPurchaseOrders();
        $this->seedCashSession();
        $this->seedStaffAttendance();
        $this->seedStudentAttendance();
        $this->seedAcademicPayments();
        $this->seedSettings();
    }

    private function seedProfessors(): void
    {
        $professorData = [
            ['first_name' => 'Carlos', 'last_name' => 'Mendoza', 'ci' => '18456789', 'phone' => '+584121234567', 'gender' => 'M', 'hourly_rate' => 12.00],
            ['first_name' => 'Laura', 'last_name' => 'Gutierrez', 'ci' => '20123456', 'phone' => '+584127654321', 'gender' => 'F', 'hourly_rate' => 14.00],
            ['first_name' => 'Miguel', 'last_name' => 'Torres', 'ci' => '22987654', 'phone' => '+584129876543', 'gender' => 'M', 'hourly_rate' => 11.00],
        ];

        foreach ($professorData as $i => $data) {
            $person = Person::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'ci' => $data['ci'],
                'phone' => $data['phone'],
                'birth_date' => Carbon::now()->subYears(rand(28, 45))->toDateString(),
                'gender' => $data['gender'],
                'is_active' => true,
            ]);

            $this->professorPeople[] = $person;

            $hasAccess = $i === 0;
            $user = null;
            if ($hasAccess) {
                $user = User::create([
                    'person_id' => $person->id,
                    'email' => strtolower($data['first_name']) . '@academia.local',
                    'password' => Hash::make('password'),
                    'role' => 'professor_with_access',
                    'is_active' => true,
                    'can_login' => true,
                    'can_force_close_cash' => false,
                    'can_approve_discounts' => false,
                ]);
                $this->professorUser = $user;
            }

            $employee = Employee::create([
                'person_id' => $person->id,
                'user_id' => $user?->id,
                'attendance_required' => true,
                'salary_type' => 'hourly',
                'payment_basis' => 'per_hour',
                'hourly_rate' => $data['hourly_rate'],
                'fixed_salary' => null,
                'attendance_policy' => 'hourly_professor',
                'hire_date' => Carbon::now()->subMonths(rand(6, 24))->toDateString(),
                'is_active' => true,
            ]);

            $this->professors[] = $employee;
        }
    }

    private function seedReceptionist(): void
    {
        $person = Person::create([
            'first_name' => 'Ana',
            'last_name' => 'Rodriguez',
            'ci' => '24567890',
            'phone' => '+584123456789',
            'birth_date' => '1995-03-15',
            'gender' => 'F',
            'is_active' => true,
        ]);

        $this->receptionistUser = User::create([
            'person_id' => $person->id,
            'email' => 'receptionist@academia.local',
            'password' => Hash::make('password'),
            'role' => 'receptionist',
            'is_active' => true,
            'can_login' => true,
            'can_force_close_cash' => true,
            'can_approve_discounts' => true,
        ]);

        Employee::create([
            'person_id' => $person->id,
            'user_id' => $this->receptionistUser->id,
            'attendance_required' => true,
            'salary_type' => 'monthly',
            'payment_basis' => 'fixed',
            'hourly_rate' => null,
            'fixed_salary' => 600.00,
            'attendance_policy' => 'fixed_staff',
            'hire_date' => Carbon::now()->subMonths(12)->toDateString(),
            'is_active' => true,
        ]);
    }

    private function seedStudents(): void
    {
        $studentData = [
            ['first_name' => 'Pedro', 'last_name' => 'Lopez', 'ci' => '26111111', 'gender' => 'M'],
            ['first_name' => 'Maria', 'last_name' => 'Fernandez', 'ci' => '26222222', 'gender' => 'F'],
            ['first_name' => 'Juan', 'last_name' => 'Perez', 'ci' => '26333333', 'gender' => 'M'],
            ['first_name' => 'Sofia', 'last_name' => 'Ramirez', 'ci' => '26444444', 'gender' => 'F'],
            ['first_name' => 'Diego', 'last_name' => 'Morales', 'ci' => '26555555', 'gender' => 'M'],
            ['first_name' => 'Valentina', 'last_name' => 'Castillo', 'ci' => '26666666', 'gender' => 'F'],
            ['first_name' => 'Andres', 'last_name' => 'Vargas', 'ci' => '26777777', 'gender' => 'M'],
            ['first_name' => 'Camila', 'last_name' => 'Herrera', 'ci' => '26888888', 'gender' => 'F'],
            ['first_name' => 'Sebastian', 'last_name' => 'Ruiz', 'ci' => '26999999', 'gender' => 'M'],
            ['first_name' => 'Isabella', 'last_name' => 'Torres', 'ci' => '26000000', 'gender' => 'F'],
        ];

        foreach ($studentData as $i => $data) {
            $person = Person::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'ci' => $data['ci'],
                'phone' => '+58412' . str_pad($i + 10, 7, '0', STR_PAD_LEFT),
                'birth_date' => Carbon::now()->subYears(rand(8, 35))->toDateString(),
                'gender' => $data['gender'],
                'is_active' => true,
            ]);

            $this->studentPeople[] = $person;

            $student = Student::create([
                'person_id' => $person->id,
                'tutor_person_id' => null,
                'tutor_name' => $data['gender'] === 'M' ? 'Padre de ' . $data['first_name'] : null,
                'tutor_phone' => $data['gender'] === 'M' ? '+58412999' . str_pad($i, 3, '0', STR_PAD_LEFT) : null,
                'enrollment_date' => Carbon::now()->subMonths(rand(1, 10))->toDateString(),
                'is_active' => true,
            ]);

            $this->students[] = $student;
        }
    }

    private function seedAcademicGroups(): void
    {
        $groups = [
            ['name' => 'Natacion Kids', 'professor_idx' => 0, 'capacity' => 12, 'start_time' => '08:00', 'end_time' => '09:00', 'days' => '1,3,5'],
            ['name' => 'Natacion Adultos', 'professor_idx' => 1, 'capacity' => 15, 'start_time' => '10:00', 'end_time' => '11:30', 'days' => '2,4,6'],
            ['name' => 'Natacion Competencia', 'professor_idx' => 2, 'capacity' => 8, 'start_time' => '17:00', 'end_time' => '19:00', 'days' => '1,2,3,4,5'],
        ];

        $this->groups = [];
        foreach ($groups as $g) {
            $this->groups[] = AcademicGroup::create([
                'name' => $g['name'],
                'professor_id' => $this->professors[$g['professor_idx']]->id,
                'capacity' => $g['capacity'],
                'enrolled_count' => 0,
                'start_time' => $g['start_time'],
                'end_time' => $g['end_time'],
                'days_of_week' => $g['days'],
                'tolerance_minutes' => 15,
                'is_active' => true,
            ]);
        }
    }

    private function seedEnrollments(): void
    {
        $plan = AcademicPlan::where('type', 'monthly')->first();

        $assignments = [
            0 => [0, 1, 2, 3],
            1 => [4, 5, 6, 7],
            2 => [8, 9],
        ];

        foreach ($assignments as $groupIdx => $studentIndices) {
            foreach ($studentIndices as $si) {
                AcademicEnrollment::create([
                    'student_id' => $this->students[$si]->id,
                    'group_id' => $this->groups[$groupIdx]->id,
                    'plan_id' => $plan->id,
                    'start_date' => Carbon::now()->subDays(rand(5, 60))->toDateString(),
                    'end_date' => Carbon::now()->addDays(rand(10, 25))->toDateString(),
                    'price_paid' => $plan->price,
                    'status' => 'active',
                ]);

                $this->groups[$groupIdx]->increment('enrolled_count');
            }
        }
    }

    private function seedCards(): void
    {
        $counter = 1;
        foreach ($this->studentPeople as $person) {
            Card::create([
                'person_id' => $person->id,
                'barcode' => str_pad($counter, 8, '0', STR_PAD_LEFT),
                'barcode_type' => 'generated',
                'is_active' => true,
                'issued_at' => Carbon::now()->subMonths(rand(1, 6)),
            ]);
            $counter++;
        }
    }

    private function seedStoreProducts(): void
    {
        $categories = StoreCategory::pluck('id');

        $products = [
            ['code' => 'ACC001', 'name' => 'Gafas de Natacion', 'category_idx' => 0, 'sale' => 15.00, 'cost' => 8.00, 'stock' => 45, 'min' => 10],
            ['code' => 'ACC002', 'name' => 'Gorro de Silicona', 'category_idx' => 0, 'sale' => 8.00, 'cost' => 3.50, 'stock' => 60, 'min' => 15],
            ['code' => 'NUT001', 'name' => 'Proteina Whey 1kg', 'category_idx' => 1, 'sale' => 35.00, 'cost' => 22.00, 'stock' => 20, 'min' => 5],
            ['code' => 'EQU001', 'name' => 'Tabla de Natacion', 'category_idx' => 2, 'sale' => 22.00, 'cost' => 12.00, 'stock' => 15, 'min' => 5],
            ['code' => 'NUT002', 'name' => 'Electrolitos x12', 'category_idx' => 1, 'sale' => 18.00, 'cost' => 10.00, 'stock' => 30, 'min' => 8],
        ];

        foreach ($products as $p) {
            StoreProduct::create([
                'code' => $p['code'],
                'name' => $p['name'],
                'category_id' => $categories[$p['category_idx']],
                'description' => $p['name'] . ' de alta calidad',
                'sale_price' => $p['sale'],
                'cost_price' => $p['cost'],
                'stock' => $p['stock'],
                'minimum_stock' => $p['min'],
                'has_variants' => false,
                'is_active' => true,
            ]);
        }
    }

    private function seedSuppliers(): void
    {
        $suppliers = [
            ['name' => 'Deportes Total C.A.', 'contact' => 'Roberto Diaz', 'phone' => '+582125551234', 'email' => 'ventas@deportestotal.com'],
            ['name' => 'NutriSport Distribuidora', 'contact' => 'Elena Campos', 'phone' => '+582414445678', 'email' => 'pedidos@nutrisport.com.ve'],
        ];

        $this->suppliers = [];
        foreach ($suppliers as $s) {
            $this->suppliers[] = StoreSupplier::create([
                'name' => $s['name'],
                'contact_person' => $s['contact'],
                'phone' => $s['phone'],
                'email' => $s['email'],
                'is_active' => true,
            ]);
        }
    }

    private function seedPurchaseOrders(): void
    {
        $products = StoreProduct::all();
        $admin = User::where('role', 'admin')->first();

        $po = StorePurchaseOrder::create([
            'supplier_id' => $this->suppliers[0]->id,
            'order_number' => 'PO-000001',
            'status' => 'received',
            'total_amount' => 320.00,
            'expected_date' => Carbon::now()->subDays(5)->toDateString(),
            'received_at' => Carbon::now()->subDays(3),
            'notes' => 'Pedido de reposicion de accesorios',
            'registered_by' => $admin->id,
        ]);

        foreach ($products->take(3) as $product) {
            $qty = 20;
            $previousStock = $product->stock - $qty;
            StoreInventoryMovement::create([
                'product_id' => $product->id,
                'variant_id' => null,
                'type' => 'purchase',
                'quantity' => $qty,
                'previous_stock' => $previousStock,
                'new_stock' => $product->stock,
                'reason' => 'Compra PO-000001',
                'reference_type' => StorePurchaseOrder::class,
                'reference_id' => $po->id,
                'registered_by' => $admin->id,
            ]);
        }
    }

    private function seedCashSession(): void
    {
        $admin = User::where('role', 'admin')->first();
        $session = CashSession::create([
            'user_id' => $this->receptionistUser->id,
            'shift' => 'morning',
            'opening_amount' => 50.00,
            'closing_amount' => null,
            'status' => 'open',
            'opened_at' => Carbon::now()->startOfDay()->addHours(8),
            'closed_at' => null,
        ]);

        CashMovement::create([
            'cash_session_id' => $session->id,
            'type' => 'withdrawal',
            'module' => 'general',
            'amount' => 15.00,
            'description' => 'Retiro para compra de materiales de oficina',
            'reference_type' => null,
            'reference_id' => null,
            'registered_by' => $admin->id,
        ]);

        CashMovement::create([
            'cash_session_id' => $session->id,
            'type' => 'expense',
            'module' => 'store',
            'amount' => 25.00,
            'description' => 'Reposicion de gafas de natacion',
            'reference_type' => null,
            'reference_id' => null,
            'registered_by' => $this->receptionistUser->id,
        ]);

        CashMovement::create([
            'cash_session_id' => $session->id,
            'type' => 'adjustment',
            'module' => 'academy',
            'amount' => 5.00,
            'description' => 'Ajuste por cambio incorrecto en caja',
            'reference_type' => null,
            'reference_id' => null,
            'registered_by' => $this->receptionistUser->id,
        ]);

        $this->cashSession = $session;
    }

    private function seedStaffAttendance(): void
    {
        $receptionistEmployee = Employee::where('user_id', $this->receptionistUser->id)->first();

        for ($day = 6; $day >= 0; $day--) {
            $date = Carbon::now()->subDays($day);
            if ($date->isWeekend()) {
                continue;
            }

            foreach ($this->professors as $prof) {
                $entry = $date->copy()->setTime(8, 0);
                $exit = $date->copy()->setTime(rand(14, 17), rand(0, 59));
                $raw = $entry->diffInMinutes($exit) / 60;

                StaffAttendance::create([
                    'employee_id' => $prof->id,
                    'date' => $date->toDateString(),
                    'entry_time' => $entry,
                    'exit_time' => $exit,
                    'status' => 'completed',
                    'pause_started_at' => null,
                    'pause_minutes' => 0,
                    'raw_hours' => round($raw, 2),
                    'payable_hours' => round($raw, 2),
                    'late_minutes' => rand(0, 5),
                    'policy_applied' => 'hourly_professor',
                    'method' => rand(0, 2) === 0 ? 'barcode' : 'manual',
                    'registered_by' => $this->receptionistUser->id,
                ]);
            }

            $entry = $date->copy()->setTime(7, 55);
            $exit = $date->copy()->setTime(16, 5);
            $raw = $entry->diffInMinutes($exit) / 60;

            StaffAttendance::create([
                'employee_id' => $receptionistEmployee->id,
                'date' => $date->toDateString(),
                'entry_time' => $entry,
                'exit_time' => $exit,
                'status' => 'completed',
                'pause_started_at' => null,
                'pause_minutes' => 60,
                'raw_hours' => round($raw, 2),
                'payable_hours' => round($raw - 1, 2),
                'late_minutes' => 0,
                'policy_applied' => 'fixed_staff',
                'method' => 'barcode',
                'registered_by' => $this->receptionistUser->id,
            ]);
        }
    }

    private function seedStudentAttendance(): void
    {
        $windowStart = '08:00:00';
        $windowEnd = '09:00:00';

        for ($day = 6; $day >= 0; $day--) {
            $date = Carbon::now()->subDays($day);
            if ($date->isWeekend()) {
                continue;
            }

            $attendees = collect($this->students)->slice(0, rand(4, 7));
            foreach ($attendees as $student) {
                $minutesLate = rand(0, 10);
                $entryTime = Carbon::parse($date->toDateString() . ' ' . $windowStart)->addMinutes($minutesLate);

                StudentAttendance::create([
                    'student_id' => $student->id,
                    'date' => $date->toDateString(),
                    'entry_time' => $entryTime,
                    'schedule_window_start' => $windowStart,
                    'schedule_window_end' => $windowEnd,
                    'minutes_late' => $minutesLate,
                    'is_within_window' => $minutesLate <= 15,
                    'method' => rand(0, 2) === 0 ? 'barcode' : 'manual',
                    'registered_by' => $this->receptionistUser->id,
                ]);
            }
        }
    }

    private function seedAcademicPayments(): void
    {
        $plan = AcademicPlan::where('type', 'monthly')->first();
        $admin = User::where('role', 'admin')->first();
        $receipt = 1000;

        foreach ($this->students as $i => $student) {
            if ($i >= 6) {
                break;
            }

            $enrollment = AcademicEnrollment::where('student_id', $student->id)->first();
            $amount = $plan->price;
            $discount = $i % 3 === 0 ? 5.00 : 0;

            AcademicPayment::create([
                'student_id' => $student->id,
                'enrollment_id' => $enrollment?->id,
                'cash_session_id' => $this->cashSession->id,
                'amount' => $amount - $discount,
                'original_amount' => $amount,
                'discount_amount' => $discount,
                'payment_method' => 'cash',
                'promotion_id' => null,
                'receipt_number' => 'REC-' . str_pad($receipt++, 6, '0', STR_PAD_LEFT),
                'notes' => null,
                'registered_by' => $this->receptionistUser->id,
            ]);
        }
    }

    private function seedSettings(): void
    {
        $settings = [
            ['key' => 'global_discount_threshold', 'value' => '20', 'group' => 'academy', 'description' => 'Porcentaje maximo de descuento global permitido'],
            ['key' => 'attendance_tolerance_minutes', 'value' => '15', 'group' => 'academy', 'description' => 'Minutos de tolerancia para llegada tarde'],
            ['key' => 'cash_opening_default', 'value' => '50', 'group' => 'cash', 'description' => 'Monto de apertura de caja predeterminado'],
            ['key' => 'store_low_stock_alert', 'value' => '5', 'group' => 'store', 'description' => 'Umbral minimo de stock para alertas'],
            ['key' => 'receipt_prefix', 'value' => 'REC', 'group' => 'general', 'description' => 'Prefijo para numeros de recibo'],
            ['key' => 'force_close_requires_approval', 'value' => '1', 'group' => 'cash', 'description' => 'Requiere aprobacion de admin para cierre forzado'],
        ];

        foreach ($settings as $s) {
            Setting::create($s);
        }
    }
}
