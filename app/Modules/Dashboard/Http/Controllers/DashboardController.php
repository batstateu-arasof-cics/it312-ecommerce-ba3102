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

    // TODO (Dashboard team, Must 3): export(Request $request) - same report as a CSV download
}
