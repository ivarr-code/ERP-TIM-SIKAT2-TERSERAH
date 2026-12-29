<?php

namespace App\Http\Controllers\FI;

use App\Http\Controllers\Controller;
use App\Models\FiAccount;
use App\Models\FiJournalEntry;
use App\Services\FiAccountingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalController extends Controller
{
    public function index(Request $request, FiAccountingService $fiService): View
    {
        $query = FiJournalEntry::with(['lines.account', 'creator']);

        if ($request->filled('interface') && $request->interface !== 'ALL') {
            $query->where('interface_code', $request->interface);
        }

        if ($request->filled('account_code') && $request->account_code !== 'ALL') {
            $code = $request->account_code;
            $query->whereHas('lines.account', fn ($q) => $q->where('code', $code));
        }

        $entries = $query->orderByDesc('id')->paginate(20)->withQueryString();
        $accounts = FiAccount::orderBy('code')->get();
        $trialBalance = $fiService->getTrialBalance();

        return view('fi.journals.index', compact('entries', 'accounts', 'trialBalance'));
    }
}
