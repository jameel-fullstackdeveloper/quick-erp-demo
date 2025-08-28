<?php

namespace App\Http\Controllers;

use App\Models\SalesProduct;
use App\Models\PurchaseItem;
use App\Models\PurchaseBillItem;
use App\Models\PurchaseReturnItem;
use App\Model\ChartOfAccount;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\SalesReturn;
use App\Models\SalesReturnItem;
use App\Models\Production;
use App\Models\ProductionDetail;
use App\Models\StockMaterialAdjustment;
use App\Models\StockFinishedAdjustment;
use App\Models\SalesInvoiceItemMaterial;

use Illuminate\Http\Request;
use Carbon\Carbon;

class StockController extends Controller
{
    public function index()
    {

        $companyId = session('company_id');

         // Initialize an empty ledger when the page is first loaded
         $ledger = [];

        // Get the current month
        $firstDayOfMonth = Carbon::now()->startOfMonth()->format('Y-m-d');
        $lastDayOfMonth = Carbon::now()->endOfMonth()->format('Y-m-d');

        // Fetch all sales and purchase items
        //$salesItems = SalesProduct::all();
        $purchaseItems = PurchaseItem::where('company_id', $companyId)->get();

       /* $items = $salesItems->merge($purchaseItems)->map(function ($item) {
            // You can add a prefix to distinguish between sales and purchase items
            $item->name = isset($item->product_name) ? $item->product_name : $item->item_name;
            return $item;
        });*/

         // Sort items by name
         $items = $purchaseItems->sortBy('item_name');

        return view('stock.index', [
            'startDate' => $firstDayOfMonth,
            'endDate' => $lastDayOfMonth,
            'items' => $items,
            'ledger' => $ledger,
            'itemName' => 'Nil',
        ]);

    }

    public function stockreport() {

        //get the products raw material and so on

        $firstDate = Carbon::now()->startOfMonth()->format('Y-m-d');

        // Get today's date in Y-m-d format
        $lastDate = now()->format('Y-m-d');

        return view('stock.reports.index', compact('firstDate','lastDate'));

    }

    public function stockreportgeneral(Request $request)
    {
        // Validate the input date
        $validated = $request->validate([
            'lastdate' => 'required|date', // Ensures valid date format
        ]);

        $selectedDate = Carbon::parse($request->lastdate)->format('Y-m-d'); // Convert to Y-m-d format


        // Retrieve all items (purchase items)
        $purchaseItems = PurchaseItem::with('group')->get() ;

        // Initialize the ledger array
        $ledger = [];

        // Group items by their group name (e.g., Raw Material, Medicine, PP Bags)
        $groupedItems = $purchaseItems->groupBy(function ($item) {
            return $item->group ? $item->group->name : 'Uncategorized'; // Group by group name, default to 'Uncategorized'
        });

        // Iterate through each purchase item and calculate the balance
        foreach ($purchaseItems as $purchaseItem) {
            // Calculate the opening balance for each item using the filter method logic
            $openingBalance = $this->calculateBalanceBeforeDate($purchaseItem->id, $purchaseItem->balance, $selectedDate);


            // Get the total purchases and corresponding prices before the selected date
            $totalPurchasesAndPrices = $this->getPurchasesAndPricesBeforeDate($purchaseItem->id, $selectedDate);

                 // Get the total purchases and corresponding prices before the selected date
            $totalPurchasesReturns = $this->totalPurchasesReturns($purchaseItem->id, $selectedDate);




            // Calculate the average price based on the available stock
            $averagePrice = $this->calculateAveragePrice($totalPurchasesAndPrices, $openingBalance);


            // Add the opening balance entry to the ledger for each item
            $ledger[] = [
                'item_name' => $purchaseItem->item_name,
                'category' => $purchaseItem->group ? $purchaseItem->group->name : 'Uncategorized', // Category name
                'opening_balance' => $openingBalance -  $totalPurchasesReturns,
                'average_price' => $averagePrice,
                'current_balance' => $openingBalance -  $totalPurchasesReturns, // Initial current balance is the opening balance
            ];


            // Add the final balance for the item to the ledger
            $ledger[count($ledger) - 1]['current_balance'] = $openingBalance;

            //dd($ledger);
        }

        return view('stock.reports.stock_report_general', compact('ledger', 'groupedItems', 'selectedDate'));

    }

    // Method to get all purchases and prices before the start date
    private function getPurchasesAndPricesBeforeDate($productId, $startDate)
    {
        $purchses = PurchaseBillItem::where('product_id', $productId)
        ->join('purchase_bills', 'purchase_bills.id', '=', 'purchase_bill_items.purchase_bill_id')
        ->where('purchase_bills.bill_date', '<', $startDate)
        ->select('purchase_bill_items.net_quantity', 'purchase_bill_items.price') // Select both the quantity and price
        ->get();


        return $purchses;
    }

    private function totalPurchasesReturns($productId, $startDate)
    {
        return PurchaseReturnItem::where('product_id', $productId)
            ->join('pruchase_returns', 'pruchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->where('pruchase_returns.return_date', '<', $startDate)
            ->sum('purchase_return_items.return_quantity'); // Sum the return_quantity directly
    }

    // Method to calculate the average price based on total purchases and current stock
    private function calculateAveragePrice($purchasesAndPrices, $currentBalance)
    {
        $totalCost = 0;
        $totalQuantity = 0;

        foreach ($purchasesAndPrices as $purchase) {
            $totalCost += $purchase->net_quantity * $purchase->price;
            $totalQuantity += $purchase->net_quantity;
        }

        // If the total quantity is 0, avoid division by zero
        if ($totalQuantity == 0) {
            return 0;
        }

        // Calculate the average price based on the total cost and quantity
        return $totalCost / $totalQuantity;
    }

    public function stockreportfggeneral(Request $request)
    {
        // Validate the input date
        $validated = $request->validate([
            'firstdate' => 'required|date', // Ensures valid date format
            'lastdate' => 'required|date', // Ensures valid date format
        ]);

        // Parse the selected date and the previous day

        $firstDate = Carbon::parse($request->firstdate)->format('Y-m-d'); // Get the previous day (06/01/2025)
        $lastDate = Carbon::parse($request->lastdate)->format('Y-m-d'); // Convert to Y-m-d format

        // Fetch the selected finished goods items (sales products)
        $salesItems = SalesProduct::all();

        // Initialize the ledger array
        $ledger = [];

        // Group items by their group name (e.g., Raw Material, Medicine, PP Bags)
        $groupedItems = $salesItems->groupBy(function ($item) {
            return $item->group ? $item->group->name : 'Uncategorized'; // Group by group name, default to 'Uncategorized'
        });

        // Iterate through each sales item and calculate the opening balance, production, and sales
        foreach ($salesItems as $purchaseItem) {
            // Get the opening balance as of the previous day (06/01/2025)
            $openingBalance = $this->getClosingBalanceForDate($purchaseItem->id, $firstDate);

            // Get the production quantity for the selected date (07/01/2025)
            $productionBags = $this->getProductionQuantityOnDate($purchaseItem->id, $firstDate, $lastDate);

            // Get the sales quantity for the selected date (07/01/2025)
            $saleBags = $this->getSaleQuantityOnDate($purchaseItem->id, $firstDate, $lastDate);

            // Calculate the average price for the product
            $averagePrice = $purchaseItem->price;

            // Calculate the current balance
            $currentBalance = $openingBalance + $productionBags - $saleBags;

            // Add the opening balance entry to the ledger for each item
            $ledger[] = [
                'product_name' => $purchaseItem->product_name,
                'category' => $purchaseItem->group ? $purchaseItem->group->name : 'Uncategorized', // Category name
                'opening_balance' => $openingBalance,
                'production_bags' => $productionBags,
                'sale_bags' => $saleBags,
                'average_price' => $averagePrice,
                'current_balance' => $currentBalance, // Update current balance based on production and sales
            ];
        }

        return view('stock.reports.stock_report_fg_general', compact('ledger', 'groupedItems', 'firstDate' , 'lastDate'));
    }


    // Method to get the closing balance up to the first date (inclusive)
    private function getClosingBalanceForDate($productId, $firstDate)
    {

        // Fetch the opening balance for the product (assuming it's stored in the PurchaseItem model)
        $purchaseItem = SalesProduct::find($productId);
        $openingBalance = $purchaseItem ? $purchaseItem->balance : 0; // Default to 0 if balance is not set


        // Get all relevant purchases, returns, and consumptions before the start date
        $purchasesBefore = Production::where('product_id', $productId)
        ->where('production_date', '<', $firstDate)
        ->sum('actual_produced');



        $returnsBefore = SalesReturnItem::where('product_id', $productId)
            ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
            ->where('sales_returns.return_date', '<', $firstDate)
            ->sum('sales_return_items.return_quantity'); // Sum up the return quantity before the start date



        $consumptionBefore = SalesInvoiceItem::where('product_id', $productId)
            ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_items.sales_invoice_id')
            ->where('sales_invoices.invoice_date', '<', $firstDate)
            ->sum('sales_invoice_items.quantity'); // Sum up the net quantity of purchases before the start date // Sum up the consumed quantity before the start date

       // dd($consumptionBefore);

         // Calculate the closing balance as of the first date
        return $openingBalance + $purchasesBefore - $returnsBefore - $consumptionBefore;

    }


    // Method to get the production quantity on the selected date (07/01/2025)
    private function getProductionQuantityOnDate($productId, $firstdate, $lastdate)
    {

        $excess_bags = StockFinishedAdjustment::where('material_id',  $productId)
        ->whereBetween('adj_date', [$firstdate, $lastdate])
        ->where('exccess', '>', 0)
        ->sum('exccess'); // Sum up the consumed quantity before the start date

        $production_bags = Production::where('product_id', $productId)
        ->whereBetween('production_date', [$firstdate, $lastdate])
        ->sum('actual_produced');

        return $production_bags + $excess_bags; // Get the production quantity on the selected date
    }

    // Method to get the sales quantity on the selected date (07/01/2025)
    private function getSaleQuantityOnDate($productId,  $firstdate, $lastdate)
    {

        $shortage_bags = StockFinishedAdjustment::where('material_id',  $productId)
        ->whereBetween('adj_date', [$firstdate, $lastdate])
        ->where('shortage', '>', 0)
        ->sum('shortage'); // Sum up the consumed quantity before the start date

        $sale_bags = SalesInvoiceItem::where('product_id', $productId)
        ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_items.sales_invoice_id')
        ->whereBetween('sales_invoices.invoice_date', [$firstdate, $lastdate])
        ->sum('sales_invoice_items.quantity'); // Get the sales quantity on the selected date

        return $shortage_bags + $sale_bags;
    }

     // Method to calculate balance before the start date
     private function calculateBalanceBeforeDateFinishedGoods($productId, $opbal,$startDate)
     {
         // Get all relevant purchases, returns, and consumptions before the start date
         $purchasesBefore = Production::where('product_id', $productId)
             ->where('production_date', '<', $startDate)
             ->sum('actual_produced');

         $returnsBefore = SalesReturnItem::where('product_id', $productId)
             ->join('sales_returns', 'sales_returns.id', '=', 'sales_return_items.sales_return_id')
             ->where('sales_returns.return_date', '<', $startDate)
             ->sum('sales_return_items.return_quantity'); // Sum up the return quantity before the start date

         $consumptionBefore = SalesInvoiceItem::where('product_id', $productId)
             ->join('sales_invoices', 'sales_invoices.id', '=', 'sales_invoice_items.sales_invoice_id')
             ->where('sales_invoices.invoice_date', '<', $startDate)
             ->sum('sales_invoice_items.quantity'); // Sum up the net quantity of purchases before the start date // Sum up the consumed quantity before the start date

         // Calculate the balance before the start date
         return $opbal + $purchasesBefore + $returnsBefore - $consumptionBefore;
     }

    public function filter(Request $request)
    {
        // Validate inputs
        $validated = $request->validate([
            'startDate' => 'required|date|before_or_equal:endDate',
            'endDate' => 'required|date|after_or_equal:startDate',
            'accountId' => 'required|exists:purchase_items,id', // Ensure the purchase item exists
        ]);

        // Fetch the selected purchase item
        $purchaseItem = PurchaseItem::findOrFail($validated['accountId']);

        // Initialize the ledger array
        $ledger = [];

         // If purchaseItem is found, get the item_name
        $itemName = $purchaseItem ? $purchaseItem->item_name : 'Item Not Found';


        // Get the balance up to the start date to calculate the opening balance
        $openingBalance = $this->calculateBalanceBeforeDate($purchaseItem->id, $purchaseItem->balance, $validated['startDate']);

        // Add the opening balance entry to the ledger for the start date
        $ledger[] = [
            'date' => $validated['startDate'],
            'description' => 'Opening Balance',
            'stock_in' => 0,
            'stock_out' => 0,
            'balance' => $openingBalance,
        ];

        // Initialize the current balance with the calculated opening balance
        $currentBalance = $openingBalance;

        // Fetch and process purchases within the selected date range
        $purchases = PurchaseBillItem::where('product_id', $purchaseItem->id)
            ->join('purchase_bills', 'purchase_bills.id', '=', 'purchase_bill_items.purchase_bill_id')
            ->whereBetween('purchase_bills.bill_date', [$validated['startDate'], $validated['endDate']])
            ->select('purchase_bill_items.*', 'purchase_bills.bill_date', 'purchase_bills.bill_number') // Explicitly select the required fields
            ->get();

        foreach ($purchases as $purchase) {
            $currentBalance += $purchase->net_quantity; // Add purchase quantity to the balance
            $ledger[] = [
                'date' => $purchase->bill_date,
                'description' => $purchase->bill_number,
                'stock_in' => $purchase->net_quantity,
                'stock_out' => 0,
                'balance' => $currentBalance,
            ];
        }

        // Fetch and process purchase returns within the selected date range
        $returns = PurchaseReturnItem::where('product_id', $purchaseItem->id)
            ->join('pruchase_returns', 'pruchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->whereBetween('pruchase_returns.return_date', [$validated['startDate'], $validated['endDate']])
            ->select('pruchase_returns.*', 'purchase_return_items.return_quantity')
            ->get();

        foreach ($returns as $return) {
            $currentBalance -= $return->return_quantity; // Add return quantity to the balance
            $ledger[] = [
                'date' =>  \Carbon\Carbon::parse($return->return_date)->format('d-m-Y'),
                'description' => 'Purchase Return',
                'stock_in' => 0,
                'stock_out' => $return->return_quantity,
                'balance' => $currentBalance,
            ];
        }

        // Fetch and process consumption data within the selected date range
        $consumption = ProductionDetail::where('raw_material_id', $purchaseItem->id)
            ->join('productions', 'productions.id', '=', 'production_details.production_id')
            ->whereBetween('productions.production_date', [$validated['startDate'], $validated['endDate']])
            ->select('productions.*', 'production_details.quantity_used')
            ->get();

        foreach ($consumption as $consume) {
            $currentBalance -= $consume->quantity_used; // Subtract consumed quantity from the balance
            $ledger[] = [
                'date' => \Carbon\Carbon::parse($consume->production_date)->format('d-m-Y'),
                'description' => 'Consumption ID #' . $consume->id ,
                'stock_in' => 0,
                'stock_out' => $consume->quantity_used,
                'balance' => $currentBalance,
            ];
        }

          // Shortage and Access
          $shortages = StockMaterialAdjustment::where('material_id',  $purchaseItem->id)
          ->whereBetween('adj_date', [$validated['startDate'], $validated['endDate']])
          ->where('shortage', '>', 0)
          ->get(); // Sum up the consumed quantity before the start date

          foreach ($shortages as $shortage) {
            $currentBalance -= $shortage->shortage; // Subtract consumed quantity from the balance
            $ledger[] = [
                'date' => \Carbon\Carbon::parse($shortage->adj_date)->format('d-m-Y'),
                'description' => 'Stock Shortage : Adjustment ID # ' . $shortage->id ,
                'stock_in' => 0,
                'stock_out' => $shortage->shortage,
                'balance' => $currentBalance,
            ];
        }

        // Shortage and Access
        $excesses = StockMaterialAdjustment::where('material_id',  $purchaseItem->id)
        ->whereBetween('adj_date', [$validated['startDate'], $validated['endDate']])
        ->where('exccess', '>', 0)
        ->get(); // Sum up the consumed quantity before the start date

        foreach ($excesses as $excesse) {
            $currentBalance += $excesse->exccess; // Subtract consumed quantity from the balance
            $ledger[] = [
                'date' => \Carbon\Carbon::parse($excesse->adj_date)->format('d-m-Y'),
                'description' => 'Stock Exccess : Adjustment ID # ' . $excesse->id ,
                'stock_in' => $excesse->exccess,
                'stock_out' => 0,
                'balance' => $currentBalance,
            ];
         }

         // Sale of Material
        $materailinvoices = SalesInvoiceItemMaterial::where('product_id',  $purchaseItem->id)
        ->join('sales_invoice_materials', 'sales_invoice_materials.id', '=', 'sales_invoice_item_materials.sales_invoice_id')
        ->whereBetween('sales_invoice_materials.invoice_date', [$validated['startDate'], $validated['endDate']])
        ->get(); // Sum up the consumed quantity before the start date

        ///dd( $materailinvoices);

        foreach ($materailinvoices as $materailinvoice) {
            $currentBalance -= $materailinvoice->quantity; // Subtract consumed quantity from the balance
            $ledger[] = [
                'date' => \Carbon\Carbon::parse($materailinvoice->invoice_date)->format('d-m-Y'),
                'description' => 'Sales (Raw Material) Invoice ID # ' . $materailinvoice->sales_invoice_id ,
                'stock_in' => 0,
                'stock_out' => $materailinvoice->quantity,
                'balance' => $currentBalance,
            ];
         }


        // Sort the ledger by date to ensure chronological order
        usort($ledger, function ($a, $b) {
            return strtotime($a['date']) - strtotime($b['date']);
        });

        // Recalculate the balance for each entry after sorting
        $currentBalance = $openingBalance; // Start with the opening balance again
        foreach ($ledger as $index => $entry) {
            $currentBalance += $entry['stock_in'] - $entry['stock_out'];
            $ledger[$index]['balance'] = $currentBalance;
        }

        // Fetch all sales and purchase items
        $purchaseItems = PurchaseItem::all();



        // Sort items by name
        $items = $purchaseItems->sortBy('name');

        return view('stock.index', [
            'startDate' => $validated['startDate'],
            'endDate' => $validated['endDate'],
            'ledger' => $ledger,
            'items' => $items,
            'itemName' => $itemName,
        ]);
    }

    // Method to calculate balance before the start date
    private function calculateBalanceBeforeDate($productId, $opbal,$startDate)
    {
        // Get all relevant purchases, returns, and consumptions before the start date
        $purchasesBefore = PurchaseBillItem::where('product_id', $productId)
            ->join('purchase_bills', 'purchase_bills.id', '=', 'purchase_bill_items.purchase_bill_id')
            ->where('purchase_bills.bill_date', '<', $startDate)
            ->sum('purchase_bill_items.net_quantity'); // Sum up the net quantity of purchases before the start date

        $returnsBefore = PurchaseReturnItem::where('product_id', $productId)
            ->join('pruchase_returns', 'pruchase_returns.id', '=', 'purchase_return_items.purchase_return_id')
            ->where('pruchase_returns.return_date', '<', $startDate)
            ->sum('purchase_return_items.return_quantity'); // Sum up the return quantity before the start date

        $consumptionBefore = ProductionDetail::where('raw_material_id', $productId)
            ->join('productions', 'productions.id', '=', 'production_details.production_id')
            ->where('productions.production_date', '<', $startDate)
            ->sum('production_details.quantity_used'); // Sum up the consumed quantity before the start date

        // Shortage and Access
        $shortage = StockMaterialAdjustment::where('material_id', $productId)
            ->where('adj_date', '<', $startDate)
            ->sum('shortage'); // Sum up the consumed quantity before the start date

            // Shortage and Access
        $excess = StockMaterialAdjustment::where('material_id', $productId)
        ->where('adj_date', '<', $startDate)
        ->sum('exccess'); // Sum up the consumed quantity before the start date

        $materailinvoices = SalesInvoiceItemMaterial::where('product_id',  $productId)
        ->join('sales_invoice_materials', 'sales_invoice_materials.id', '=', 'sales_invoice_item_materials.sales_invoice_id')
        ->where('sales_invoice_materials.invoice_date', '<',  $startDate)
        ->sum('quantity'); // Sum up the consumed quantity before the start date


        // Calculate the balance before the start date
        return $opbal + $purchasesBefore  + $excess - $consumptionBefore - $shortage - $materailinvoices - $returnsBefore;
    }

    public function stockadjustments(Request $request) {

        return view('inventory.adjustments.index');
    }



}
