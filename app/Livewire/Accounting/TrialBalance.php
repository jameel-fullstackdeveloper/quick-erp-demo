<?php

namespace App\Livewire\Accounting;

use Livewire\Component;
use App\Models\ChartOfAccount;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TrialBalance extends Component
{
    public $startDate;
    public $endDate;
    public $trialBalanceData = [];
    public $totalDebit = 0;
    public $totalCredit = 0;

    protected $rules = [
        'startDate' => 'required|date',
        'endDate' => 'required|date|after_or_equal:startDate',
    ];

    public function mount()
    {
        abort_if(!auth()->user()->can('accounting trialbalance view'), 403);

        // Set default values for startDate and endDate to the current month's start and end dates
        $this->startDate = Carbon::now()->startOfMonth()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
    }

    public function generateTrialBalance()
{
    $this->validate();

    $companyId = session('company_id'); // Retrieve the company_id from the session

    // Fetch accounts filtered by company_id
    $accounts = ChartOfAccount::with('chartOfAccountGroup.chartOfAccountsType')
        ->where('company_id', $companyId) // Filter by company_id
        ->get();

    $this->trialBalanceData = [];
    $this->totalDebit = 0;
    $this->totalCredit = 0;

    foreach ($accounts as $account) {
        $openingBalance = $account->balance;
        $accountNature = $account->drcr;
        $accountCategory = $account->chartOfAccountGroup->chartOfAccountsType->name;

        // Correct period balance calculation
        $debitSum = DB::table('voucher_details')
            ->join('vouchers', 'voucher_details.voucher_id', '=', 'vouchers.id')
            ->where('voucher_details.account_id', $account->id)
            ->where('vouchers.company_id', $companyId) // Filter by company_id
            ->whereBetween('vouchers.date', [$this->startDate, $this->endDate])
            ->where('voucher_details.type', 'debit')
            ->sum('voucher_details.amount');

        $creditSum = DB::table('voucher_details')
            ->join('vouchers', 'voucher_details.voucher_id', '=', 'vouchers.id')
            ->where('voucher_details.account_id', $account->id)
            ->where('vouchers.company_id', $companyId) // Filter by company_id
            ->whereBetween('vouchers.date', [$this->startDate, $this->endDate])
            ->where('voucher_details.type', 'credit')
            ->sum('voucher_details.amount');

        $periodBalance = ($accountNature === 'Dr.') ? $debitSum - $creditSum : $creditSum - $debitSum;

        // Determine the final balance based on the opening balance and period transactions
        $finalBalance = ($openingBalance == 0) ? $periodBalance : $openingBalance + $periodBalance;

        if (in_array($accountCategory, ['Current Assets', 'Fixed Assets', 'Expenses'])) {
            if ($finalBalance >= 0) {
                $this->totalDebit += $finalBalance;
                $this->trialBalanceData[$accountCategory][$account->chartOfAccountGroup->name][] = [
                    'account_name' => $account->name,
                    'debit' => $finalBalance,
                    'credit' => null,
                ];
            } else {
                $this->totalCredit += abs($finalBalance);
                $this->trialBalanceData[$accountCategory][$account->chartOfAccountGroup->name][] = [
                    'account_name' => $account->name,
                    'debit' => null,
                    'credit' => abs($finalBalance),
                ];
            }
        } elseif (in_array($accountCategory, ['Liabilities', 'Equity', 'Revenue'])) {
            if ($finalBalance >= 0) {
                $this->totalCredit += $finalBalance;
                $this->trialBalanceData[$accountCategory][$account->chartOfAccountGroup->name][] = [
                    'account_name' => $account->name,
                    'debit' => null,
                    'credit' => $finalBalance,
                ];
            } else {
                $this->totalDebit += abs($finalBalance);
                $this->trialBalanceData[$accountCategory][$account->chartOfAccountGroup->name][] = [
                    'account_name' => $account->name,
                    'debit' => abs($finalBalance),
                    'credit' => null,
                ];
            }
        }
    }
}




    public function render()
    {
        return view('livewire.accounting.trial-balance', [
            'trialBalanceData' => $this->trialBalanceData,
            'totalDebit' => $this->totalDebit,
            'totalCredit' => $this->totalCredit,
        ]);
    }
}
