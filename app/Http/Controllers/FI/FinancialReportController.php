<?php

namespace App\Http\Controllers\FI;

use App\Http\Controllers\Controller;
use App\Services\FiAccountingService;
use Illuminate\View\View;

class FinancialReportController extends Controller
{
    public function index(FiAccountingService $fiService): View
    {
        $statements = $fiService->getFinancialStatements();
        $arAging = $fiService->getArAging();

        return view('fi.reports.index', compact('statements', 'arAging'));
    }
}
