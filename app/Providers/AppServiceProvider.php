<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Store\Policies\ProductPolicy;
use App\Store\Policies\SalePolicy;
use App\Academy\Policies\EnrollmentPolicy;
use App\Academy\Policies\AttendancePolicy;
use App\Academy\Policies\PaymentPolicy;
use App\Shared\Policies\EmployeePolicy;
use App\Shared\Policies\CashPolicy;
use App\Store\Models\StoreProduct;
use App\Store\Models\StoreSale;
use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\StudentAttendance;
use App\Academy\Models\AcademicPayment;
use App\Shared\Models\Employee;
use App\Shared\Models\CashSession;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPolicies();
    }

    /**
     * Register application policies for authorization.
     */
    private function registerPolicies(): void
    {
        Gate::policy(StoreProduct::class, ProductPolicy::class);
        Gate::policy(StoreSale::class, SalePolicy::class);
        Gate::policy(AcademicEnrollment::class, EnrollmentPolicy::class);
        Gate::policy(StudentAttendance::class, AttendancePolicy::class);
        Gate::policy(AcademicPayment::class, PaymentPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(CashSession::class, CashPolicy::class);
    }
}
