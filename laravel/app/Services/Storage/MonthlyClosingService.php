<?php

namespace App\Services\Storage;

use App\Enum\Category as CategoryType;
use App\Models\Sqlite\CreditCard;
use App\Models\Sqlite\Ledger;
use App\Models\Sqlite\Storage;
use App\Services\Misc\CategoryService;
use App\Services\Misc\ReasonService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;

class MonthlyClosingService
{
    /**
     * Historical opening plus monthly closings, using the Storage page's formula.
     * Ledger rows before the displayed range are aggregated into one opening bucket.
     */
    public function get(string $fromMonth, string $toMonth): array
    {
        $start = Carbon::parse($fromMonth)->startOfMonth();
        $end = Carbon::parse($toMonth)->startOfMonth()->addMonth();
        $storages = Storage::where('id', '!=', 7)->with('payModes')->orderBy('sort_order')->get();
        $cardNames = CreditCard::pluck('name')->all();
        $cards = [];
        $regularPayModes = [];

        foreach ($storages as $storage) {
            if (!in_array($storage->name, $cardNames)) {
                $regularPayModes = array_merge($regularPayModes, $storage->payModes->pluck('id')->all());
                continue;
            }

            // Preserve the existing first-payment-mode and repayment-reason rules.
            $payMode = $storage->payModes->first();
            if ($payMode === null) {
                continue;
            }
            $cards[] = [
                'pay_mode' => $payMode->id,
                'reason' => (new ReasonService($payMode->pay_mode))->getId(),
                'expenses' => 0,
                'incomes' => 0,
                'repayments' => 0,
            ];
        }

        $regular = $this->aggregate(
            Ledger::whereIn('pay_mode', $regularPayModes), $start, $end,
            'SUM(credit - debit) AS amount'
        )->keyBy('period');
        $cardMovements = $this->aggregate(
            Ledger::whereIn('pay_mode', array_column($cards, 'pay_mode'))->ledger(), $start, $end,
            "pay_mode, SUM(CASE WHEN type = 'expense' THEN credit - debit ELSE 0 END) AS expenses,
             SUM(CASE WHEN type = 'income' THEN credit - debit ELSE 0 END) AS incomes",
            ['pay_mode']
        )->groupBy('period');
        $repaymentQuery = Ledger::expenses()->whereIn('name', array_column($cards, 'reason'));
        if ($cards !== []) {
            $categoryId = (new CategoryService(CategoryType::CreditCardExpense))->getId();
            $repaymentQuery->category($categoryId);
        }
        $repayments = $this->aggregate(
            $repaymentQuery, $start, $end, 'name, SUM(debit) AS amount', ['name']
        )->groupBy('period');

        $periods = ['opening'];
        for ($month = $start->copy(); $month->lt($end); $month->addMonth()) {
            $periods[] = $month->format('Y-m');
        }

        $balance = 0;
        $closings = [];
        foreach ($periods as $period) {
            $balance += (float) ($regular->get($period)->amount ?? 0);
            $movements = collect($cardMovements->get($period, []))->keyBy(fn ($row) => (int) $row->pay_mode);
            $payments = collect($repayments->get($period, []))->keyBy('name');
            $outstanding = 0;

            foreach ($cards as &$card) {
                $movement = $movements->get($card['pay_mode']);
                $card['expenses'] += (float) ($movement->expenses ?? 0);
                $card['incomes'] += (float) ($movement->incomes ?? 0);
                $card['repayments'] += (float) ($payments->get($card['reason'])->amount ?? 0);
                $outstanding += abs(abs($card['expenses']) - ($card['repayments'] + $card['incomes']));
            }
            unset($card);
            $closings[$period] = $balance - $outstanding;
        }

        return $closings;
    }

    private function aggregate(Builder $query, Carbon $start, Carbon $end, string $selection, array $groups = [])
    {
        return $query->where('date', '>=', '2010-01-01')
            ->where('date', '<', $end->format('Y-m-d'))
            ->selectRaw("CASE WHEN date < ? THEN 'opening' ELSE DATE_FORMAT(date, '%Y-%m') END AS period", [$start->format('Y-m-d')])
            ->selectRaw($selection)
            ->groupBy(array_merge(['period'], $groups))
            ->get();
    }
}
