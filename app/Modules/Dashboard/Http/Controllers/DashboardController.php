<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Contracts\InventoryServiceInterface;
use App\Contracts\ReportServiceInterface;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(ReportServiceInterface $reports, InventoryServiceInterface $inventory)
    {
        $summary = $reports->salesSummary();
        $lowStock = $inventory->lowStock();

        return view('dashboard::index', compact('summary', 'lowStock'));
    }

    public function report(Request $request, ReportServiceInterface $reports)
    {
        $data = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;

        $summary = $reports->salesSummary($from, $to);

        return view('dashboard::report', compact('summary', 'from', 'to'));
    }

    public function export(Request $request, ReportServiceInterface $reports)
    {
        $data = $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date|after_or_equal:from',
        ]);

        $from = $data['from'] ?? null;
        $to = $data['to'] ?? null;

        $summary = $reports->salesSummary($from, $to);

        return response()->streamDownload(function () use ($summary) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Metric', 'Value']);
            fputcsv($handle, ['Total sales', number_format($summary['total_sales'], 2, '.', '')]);
            fputcsv($handle, ['Order count', $summary['order_count']]);
            fputcsv($handle, ['Average order', number_format($summary['average_order_value'], 2, '.', '')]);

            fputcsv($handle, []);
            fputcsv($handle, ['Order status', 'Count']);
            foreach ($summary['orders_by_status'] as $status => $total) {
                fputcsv($handle, [$status, $total]);
            }

            fputcsv($handle, []);
            fputcsv($handle, ['Top product', 'Quantity sold']);
            foreach ($summary['top_products'] as $product) {
                fputcsv($handle, [$product->product_name, $product->qty_sold]);
            }

            fclose($handle);
        }, 'sales-report.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
