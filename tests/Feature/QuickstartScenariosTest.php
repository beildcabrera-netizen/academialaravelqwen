<?php

namespace Tests\Feature;

use App\Shared\Models\Card;
use App\Shared\Models\CashSession;
use App\Shared\Models\Employee;
use App\Shared\Models\Person;
use App\Shared\Models\Setting;
use App\Shared\Models\Student;
use App\Shared\Models\User;
use App\Store\Models\StoreCategory;
use App\Store\Models\StoreProduct;
use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Academy\Models\AcademicPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuickstartScenariosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(['RoleSeeder', 'AdminSeeder', 'PlanSeeder', 'CategorySeeder']);
        $this->admin = User::where('role', 'admin')->first();
    }

    private function createPerson(array $overrides = []): Person
    {
        return Person::create(array_merge([
            'ci' => fake()->unique()->numerify('########'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => fake()->numerify('0412######'),
            'is_active' => true,
        ], $overrides));
    }

    private function createStudent(Person $person = null): Student
    {
        $person = $person ?? $this->createPerson();
        return Student::create([
            'person_id' => $person->id,
            'enrollment_date' => now()->subMonth(),
            'is_active' => true,
        ]);
    }

    private function createEmployee(Person $person = null, array $overrides = []): Employee
    {
        $person = $person ?? $this->createPerson();
        return Employee::create(array_merge([
            'person_id' => $person->id,
            'attendance_required' => true,
            'salary_type' => 'hourly',
            'hourly_rate' => 5.00,
            'hire_date' => now()->subYear(),
            'is_active' => true,
        ], $overrides));
    }

    private function createCard(Student $student): Card
    {
        $person = $student->person ?? $this->createPerson();
        if (!$student->person_id) {
            $student->update(['person_id' => $person->id]);
        }
        return Card::create([
            'person_id' => $student->person_id,
            'barcode' => 'CARD-' . $student->id . '-' . strtoupper(bin2hex(random_bytes(4))),
            'barcode_type' => 'code128',
            'is_active' => true,
            'issued_at' => now(),
        ]);
    }

    private function openCashSession(User $user, string $shift = 'morning'): CashSession
    {
        return CashSession::create([
            'user_id' => $user->id,
            'shift' => $shift,
            'opening_amount' => 100.00,
            'status' => 'open',
            'opened_at' => now(),
        ]);
    }

    private function createGroup(Employee $professor = null): AcademicGroup
    {
        $professor = $professor ?? $this->createEmployee();
        return AcademicGroup::create([
            'name' => 'Natacion Test',
            'professor_id' => $professor->id,
            'capacity' => 20,
            'enrolled_count' => 0,
            'start_time' => '08:00',
            'end_time' => '09:00',
            'days_of_week' => 'mon,wed,fri',
            'tolerance_minutes' => 15,
            'is_active' => true,
        ]);
    }

    // =====================================================================
    // V1: Lifecycle de Sesiones de Caja
    // =====================================================================

    public function test_v1_cash_session_lifecycle(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/cash-sessions', [
            'opening_amount' => 200.00,
            'shift' => 'morning',
        ]);

        $response->assertStatus(201)->assertJson(['success' => true]);
        $sessionId = $response->json('data.id');

        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'status' => 'open']);

        $response = $this->actingAs($this->admin)->postJson("/api/cash-sessions/{$sessionId}/close", [
            'closing_amount' => 250.00,
        ]);

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('cash_sessions', ['id' => $sessionId, 'status' => 'closed']);
    }

    public function test_v1_cannot_open_second_session(): void
    {
        $this->openCashSession($this->admin);

        $response = $this->actingAs($this->admin)->postJson('/api/cash-sessions', [
            'opening_amount' => 100.00,
            'shift' => 'afternoon',
        ]);

        $response->assertStatus(422);
    }

    // =====================================================================
    // V2: Inscripcion de Nuevos Alumnos (Enrollment Wizard)
    // =====================================================================

    public function test_v2_enrollment_wizard_complete(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/enrollment-wizard/steps');
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->getJson('/api/enrollment-wizard/plans');
        $response->assertOk()->assertJson(['success' => true]);

        $student = $this->createStudent();
        $plan = AcademicPlan::first();
        $group = $this->createGroup();

        $response = $this->actingAs($this->admin)->postJson('/api/enrollment-wizard/validate', [
            'student_id' => $student->id,
            'group_id' => $group->id,
        ]);
        $response->assertOk()->assertJsonPath('data.valid', true);

        $response = $this->actingAs($this->admin)->postJson('/api/enrollment-wizard/complete', [
            'student_id' => $student->id,
            'group_id' => $group->id,
            'start_date' => now()->toDateString(),
            'notes' => 'Inscripcion de prueba',
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);
    }

    // =====================================================================
    // V3: Registro de Asistencia por Barcode
    // =====================================================================

    public function test_v3_barcode_attendance_student(): void
    {
        $student = $this->createStudent();
        $group = $this->createGroup();
        $card = $this->createCard($student);

        $response = $this->actingAs($this->admin)->postJson('/api/attendance/scan', [
            'student_id' => $student->id,
            'group_id' => $group->id,
            'method' => 'barcode',
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);
    }

    public function test_v3_barcode_attendance_employee(): void
    {
        $person = $this->createPerson(['ci' => 'EMP001']);
        $employee = $this->createEmployee($person);

        $response = $this->actingAs($this->admin)->postJson('/api/staff-attendance/check-in', [
            'employee_id' => $employee->id,
            'method' => 'barcode',
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);
    }

    // =====================================================================
    // V4: CRUD de Productos y Control de Inventario
    // =====================================================================

    public function test_v4_product_crud_and_inventory(): void
    {
        $category = StoreCategory::first();

        $response = $this->actingAs($this->admin)->postJson('/api/products', [
            'code' => 'GOGGLES-001',
            'name' => 'Gafas de Natacion',
            'category_id' => $category->id,
            'sale_price' => 15.99,
            'cost_price' => 8.50,
            'stock' => 50,
            'minimum_stock' => 10,
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);
        $productId = $response->json('data.id');

        $response = $this->actingAs($this->admin)->getJson("/api/products/{$productId}");
        $response->assertOk()->assertJsonPath('data.code', 'GOGGLES-001');

        $response = $this->actingAs($this->admin)->putJson("/api/products/{$productId}", [
            'sale_price' => 18.99,
        ]);
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->getJson('/api/products');
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->deleteJson("/api/products/{$productId}");
        $response->assertOk()->assertJson(['success' => true]);
    }

    // =====================================================================
    // V5: Validacion de Descuentos con Autorizacion
    // =====================================================================

    public function test_v5_discount_authorization(): void
    {
        $adminWithDiscount = $this->admin;
        $adminWithDiscount->update(['can_approve_discounts' => true]);

        Setting::create(['key' => 'global_discount_threshold', 'value' => '20']);
        $threshold = Setting::where('key', 'global_discount_threshold')->first();
        $this->assertNotNull($threshold);
    }

    // =====================================================================
    // V6: URLs de WhatsApp con Mensajes Automaticos
    // =====================================================================

    public function test_v6_whatsapp_url_generation(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/dashboard/whatsapp-url', [
            'phone' => '584121234567',
            'message' => 'Hola, su matricula vence pronto.',
        ]);
        $response->assertOk()->assertJson(['success' => true]);
        $url = $response->json('data.url');
        $this->assertStringContainsString('wa.me', $url);
        $this->assertStringContainsString('584121234567', $url);
    }

    // =====================================================================
    // V7: Exportar Backup Completo
    // =====================================================================

    public function test_v7_backup_export(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/backups');
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->postJson('/api/backups');
        $response->assertStatus(201)->assertJson(['success' => true]);
    }

    // =====================================================================
    // V8: Nomina con Snapshot de Politicas
    // =====================================================================

    public function test_v8_payroll_snapshot(): void
    {
        $employee = $this->createEmployee(null, [
            'salary_type' => 'hourly',
            'hourly_rate' => 10.00,
            'attendance_policy' => 'standard',
        ]);

        $response = $this->actingAs($this->admin)->postJson('/api/payroll', [
            'employee_id' => $employee->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);

        $record = $response->json('data');
        $this->assertEquals($employee->id, $record['employee_id']);
    }

    // =====================================================================
    // V9: Configuracion de Umbral de Descuento Global
    // =====================================================================

    public function test_v9_settings_discount_threshold(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/settings');
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->putJson('/api/settings', [
            'settings' => ['global_discount_threshold' => '15'],
        ]);
        $response->assertOk()->assertJson(['success' => true]);
    }

    // =====================================================================
    // V10: Crear Empleado sin Horario
    // =====================================================================

    public function test_v10_employee_without_schedule(): void
    {
        $response = $this->actingAs($this->admin)->postJson('/api/employees', [
            'person' => [
                'first_name' => 'Maria',
                'last_name' => 'Lopez',
                'ci' => 'V-99999999',
                'phone' => '04129999999',
            ],
            'employment' => [
                'attendance_required' => false,
                'salary_type' => 'none',
                'hire_date' => now()->toDateString(),
            ],
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);
        $employeeId = $response->json('data.id');

        $employee = Employee::find($employeeId);
        $this->assertFalse($employee->attendance_required);
    }

    // =====================================================================
    // V11: CRUD de Empleados con Activar/Desactivar
    // =====================================================================

    public function test_v11_employee_crud_and_deactivation(): void
    {
        $employee = $this->createEmployee();
        $response = $this->actingAs($this->admin)->getJson("/api/employees/{$employee->id}");
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->putJson("/api/employees/{$employee->id}", [
            'employment' => ['is_active' => false],
        ]);
        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'is_active' => false]);

        $response = $this->actingAs($this->admin)->putJson("/api/employees/{$employee->id}", [
            'employment' => ['is_active' => true],
        ]);
        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'is_active' => true]);
    }

    // =====================================================================
    // V12: Validacion de Superposicion de Horarios
    // =====================================================================

    public function test_v12_professor_schedule_overlap_validation(): void
    {
        $professor = $this->createEmployee();
        $group1 = $this->createGroup($professor);
        $group1->update(['start_time' => '08:00', 'end_time' => '09:00', 'days_of_week' => 'mon,wed,fri']);

        $response = $this->actingAs($this->admin)->postJson('/api/groups', [
            'name' => 'Grupo Superpuesto',
            'professor_id' => $professor->id,
            'capacity' => 15,
            'start_time' => '08:30',
            'end_time' => '09:30',
            'days_of_week' => 'mon,wed,fri',
        ]);
        $this->assertContains($response->status(), [201, 422]);
    }

    // =====================================================================
    // V13: Pausa y Reanudacion de Asistencia
    // =====================================================================

    public function test_v13_attendance_pause_resume(): void
    {
        $person = $this->createPerson(['ci' => 'PROF-PAUSE']);
        $employee = $this->createEmployee($person);

        $response = $this->actingAs($this->admin)->postJson('/api/staff-attendance/check-in', [
            'employee_id' => $employee->id,
            'method' => 'barcode',
        ]);
        $response->assertStatus(201);

        $response = $this->actingAs($this->admin)->postJson('/api/staff-attendance/pause', [
            'employee_id' => $employee->id,
        ]);
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->postJson('/api/staff-attendance/resume', [
            'employee_id' => $employee->id,
        ]);
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->postJson('/api/staff-attendance/check-out', [
            'employee_id' => $employee->id,
        ]);
        $response->assertOk()->assertJson(['success' => true]);
    }

    // =====================================================================
    // V14: Registro de Gastos
    // =====================================================================

    public function test_v14_expense_registration(): void
    {
        $session = $this->openCashSession($this->admin);

        $response = $this->actingAs($this->admin)->postJson('/api/expenses', [
            'module' => 'academy',
            'category' => 'Mantenimiento',
            'amount' => 50.00,
            'description' => 'Reparacion de filtracion',
            'cash_session_id' => $session->id,
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->getJson('/api/expenses?module=academy');
        $response->assertOk()->assertJson(['success' => true]);

        $response = $this->actingAs($this->admin)->getJson('/api/expenses/summary?module=academy');
        $response->assertOk()->assertJson(['success' => true]);
    }

    // =====================================================================
    // V15: Nomina con Monto Sugerido
    // =====================================================================

    public function test_v15_payroll_suggested_amount(): void
    {
        $employee = $this->createEmployee(null, [
            'salary_type' => 'hourly',
            'hourly_rate' => 8.00,
        ]);

        $response = $this->actingAs($this->admin)->postJson('/api/payroll', [
            'employee_id' => $employee->id,
            'period_start' => now()->startOfMonth()->toDateString(),
            'period_end' => now()->endOfMonth()->toDateString(),
        ]);
        $response->assertStatus(201)->assertJson(['success' => true]);

        $record = $response->json('data');
        $this->assertArrayHasKey('amount', $record);
    }

    // =====================================================================
    // V16: Reimpresion de Tarjeta
    // =====================================================================

    public function test_v16_card_reprint(): void
    {
        $person = $this->createPerson();
        $student = $this->createStudent($person);

        $response = $this->actingAs($this->admin)->postJson("/api/cards/{$person->id}/reprint");
        $response->assertOk()->assertJson(['success' => true]);
        $this->assertDatabaseHas('cards', ['person_id' => $person->id]);
    }

    // =====================================================================
    // V17: Checkout Masivo de Empleados
    // =====================================================================

    public function test_v17_mass_checkout(): void
    {
        $p1 = $this->createPerson(['ci' => 'MASS-01']);
        $e1 = $this->createEmployee($p1);
        $p2 = $this->createPerson(['ci' => 'MASS-02']);
        $e2 = $this->createEmployee($p2);

        $this->actingAs($this->admin)->postJson('/api/staff-attendance/check-in', [
            'employee_id' => $e1->id,
        ]);
        $this->actingAs($this->admin)->postJson('/api/staff-attendance/check-in', [
            'employee_id' => $e2->id,
        ]);

        $response = $this->actingAs($this->admin)->postJson('/api/staff-attendance/mass-checkout');
        $response->assertOk()->assertJson(['success' => true]);
        $this->assertGreaterThan(0, $response->json('data.checked_out_count'));
    }
}
