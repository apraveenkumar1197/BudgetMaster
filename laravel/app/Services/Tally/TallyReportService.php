<?php

namespace App\Services\Tally;

use App\Models\Sqlite\CreditCard;
use App\Models\Sqlite\Ledger;
use App\Models\Sqlite\Master\PayMode;
use App\Models\Sqlite\Storage;
use App\Services\ServiceResponse;
use App\Services\Storage\MonthlyClosingService;
use App\Traits\UtilTrait;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TallyReportService
{
    use UtilTrait;

    private $fromMonth, $toMonth, $formatMonth;

    function __construct($fromMonth, $toMonth, $formatMonth = true)
    {
        $this->fromMonth = $fromMonth;
        $this->toMonth = $toMonth;
        $this->formatMonth = $formatMonth;
    }

    function report()
    {
        $months = $this->getAllMonths($this->fromMonth, $this->toMonth);
        $cashFlow = $this->ledger($this->fromMonth, $this->toMonth)->keyBy('month');

        $tallyReport = [];
        $closings = (new MonthlyClosingService())->get($this->fromMonth, $this->toMonth);
        $opening = $closings['opening'];

        foreach ($months as $month) {
            $closing = $closings[$month];
            $monthLedger = $cashFlow->get($month);

            $tallyReport[] = [
                'month' => $this->formatMonth ? Carbon::parse($month)->format('M Y') : $month,
                'opening' => $opening,
                'expense' => $monthLedger->debit ?? 0,
                'income' => $monthLedger->credit ?? 0,
                'closing' => $closing,
            ];

            $opening = $closing;
        }

        return (new ServiceResponse())->setData(collect($tallyReport));
    }

    /**
     * Cash-flow figures (income/expense) shown alongside opening/closing —
     * these are informational only and no longer used to derive closing,
     * which comes from cumulative storage balances.
     */
    private function ledger($fromMonth, $toMonth)
    {
        $creditCardNames = CreditCard::pluck('name');
        $creditCardStorgeIds = Storage::whereIn('name', $creditCardNames)->pluck('id');
        $payModeIds = PayMode::whereIn('storage_id', $creditCardStorgeIds)->pluck('id');

        return Ledger::ledger()
            ->whereNotIn('pay_mode', $payModeIds)
            ->where('date', '>=', Carbon::parse($fromMonth)->startOfMonth()->format('Y-m-d'))
            ->where('date', '<', Carbon::parse($toMonth)->startOfMonth()->addMonth()->format('Y-m-d'))
            ->selectRaw("DATE_FORMAT(date, '%Y-%m') as month, sum(credit) as credit, sum(debit) as debit")
            ->orderBy('month')
            ->groupBy(DB::raw('month'))
            ->get();
    }
}
