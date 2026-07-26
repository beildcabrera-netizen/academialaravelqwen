<?php

namespace App\Http\Controllers\Api;

use App\Shared\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService) {}

    public function attendance(Request $request): JsonResponse
    {
        $data = $this->reportService->attendance($request->only([
            'employee_id', 'date_from', 'date_to', 'status',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function sales(Request $request): JsonResponse
    {
        $data = $this->reportService->sales($request->only([
            'date_from', 'date_to', 'payment_method',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function inventory(Request $request): JsonResponse
    {
        $data = $this->reportService->inventory($request->only([
            'category_id', 'low_stock', 'date_from', 'date_to', 'product_id',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function payroll(Request $request): JsonResponse
    {
        $data = $this->reportService->payroll($request->only([
            'employee_id', 'date_from', 'date_to', 'status',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function groupOccupancy(Request $request): JsonResponse
    {
        $data = $this->reportService->groupOccupancy($request->only(['group_id']));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function overduePayments(): JsonResponse
    {
        $data = $this->reportService->overduePayments();

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function attendanceByGroup(Request $request): JsonResponse
    {
        $data = $this->reportService->attendanceByGroup($request->only([
            'date_from', 'date_to',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function topProducts(Request $request): JsonResponse
    {
        $data = $this->reportService->topProducts($request->only([
            'date_from', 'date_to', 'limit',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function inventoryTurnover(Request $request): JsonResponse
    {
        $data = $this->reportService->inventoryTurnover($request->only([
            'date_from', 'date_to',
        ]));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function netProfit(Request $request): JsonResponse
    {
        $data = $this->reportService->netProfit($request->only(['date_from', 'date_to']));

        return response()->json(['success' => true, 'data' => $data]);
    }

    public function exportCsv(Request $request, string $type): Response
    {
        $reportData = $this->getReportData($type, $request);
        $csvFile = $this->reportService->exportCsv($reportData);

        return response()->download($csvFile, "{$type}_" . now()->format('Y-m-d') . '.csv')->deleteFileAfterSend(true);
    }

    public function exportPdf(Request $request, string $type): Response
    {
        $reportData = $this->getReportData($type, $request);
        $pdf = $this->reportService->exportPdf($reportData, "reports.{$type}");

        return $pdf->download("{$type}_" . now()->format('Y-m-d') . '.pdf');
    }

    private function getReportData(string $type, Request $request): array
    {
        return match ($type) {
            'attendance' => $this->reportService->attendance($request->only([
                'employee_id', 'date_from', 'date_to', 'status',
            ])),
            'attendance-by-group' => $this->reportService->attendanceByGroup($request->only([
                'date_from', 'date_to',
            ])),
            'sales' => $this->reportService->sales($request->only([
                'date_from', 'date_to', 'payment_method',
            ])),
            'top-products' => $this->reportService->topProducts($request->only([
                'date_from', 'date_to', 'limit',
            ])),
            'inventory' => $this->reportService->inventory($request->only([
                'category_id', 'low_stock', 'date_from', 'date_to', 'product_id',
            ])),
            'inventory-turnover' => $this->reportService->inventoryTurnover($request->only([
                'date_from', 'date_to',
            ])),
            'payroll' => $this->reportService->payroll($request->only([
                'employee_id', 'date_from', 'date_to', 'status',
            ])),
            'group-occupancy' => $this->reportService->groupOccupancy($request->only(['group_id'])),
            'overdue-payments' => $this->reportService->overduePayments(),
            'net-profit' => $this->reportService->netProfit($request->only(['date_from', 'date_to'])),
            default => throw new \InvalidArgumentException("Tipo de reporte no valido: {$type}"),
        };
    }
}
