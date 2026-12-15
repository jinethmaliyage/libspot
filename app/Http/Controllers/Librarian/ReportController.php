<?php

namespace App\Http\Controllers\Librarian;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    /**
     * Reports for the last 7, 14 or 30 days.
     */
    public function index(Request $request, ReportService $reports)
    {
        $options = [7, 14, 30];

        // Only allow the 3 choices. Anything else falls back to 14 days.
        $days = (int) $request->input('days', 14);
        if (! in_array($days, $options)) {
            $days = 14;
        }

        return view('librarian.reports.index', $reports->build($days) + ['options' => $options]);
    }
}