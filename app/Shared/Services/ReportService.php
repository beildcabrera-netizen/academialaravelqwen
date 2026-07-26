<?php

namespace App\Shared\Services;

use App\Academy\Models\AcademicPayment;
use App\Academy\Models\AcademicEnrollment;
use App\Academy\Models\AcademicGroup;
use App\Shared\Models\StaffAttendance;
use App\Shared\Models\PayrollRecord;
use App\Store\Models\StoreSale;
use App\Store\Models\StoreSaleItem;
use App\Store\Models\StoreProduct;
use App\Store\Models\StoreInventoryMovement;
use Carbon\Carbon;

class ReportService
{
    /**
     * Generate a staff attendance report with optional filters.
     *
     * @param array $filters Filters including 'employee_id', 'date_from', 'date_to', 'status'
     *
     * @return array
     */
    public function attendance(array $filters): array
    {
        $query = StaffAttendance::with(['employee.person']);

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $records = $query->orderByDesc('date')->orderBy('entry_time')->get();

        return [
            'title' => 'Reporte de Asistencia del Personal',
            'filters' => $filters,
            'data' => $records->map(function ($record) {
                return [
                    'employee' => $record->employee->person->full_name ?? 'N/A',
                    'date' => $record->date->format('d/m/Y'),
                    'entry_time' => $record->entry_time?->format('H:i'),
                    'exit_time' => $record->exit_time?->format('H:i'),
                    'raw_hours' => $record->raw_hours,
                    'payable_hours' => $record->payable_hours,
                    'late_minutes' => $record->late_minutes,
                    'pause_minutes' => $record->pause_minutes,
                    'status' => $record->status,
                ];
            }),
            'summary' => [
                'total_records' => $records->count(),
                'total_raw_hours' => round($records->sum('raw_hours'), 2),
                'total_payable_hours' => round($records->sum('payable_hours'), 2),
            ],
        ];
    }

    /**
     * Generate a sales report with optional filters and top products.
     *
     * @param array $filters Filters including 'date_from', 'date_to', 'payment_method'
     *
     * @return array
     */
    public function sales(array $filters): array
    {
        $query = StoreSale::with(['items.product', 'registeredBy.person']);

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        if (! empty($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        $sales = $query->orderByDesc('created_at')->get();

        $items = StoreSaleItem::with('product')
            ->whereHas('sale', function ($q) use ($filters) {
                if (! empty($filters['date_from'])) {
                    $q->whereDate('created_at', '>=', $filters['date_from']);
                }
                if (! empty($filters['date_to'])) {
                    $q->whereDate('created_at', '<=', $filters['date_to']);
                }
            })
            ->get();

        $topProducts = $items->groupBy('product_id')->map(function ($group) {
            $product = $group->first()->product;
            return [
                'product' => $product->name ?? 'N/A',
                'quantity_sold' => $group->sum('quantity'),
                'total_revenue' => round($group->sum(fn ($item) => $item->quantity * $item->unit_price), 2),
            ];
        })->sortByDesc('quantity_sold')->values()->take(10);

        return [
            'title' => 'Reporte de Ventas',
            'filters' => $filters,
            'data' => $sales->map(function ($sale) {
                return [
                    'ticket' => $sale->ticket_number,
                    'date' => $sale->created_at->format('d/m/Y H:i'),
                    'items_count' => $sale->items->count(),
                    'subtotal' => $sale->subtotal,
                    'discount' => $sale->discount_amount,
                    'total' => $sale->total,
                    'payment_method' => $sale->payment_method,
                    'cashier' => $sale->registeredBy->person->full_name ?? 'N/A',
                ];
            }),
            'summary' => [
                'total_sales' => $sales->count(),
                'total_revenue' => round($sales->sum('total'), 2),
                'total_discounts' => round($sales->sum('discount_amount'), 2),
                'top_products' => $topProducts,
            ],
        ];
    }

    /**
     * Generate an inventory report with product stock and movement data.
     *
     * @param array $filters Filters including 'category_id', 'low_stock', 'date_from', 'date_to', 'product_id'
     *
     * @return array
     */
    public function inventory(array $filters): array
    {
        $query = StoreProduct::with(['category', 'inventoryMovements']);

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (! empty($filters['low_stock'])) {
            $query->whereRaw('stock <= minimum_stock');
        }

        $products = $query->orderBy('name')->get();

        $movementsQuery = StoreInventoryMovement::with(['product', 'variant']);
        if (! empty($filters['date_from'])) {
            $movementsQuery->whereDate('created_at', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $movementsQuery->whereDate('created_at', '<=', $filters['date_to']);
        }
        if (! empty($filters['product_id'])) {
            $movementsQuery->where('product_id', $filters['product_id']);
        }
        $movements = $movementsQuery->orderByDesc('created_at')->get();

        return [
            'title' => 'Reporte de Inventario',
            'filters' => $filters,
            'products' => $products->map(function ($product) {
                return [
                    'code' => $product->code,
                    'name' => $product->name,
                    'category' => $product->category->name ?? 'N/A',
                    'stock' => $product->stock,
                    'minimum_stock' => $product->minimum_stock,
                    'cost_price' => $product->cost_price,
                    'sale_price' => $product->sale_price,
                    'stock_value' => round($product->stock * ($product->cost_price ?? 0), 2),
                    'is_low_stock' => $product->stock <= $product->minimum_stock,
                ];
            }),
            'movements' => $movements->map(function ($m) {
                return [
                    'date' => $m->created_at->format('d/m/Y H:i'),
                    'product' => $m->product->name ?? 'N/A',
                    'type' => $m->type,
                    'quantity' => $m->quantity,
                    'reference' => $m->reference_type ? ($m->reference_type . '#' . $m->reference_id) : '-',
                ];
            }),
            'summary' => [
                'total_products' => $products->count(),
                'total_stock_value' => round($products->sum(fn ($p) => $p->stock * ($p->cost_price ?? 0)), 2),
                'low_stock_count' => $products->filter(fn ($p) => $p->stock <= $p->minimum_stock)->count(),
            ],
        ];
    }

    /**
     * Generate a payroll report with optional filters.
     *
     * @param array $filters Filters including 'employee_id', 'date_from', 'date_to', 'status'
     *
     * @return array
     */
    public function payroll(array $filters): array
    {
        $query = PayrollRecord::with(['employee.person']);

        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->where('period_start', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->where('period_end', '<=', $filters['date_to']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $records = $query->orderByDesc('period_start')->get();

        return [
            'title' => 'Reporte de Nomina',
            'filters' => $filters,
            'data' => $records->map(function ($record) {
                return [
                    'employee' => $record->employee->person->full_name ?? 'N/A',
                    'period' => $record->period_start->format('d/m/Y') . ' - ' . $record->period_end->format('d/m/Y'),
                    'raw_hours' => $record->raw_hours,
                    'payable_hours' => $record->payable_hours,
                    'hourly_rate' => $record->hourly_rate_snapshot,
                    'fixed_salary' => $record->fixed_salary_snapshot,
                    'suggested_amount' => $record->suggested_amount,
                    'paid_amount' => $record->paid_amount,
                    'status' => $record->status,
                ];
            }),
            'summary' => [
                'total_records' => $records->count(),
                'total_suggested' => round($records->sum('suggested_amount'), 2),
                'total_paid' => round($records->sum('paid_amount'), 2),
            ],
        ];
    }

    /**
     * Generate a group occupancy report showing enrollment vs capacity.
     *
     * @param array $filters Filters including 'group_id'
     *
     * @return array
     */
    public function groupOccupancy(array $filters): array
    {
        $query = AcademicGroup::with(['professor.person', 'enrollments']);

        if (! empty($filters['group_id'])) {
            $query->where('id', $filters['group_id']);
        }

        $groups = $query->orderBy('name')->get();

        return [
            'title' => 'Reporte de Ocupacion de Grupos',
            'filters' => $filters,
            'data' => $groups->map(function ($group) {
                return [
                    'name' => $group->name,
                    'professor' => $group->professor->person->full_name ?? 'Sin asignar',
                    'capacity' => $group->capacity,
                    'enrolled' => $group->enrolled_count,
                    'occupancy_pct' => $group->capacity > 0
                        ? round(($group->enrolled_count / $group->capacity) * 100, 1)
                        : 0,
                    'days' => $group->days_of_week,
                    'schedule' => $group->start_time->format('H:i') . ' - ' . $group->end_time->format('H:i'),
                ];
            }),
            'summary' => [
                'total_groups' => $groups->count(),
                'total_capacity' => $groups->sum('capacity'),
                'total_enrolled' => $groups->sum('enrolled_count'),
            ],
        ];
    }

    /**
     * Get a report of overdue payments for active enrollments.
     *
     * @return array
     */
    public function overduePayments(): array
    {
        $enrollments = AcademicEnrollment::with(['student.person', 'group', 'plan'])
            ->where('status', 'active')
            ->where('end_date', '<', now())
            ->orderBy('end_date')
            ->get();

        return [
            'title' => 'Pagos Vencidos',
            'data' => $enrollments->map(function ($enrollment) {
                $daysOverdue = $enrollment->end_date->diffInDays(now());
                return [
                    'student' => $enrollment->student->person->full_name ?? 'N/A',
                    'ci' => $enrollment->student->person->ci ?? 'N/A',
                    'group' => $enrollment->group->name ?? 'N/A',
                    'plan' => $enrollment->plan->name ?? 'N/A',
                    'end_date' => $enrollment->end_date->format('d/m/Y'),
                    'days_overdue' => $daysOverdue,
                    'phone' => $enrollment->student->person->phone ?? 'N/A',
                    'whatsapp' => $enrollment->student->person->whatsapp_phone ?? 'N/A',
                ];
            }),
            'summary' => [
                'total_overdue' => $enrollments->count(),
            ],
        ];
    }

    /**
     * Generate a student attendance report grouped by academic group.
     *
     * @param array $filters Filters including 'group_id', 'date_from', 'date_to'
     *
     * @return array
     */
    public function attendanceByGroup(array $filters): array
    {
        $query = \App\Academy\Models\AcademicGroup::with(['professor.person']);

        if (! empty($filters['group_id'])) {
            $query->where('id', $filters['group_id']);
        }

        $groups = $query->orderBy('name')->get();

        $dateFrom = $filters['date_from'] ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? now()->format('Y-m-d');

        $data = $groups->map(function ($group) use ($dateFrom, $dateTo) {
            $totalStudents = \App\Shared\Models\StudentAttendance::whereHas('student', function ($q) use ($group) {
                $q->whereHas('enrollments', function ($q2) use ($group) {
                    $q2->where('group_id', $group->id)->where('status', 'active');
                });
            })
                ->whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->count();

            $presentStudents = \App\Shared\Models\StudentAttendance::whereHas('student', function ($q) use ($group) {
                $q->whereHas('enrollments', function ($q2) use ($group) {
                    $q2->where('group_id', $group->id)->where('status', 'active');
                });
            })
                ->whereDate('date', '>=', $dateFrom)
                ->whereDate('date', '<=', $dateTo)
                ->where('is_within_window', true)
                ->count();

            return [
                'group_id' => $group->id,
                'group_name' => $group->name,
                'capacity' => $group->capacity,
                'enrolled' => $group->enrolled_count,
                'total_records' => $totalStudents,
                'present' => $presentStudents,
                'rate' => $totalStudents > 0 ? round(($presentStudents / $totalStudents) * 100, 1) : 0,
            ];
        });

        return [
            'title' => 'Asistencia por Grupo',
            'filters' => $filters,
            'data' => $data,
        ];
    }

    /**
     * Generate a top-selling products report.
     *
     * @param array $filters Filters including 'date_from', 'date_to', 'limit'
     *
     * @return array
     */
    public function topProducts(array $filters): array
    {
        $query = StoreSaleItem::with('product')
            ->whereHas('sale', function ($q) use ($filters) {
                if (! empty($filters['date_from'])) {
                    $q->whereDate('created_at', '>=', $filters['date_from']);
                }
                if (! empty($filters['date_to'])) {
                    $q->whereDate('created_at', '<=', $filters['date_to']);
                }
            });

        $items = $query->get();

        $topProducts = $items->groupBy('product_id')->map(function ($group) {
            $product = $group->first()->product;
            return [
                'product_id' => $product->id ?? 0,
                'product_name' => $product->name ?? 'N/A',
                'quantity_sold' => $group->sum('quantity'),
                'revenue' => round($group->sum(fn ($item) => $item->quantity * $item->unit_price), 2),
            ];
        })->sortByDesc('quantity_sold')->values();

        $limit = $filters['limit'] ?? 10;
        $topProducts = $topProducts->take($limit);

        return [
            'title' => 'Productos mas Vendidos',
            'filters' => $filters,
            'data' => $topProducts,
        ];
    }

    /**
     * Generate an inventory turnover report for active products.
     *
     * @param array $filters Filters including 'date_from', 'date_to'
     *
     * @return array
     */
    public function inventoryTurnover(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? now()->format('Y-m-d');

        $products = StoreProduct::where('is_active', true)->get();

        $data = $products->map(function ($product) use ($dateFrom, $dateTo) {
            $sold = StoreSaleItem::where('product_id', $product->id)
                ->whereHas('sale', function ($q) use ($dateFrom, $dateTo) {
                    $q->whereDate('created_at', '>=', $dateFrom)
                        ->whereDate('created_at', '<=', $dateTo);
                })
                ->sum('quantity');

            $avgStock = $product->stock + ($sold / 2);
            $turnoverRate = $avgStock > 0 ? round($sold / $avgStock, 2) : 0;

            return [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'current_stock' => $product->stock,
                'sold_period' => $sold,
                'turnover_rate' => $turnoverRate,
            ];
        });

        return [
            'title' => 'Rotacion de Inventario',
            'filters' => $filters,
            'data' => $data->filter(fn ($d) => $d['sold_period'] > 0)->values(),
        ];
    }

    /**
     * Generate a net profit report combining store and academy revenue.
     *
     * @param array $filters Filters including 'date_from', 'date_to'
     *
     * @return array
     */
    public function netProfit(array $filters): array
    {
        $dateFrom = $filters['date_from'] ?? now()->startOfMonth()->format('Y-m-d');
        $dateTo = $filters['date_to'] ?? now()->format('Y-m-d');

        $storeRevenue = StoreSale::whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->sum('total');

        $academyRevenue = AcademicPayment::whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->sum('amount');

        $payrollExpenses = PayrollRecord::whereDate('period_start', '>=', $dateFrom)
            ->whereDate('period_end', '<=', $dateTo)
            ->whereIn('status', ['approved', 'paid'])
            ->sum('paid_amount');

        return [
            'title' => 'Reporte de Ganancia Neta',
            'period' => ['from' => $dateFrom, 'to' => $dateTo],
            'data' => [
                'store_revenue' => round($storeRevenue, 2),
                'academy_revenue' => round($academyRevenue, 2),
                'total_revenue' => round($storeRevenue + $academyRevenue, 2),
                'payroll_expenses' => round($payrollExpenses, 2),
                'net_profit' => round(($storeRevenue + $academyRevenue) - $payrollExpenses, 2),
            ],
        ];
    }

    /**
     * Export report data to a CSV file.
     *
     * @param array $reportData The report data array with a 'data' key
     *
     * @return string Path to the generated CSV file
     */
    public function exportCsv(array $reportData): string
    {
        $filename = storage_path('app/' . uniqid('report_') . '.csv');
        $handle = fopen($filename, 'w');

        if (! empty($reportData['data']) && is_iterable($reportData['data'])) {
            $first = $reportData['data']->first();
            if ($first && is_array($first)) {
                fputcsv($handle, array_keys($first));
                foreach ($reportData['data'] as $row) {
                    fputcsv($handle, array_values($row));
                }
            }
        }

        fclose($handle);

        return $filename;
    }

    /**
     * Export report data to a PDF document.
     *
     * @param array $reportData The report data array
     * @param string $viewName The Blade view to render
     *
     * @return \Barryvdh\DomPDF\PDF
     */
    public function exportPdf(array $reportData, string $viewName = 'reports.default'): \Barryvdh\DomPDF\PDF
    {
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, [
            'report' => $reportData,
        ]);

        $pdf->setPaper('letter');
        $pdf->setOption('isRemoteEnabled', true);

        return $pdf;
    }
}
