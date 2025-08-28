<?php

namespace App\Livewire\Production;

use Livewire\Component;
use App\Models\Production;
use App\Models\SalesProduct;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class Consumption extends Component
{
    use WithPagination;

    public $itemsPerPage = 50;
    public $startDate, $endDate;
    public $searchTerm = '';
    public $product_id;


    public function mount()
    {
        abort_if(!auth()->user()->can('inventory view'), 403);
        $this->startDate = Carbon::now()->firstOfMonth()->startOfDay()->format('Y-m-d');
        $this->endDate = Carbon::now()->endOfMonth()->format('Y-m-d');
    }



    public function deleteProduct($id)
    {
        $product = PurchaseItem::findOrFail($id);
        $product->delete();

        session()->flash('message', 'Item deleted successfully.');
    }

    public function render()
    {
        $companyId = session('company_id'); // Retrieve the company_id from the session
        $searchTerm = '%' . $this->searchTerm . '%';

        $finished_Products = SalesProduct::where('company_id', $companyId)->get(); // Fetch finished products with company_id = 1

        $startDate = \Carbon\Carbon::parse($this->startDate)->toDateString();
        $endDate = \Carbon\Carbon::parse($this->endDate)->toDateString();

        $products = Production::where('company_id', $companyId)
            ->where('comments', 'like', $searchTerm)
            ->whereBetween('production_date', [$startDate, $endDate])
            ->when($this->product_id, function ($query) {
                return $query->where('product_id', $this->product_id);
            })
            ->orderBy('id', 'desc') // Order by 'id' in descending order
            ->paginate($this->itemsPerPage);



          // Calculate the sum of each column
        $totalBatchExecuted = $products->sum('lots');
        $totalExpectedBags = $products->sum('defaultbags_perlot');
        $totalShortageBags = $products->sum('short_perlot');
        $totalExcessBags = $products->sum('excess_perlot');
        $totalActualProduction = $products->sum('actual_produced');

        return view('livewire.production.consumption', [
            'productions' => $products,
            'finished_Products' => $finished_Products,
            'totalBatchExecuted' => $totalBatchExecuted,
            'totalExpectedBags' => $totalExpectedBags,
            'totalShortageBags' => $totalShortageBags,
            'totalExcessBags' => $totalExcessBags,
            'totalActualProduction' => $totalActualProduction
        ]);
    }


    public function confirmDeletion($id)
    {
        $this->dispatch('swal:confirm-deletion', voucherId: $id);
    }


    public function deleteProdcut($id)
    {

         // Find the production record
        $production = Production::findOrFail($id);

        // Delete related production details (assuming the relationship is defined in the 'details' method)
        $production->details()->delete();

        // Delete related production bags (assuming a relationship is defined in the 'bags' method)
        $production->bags()->delete();

        // Delete the production record itself
        $production->delete();

        session()->flash('message', 'Product deleted successfully.');
    }




}
