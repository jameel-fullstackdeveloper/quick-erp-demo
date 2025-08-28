<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;

use App\Models\SalesOrder;
use App\Models\SalesOrderItem;
use App\Models\SalesProduct;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesInvoiceMaterial;
use App\Models\SalesInvoiceItemMaterial;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Voucher;
use App\Models\VoucherDetail;
use App\Models\CustomerDetail;
use App\Models\Company;
use App\Models\ChartOfAccount; // Import ChartOfAccount for customers
use App\Models\ChartOfAccountGroup; // Import ChartOfAccount for customers
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;


class SalesreportController extends Controller
{

 /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {

        abort_if(!auth()->user()->can('sales invocies create'), 403);

        $companyId = session('company_id');

        // Get today's date in Y-m-d format
        $todayDate = now()->format('Y-m-d');

        // Retrieve customers
        $customersGroups = ChartOfAccountGroup::where('is_customer_vendor', 'customer')
            ->where('company_id', $companyId)
            ->get();


        return view('sales.reports.index', compact('todayDate', 'customersGroups'));
    }

    public function debtorreport(Request $request)
    {
         // Validate the input date
            $validated = $request->validate([
                'date' => 'required|date', // Ensures valid date format
            ]);

        $selectedDate = Carbon::parse($request->date)->format('Y-m-d'); // Convert to Y-m-d format

        $companyId = session('company_id');

        // Retrieve customers
        $customers = ChartOfAccount::where('chart_of_accounts.is_customer_vendor', 'customer')
            ->join('chart_of_accounts_groups', 'chart_of_accounts.group_id', '=', 'chart_of_accounts_groups.id')
            ->join('chart_of_accounts_types', 'chart_of_accounts_groups.type_id', '=', 'chart_of_accounts_types.id')
            ->select('chart_of_accounts.*', 'chart_of_accounts.drcr', 'chart_of_accounts_types.category')
            ->where('chart_of_accounts.company_id', $companyId)
            ->get();


        // Start and end dates for the current month
        $startOfCurrentMonth = Carbon::parse($selectedDate)->startOfMonth();
        $endOfCurrentMonth = Carbon::parse($selectedDate)->endOfMonth();

        // Start and end dates for the last month
        $startOfLastMonth = $startOfCurrentMonth->copy()->subMonth()->startOfMonth();  // First day of last month
        $endOfLastMonth = $startOfLastMonth->copy()->endOfMonth();  // Last day of last month (e.g., 2024-10-31 if $startOfCurrentMonth is 2024-11-01)


        // Loop through each customer and calculate the ledger balance and due amount
        foreach ($customers as $customer) {


            // Calculate Ledger Balance (from ChartOfAccount's balance field)
            $ledgerBalance = $customer->balance;

            // Initialize the invoice amount (total due from invoices and returns)
            $invoiceAmount = 0;
            $returnAmount = 0;
            $paymentAmount =0;
            $paymentAmountDebit = 0;


            $invoiceAmount = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->where('sales_invoices.invoice_date', '<=', $selectedDate) // Ensure the invoice date is <= selected date
            ->sum('sales_invoice_items.amount_incl_tax'); // Directly sum the amount_incl_tax

            $invoiceRawMaterialAmount = SalesInvoiceItemMaterial::join('sales_invoice_materials', 'sales_invoice_item_materials.sales_invoice_id', '=', 'sales_invoice_materials.id')
            ->where('sales_invoice_materials.customer_id', $customer->id)
            ->where('sales_invoice_materials.company_id', $companyId)
            ->where('sales_invoice_materials.invoice_date', '<=', $selectedDate) // Ensure the invoice date is <= selected date
            ->sum('sales_invoice_item_materials.amount_incl_tax'); // Directly sum the amount_incl_tax



            // Sum up the total return amounts (from sales_return_items) for selectedDate
            $returnAmount = SalesReturnItem::whereHas('salesReturn', function ($query) use ($customer, $companyId, $selectedDate) {
                $query->where('customer_id', $customer->id)
                    ->where('company_id', $companyId)
                    ->where('sales_returns.return_date', '<=', $selectedDate); // Ensure the return date is <= selected date
            })->sum('sales_return_items.return_amount');



            // Sum up the total payment amounts (from voucher details) for the selectedDate
            $paymentAmount = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate); // Ensure the voucher date is <= selected date
                })->where('account_id', $customer->id)
                ->where('type', 'credit')
            ->sum('voucher_details.amount');



             // Sum up the total payment amounts (from voucher details) for the selectedDate
             $paymentAmountDebitCB = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate) // Ensure the voucher date is <= selected date
                    ->whereIn('vouchers.voucher_type', ['cash-payment', 'bank-payment']);
                })->where('account_id', $customer->id)
                ->where('type', 'debit')
            ->sum('voucher_details.amount');



            if($customer->id == 498) {
                //   dd($paymentAmount . ' -----' .$paymentAmountDebitCB);
            }

            // Debit Entry for Customer if any mostly it will be transfer from journal
            $paymentAmountDebit = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate)
                    ->where('vouchers.voucher_type', 'journal');
                })->where('account_id', $customer->id)
                ->where('type', 'debit')

            ->sum('voucher_details.amount');




            // Final invoice amount after applying payments


            if($customer->drcr === 'Cr.' && in_array($customer->category, ['Assets', 'Revenue', 'Expenses'])) {
                $finalInvoiceAmount =  ($invoiceAmount + $invoiceRawMaterialAmount +  $paymentAmountDebit + $paymentAmountDebitCB) - ($ledgerBalance - $returnAmount + $paymentAmount);

            } else {
                $finalInvoiceAmount =  ($ledgerBalance + $invoiceAmount + $invoiceRawMaterialAmount +  $paymentAmountDebit + $paymentAmountDebitCB) - ($returnAmount + $paymentAmount);
            }



            // Store the calculated values
            // Add ledger balance (opening balance) to the final invoice amount
            $customer->ledgerBalance = $finalInvoiceAmount;


            // Calculate the number of bags for the current month
            $customer->currentmonthbags = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->whereBetween('sales_invoices.invoice_date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')])
            ->sum('sales_invoice_items.quantity')
            - SalesReturnItem::join('sales_returns', 'sales_return_items.sales_return_id', '=', 'sales_returns.id')
            ->where('sales_returns.customer_id', $customer->id)
            ->where('sales_returns.company_id', $companyId)
            ->whereBetween('sales_returns.return_date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')])
            ->sum('sales_return_items.return_quantity');

            // Calculate the number of bags for last month
            $customer->lastmonthbags = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->whereBetween('sales_invoices.invoice_date', [$startOfLastMonth->format('Y-m-d'), $endOfLastMonth->format('Y-m-d')])
            ->sum('sales_invoice_items.quantity')
            - SalesReturnItem::join('sales_returns', 'sales_return_items.sales_return_id', '=', 'sales_returns.id')
            ->where('sales_returns.customer_id', $customer->id)
            ->where('sales_returns.company_id', $companyId)
            ->whereBetween('sales_returns.return_date', [$startOfLastMonth->format('Y-m-d'), $endOfLastMonth->format('Y-m-d')])
            ->sum('sales_return_items.return_quantity');


            //for debuging
           /* if($customer->id == 99){
                var_dump($startOfLastMonth->format('Y-m-d'));
                var_dump($endOfLastMonth->format('Y-m-d'));
                var_dump($customer->currentmonthbags);
                var_dump($customer->lastmonthbags);
            }*/


        // Calculate the due amount (same logic as in getCustomersDueAmounts)
        $totalDueAmount = 0;

        // Fetch all invoices for this customer within the selected date
        $invoices = SalesInvoice::with(['items'])
            ->where('company_id', $companyId)
            ->where('customer_id', $customer->id)
            ->get();

        foreach ($invoices as $invoice) {
            $invoiceAmount = $invoice->items->sum('amount_incl_tax');
            $dueDate = Carbon::parse($invoice->invoice_date)->addDays($invoice->invoice_due_days);

            // Only accumulate due amount for invoices that are past due or due today and <= selected date
            if (($dueDate->isPast() || $dueDate->isToday()) && $dueDate->lte($selectedDate)) {
                $totalDueAmount += $invoiceAmount;
            }
        }

            // Get payments made for this customer, considering payments until the selected date
            if ($totalDueAmount > 0) {
                $payments = VoucherDetail::where('account_id', $customer->id)
                    ->whereHas('voucher', function ($query) use ($selectedDate) {
                        $query->where('vouchers.date', '<=', $selectedDate);
                    })
                    ->where('type', '=', 'credit')
                    ->sum('amount');

                // Subtract payments from due amount
                $totalDueAmount -= $payments;

                // Ensure the due amount is not negative
                $totalDueAmount = max($totalDueAmount, 0);
            }

            // Add the calculated due amount to the customer
            $customer->dueAmount = $totalDueAmount;

            $invoiceAmountSale = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->where('sales_invoices.invoice_date', '<=', $selectedDate) // Ensure the invoice date is <= selected date
            ->whereBetween('sales_invoices.invoice_date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')])
            ->sum('sales_invoice_items.amount_incl_tax'); // Directly sum the amount_incl_tax

            // Sum up the total payment amounts (from voucher details) for the selected date
            $paymentAmountSale = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $startOfCurrentMonth, $endOfCurrentMonth) {
                $query->where('company_id', $companyId)
                    ->whereBetween('vouchers.date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')]);
            })
            ->where('account_id', $customer->id)
            ->where('type', 'credit')
            ->sum('voucher_details.amount');

            $customer->invoiceAmount = $invoiceAmountSale;
            $customer->paymentAmount = $paymentAmountSale;
    }


        return view('sales.reports.debtor', compact('customers', 'selectedDate'));
    }


    public function debtorgroupreport(Request $request)
    {

         // Validate the input date
            $validated = $request->validate([
                'date' => 'required|date', // Ensures valid date format
            ]);



        $selectedDate = Carbon::parse($request->date)->format('Y-m-d'); // Convert to Y-m-d format

        $companyId = session('company_id');

        // Retrieve customers
        /*$customers = ChartOfAccount::where('is_customer_vendor', 'customer')
            ->where('group_id', $request->groupname)
            ->where('company_id', $companyId)
            ->get();*/

         // Retrieve customers
         $customers = ChartOfAccount::where('chart_of_accounts.is_customer_vendor', 'customer')
         ->join('chart_of_accounts_groups', 'chart_of_accounts.group_id', '=', 'chart_of_accounts_groups.id')
         ->join('chart_of_accounts_types', 'chart_of_accounts_groups.type_id', '=', 'chart_of_accounts_types.id')
         ->select('chart_of_accounts.*', 'chart_of_accounts.drcr', 'chart_of_accounts_types.category')
         ->where('group_id', $request->groupname)
         ->where('chart_of_accounts.company_id', $companyId)
         ->get();



        // Start and end dates for the current month
        $startOfCurrentMonth = Carbon::parse($selectedDate)->startOfMonth();
        $endOfCurrentMonth = Carbon::parse($selectedDate)->endOfMonth();

        // Start and end dates for the last month
        $startOfLastMonth = $startOfCurrentMonth->copy()->subMonth()->startOfMonth();  // First day of last month
        $endOfLastMonth = $startOfLastMonth->copy()->endOfMonth();  // Last day of last month (e.g., 2024-10-31 if $startOfCurrentMonth is 2024-11-01)


        // Loop through each customer and calculate the ledger balance and due amount
        foreach ($customers as $customer) {



            // Calculate Ledger Balance (from ChartOfAccount's balance field)
            $ledgerBalance = $customer->balance;

            // Initialize the invoice amount (total due from invoices and returns)
            $invoiceAmount = 0;
            $returnAmount = 0;
            $paymentAmount =0;
            $paymentAmountDebit = 0;


            $invoiceAmount = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->where('sales_invoices.invoice_date', '<=', $selectedDate) // Ensure the invoice date is <= selected date
            ->sum('sales_invoice_items.amount_incl_tax'); // Directly sum the amount_incl_tax



            // Sum up the total return amounts (from sales_return_items) for selectedDate
            $returnAmount = SalesReturnItem::whereHas('salesReturn', function ($query) use ($customer, $companyId, $selectedDate) {
                $query->where('customer_id', $customer->id)
                    ->where('company_id', $companyId)
                    ->where('sales_returns.return_date', '<=', $selectedDate); // Ensure the return date is <= selected date
            })->sum('sales_return_items.return_amount');



            // Sum up the total payment amounts (from voucher details) for the selectedDate
            $paymentAmount = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate); // Ensure the voucher date is <= selected date
                })->where('account_id', $customer->id)
                ->where('type', 'credit')
            ->sum('voucher_details.amount');


            // Sum up the total payment amounts (from voucher details) for the selectedDate
            $paymentAmountDebitCB = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate) // Ensure the voucher date is <= selected date
                    ->whereIn('vouchers.voucher_type', ['cash-payment', 'bank-payment']);
                })->where('account_id', $customer->id)
                ->where('type', 'debit')
            ->sum('voucher_details.amount');

            if($customer->id == 125) {
                   // dd($paymentAmountDebitCB);
            }

            // Debit Entry for Customer if any mostly it will be transfer from journal
            $paymentAmountDebit = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate)
                    ->where('vouchers.voucher_type', 'journal');
                })->where('account_id', $customer->id)
                ->where('type', 'debit')

            ->sum('voucher_details.amount');

            $invoiceRawMaterialAmount = SalesInvoiceItemMaterial::join('sales_invoice_materials', 'sales_invoice_item_materials.sales_invoice_id', '=', 'sales_invoice_materials.id')
            ->where('sales_invoice_materials.customer_id', $customer->id)
            ->where('sales_invoice_materials.company_id', $companyId)
            ->where('sales_invoice_materials.invoice_date', '<=', $selectedDate) // Ensure the invoice date is <= selected date
            ->sum('sales_invoice_item_materials.amount_incl_tax'); // Directly sum the amount_incl_tax


            if($customer->drcr === 'Cr.' && in_array($customer->category, ['Assets', 'Revenue', 'Expenses'])) {
                $finalInvoiceAmount =  ($invoiceAmount + $invoiceRawMaterialAmount +  $paymentAmountDebit + $paymentAmountDebitCB) - ($ledgerBalance - $returnAmount + $paymentAmount);

            } else {
                $finalInvoiceAmount =  ($ledgerBalance + $invoiceAmount + $invoiceRawMaterialAmount +  $paymentAmountDebit + $paymentAmountDebitCB) - ($returnAmount + $paymentAmount);
            }

           /* $finalInvoiceAmount =  ($ledgerBalance + $invoiceAmount + $paymentAmountDebit + $paymentAmountDebitCB  ) - ($returnAmount + $paymentAmount);*/

            // Store the calculated values
            // Add ledger balance (opening balance) to the final invoice amount
            $customer->ledgerBalance = $finalInvoiceAmount;

            // Calculate the number of bags for the current month
            $customer->currentmonthbags = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->whereBetween('sales_invoices.invoice_date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')])
            ->sum('sales_invoice_items.quantity')
            - SalesReturnItem::join('sales_returns', 'sales_return_items.sales_return_id', '=', 'sales_returns.id')
            ->where('sales_returns.customer_id', $customer->id)
            ->where('sales_returns.company_id', $companyId)
            ->whereBetween('sales_returns.return_date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')])
            ->sum('sales_return_items.return_quantity');

            // Calculate the number of bags for last month
            $customer->lastmonthbags = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->whereBetween('sales_invoices.invoice_date', [$startOfLastMonth->format('Y-m-d'), $endOfLastMonth->format('Y-m-d')])
            ->sum('sales_invoice_items.quantity')
            - SalesReturnItem::join('sales_returns', 'sales_return_items.sales_return_id', '=', 'sales_returns.id')
            ->where('sales_returns.customer_id', $customer->id)
            ->where('sales_returns.company_id', $companyId)
            ->whereBetween('sales_returns.return_date', [$startOfLastMonth->format('Y-m-d'), $endOfLastMonth->format('Y-m-d')])
            ->sum('sales_return_items.return_quantity');


            //for debuging
           /* if($customer->id == 126){
                var_dump($startOfLastMonth->format('Y-m-d'));
                var_dump($endOfLastMonth->format('Y-m-d'));
                var_dump($customer->currentmonthbags);
                var_dump($customer->lastmonthbags);
            }*/


        // Calculate the due amount (same logic as in getCustomersDueAmounts)
        $totalDueAmount = 0;

        // Fetch all invoices for this customer within the selected date
        $invoices = SalesInvoice::with(['items'])
            ->where('company_id', $companyId)
            ->where('customer_id', $customer->id)
            ->get();

        foreach ($invoices as $invoice) {
            $invoiceAmount = $invoice->items->sum('amount_incl_tax');
            $dueDate = Carbon::parse($invoice->invoice_date)->addDays($invoice->invoice_due_days);

            // Only accumulate due amount for invoices that are past due or due today and <= selected date
            if (($dueDate->isPast() || $dueDate->isToday()) && $dueDate->lte($selectedDate)) {
                $totalDueAmount += $invoiceAmount;
            }
        }

            // Get payments made for this customer, considering payments until the selected date
            if ($totalDueAmount > 0) {
                $payments = VoucherDetail::where('account_id', $customer->id)
                    ->whereHas('voucher', function ($query) use ($selectedDate) {
                        $query->where('vouchers.date', '<=', $selectedDate);
                    })
                    ->where('type', '=', 'credit')
                    ->sum('amount');

                // Subtract payments from due amount
                $totalDueAmount -= $payments;

                // Ensure the due amount is not negative
                $totalDueAmount = max($totalDueAmount, 0);
            }

            // Add the calculated due amount to the customer
            $customer->dueAmount = $totalDueAmount;

            $invoiceAmountSale = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
            ->where('sales_invoices.customer_id', $customer->id)
            ->where('sales_invoices.company_id', $companyId)
            ->where('sales_invoices.invoice_date', '<=', $selectedDate) // Ensure the invoice date is <= selected date
            ->whereBetween('sales_invoices.invoice_date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')])
            ->sum('sales_invoice_items.amount_incl_tax'); // Directly sum the amount_incl_tax

            // Sum up the total payment amounts (from voucher details) for the selected date
            $paymentAmountSale = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $startOfCurrentMonth, $endOfCurrentMonth) {
                $query->where('company_id', $companyId)
                    ->whereBetween('vouchers.date', [$startOfCurrentMonth->format('Y-m-d'), $endOfCurrentMonth->format('Y-m-d')]);
            })
            ->where('account_id', $customer->id)
            ->where('type', 'credit')
            ->sum('voucher_details.amount');

            $customer->invoiceAmount = $invoiceAmountSale;
            $customer->paymentAmount = $paymentAmountSale;
    }


        return view('sales.reports.debtor_group', compact('customers', 'selectedDate'));
    }


    public function ageingreport(Request $request)
    {
        // Validate the input date
        $validated = $request->validate([
            'date' => 'required|date',
        ]);

        $selectedDate = Carbon::parse($request->date)->format('Y-m-d'); // Convert to Y-m-d format
        $companyId = session('company_id');

        // Retrieve customers
        $customers = ChartOfAccount::where('is_customer_vendor', 'customer')
            ->where('company_id', $companyId)
            ->get();

        // Define ageing buckets
        $ageingBuckets = [
            '0-30' => [0, 30],
            '31-45' => [31, 45],
            '46-60' => [46, 60],
            '61-75' => [61, 75],
            '76-90' => [76, 90],
            '91+' => [91, null], // Null indicates no upper limit
        ];

        foreach ($customers as $customer) {
            // Initialize bucket totals
            $customer->ageing = [
                '0-30' => 0,
                '31-45' => 0,
                '46-60' => 0,
                '61-75' => 0,
                '76-90' => 0,
                '91+' => 0,
            ];

            // Calculate the "Previous Year Balance"
            $startOfPreviousYear = Carbon::parse($selectedDate)->subYear()->startOfYear();
            $endOfPreviousYear = Carbon::parse($selectedDate)->subYear()->endOfYear();

            $previousYearBalance = SalesInvoiceItem::join('sales_invoices', 'sales_invoice_items.sales_invoice_id', '=', 'sales_invoices.id')
                ->where('sales_invoices.company_id', $companyId)
                ->where('sales_invoices.customer_id', $customer->id)
                ->whereBetween('sales_invoices.invoice_date', [$startOfPreviousYear, $endOfPreviousYear])
                ->sum('sales_invoice_items.amount_incl_tax');

            $customer->previousYearBalance = $previousYearBalance;

            // Retrieve all invoices for the customer up to the selected date
            $invoices = SalesInvoice::with('items')
                ->where('company_id', $companyId)
                ->where('customer_id', $customer->id)
                ->where('invoice_date', '<=', $selectedDate)
                ->get();

            foreach ($invoices as $invoice) {
                $invoiceAmount = $invoice->items->sum('amount_incl_tax');

                // Calculate the days since the invoice date
                $daysPastDue = Carbon::parse($invoice->invoice_date)->diffInDays(Carbon::parse($selectedDate), false);

                // Ignore future-due invoices
                if ($daysPastDue < 0) {
                    continue;
                }

                // Allocate the invoice amount to the appropriate ageing bucket
                foreach ($ageingBuckets as $bucket => [$minDays, $maxDays]) {
                    if ($daysPastDue >= $minDays && (is_null($maxDays) || $daysPastDue <= $maxDays)) {
                        $customer->ageing[$bucket] += $invoiceAmount;
                        break;
                    }
                }
            }

            // Calculate total payments made by the customer
            $totalPayments = VoucherDetail::whereHas('voucher', function ($query) use ($companyId, $selectedDate) {
                $query->where('company_id', $companyId)
                    ->where('vouchers.date', '<=', $selectedDate);
            })
            ->where('account_id', $customer->id)
            ->where('type', 'credit')
            ->sum('amount');

            // Subtract payments from the total in ageing buckets
            $totalDue = array_sum($customer->ageing);
            if ($totalDue > 0) {
                $remainingPayments = $totalPayments;

                foreach ($ageingBuckets as $bucket => $range) {
                    if ($remainingPayments <= 0) {
                        break;
                    }

                    $bucketAmount = $customer->ageing[$bucket];

                    if ($remainingPayments >= $bucketAmount) {
                        $customer->ageing[$bucket] = 0;
                        $remainingPayments -= $bucketAmount;
                    } else {
                        $customer->ageing[$bucket] -= $remainingPayments;
                        $remainingPayments = 0;
                    }
                }
            }
        }

        return view('sales.reports.ageing', compact('customers', 'selectedDate'));
    }





}
