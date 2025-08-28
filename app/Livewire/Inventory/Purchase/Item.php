<?php

namespace App\Livewire\Inventory\Purchase;

use Livewire\Component;
use App\Models\PurchaseItem;
use App\Models\PurchaseItemGroup;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

class Item extends Component
{
    use WithPagination;

    public $productId, $item_name, $group_id, $price, $balance, $financial_year_id, $status, $company_id;
    public $isEditMode = false;
    public $itemsPerPage = 50;
    public $searchTerm = '';
    public $can_be_sold = 0;


    protected $rules = [
        'item_name' => 'required|string|max:255',
        'group_id' => 'required',
        'price' => 'required|numeric|min:0',
        'balance' => 'required|numeric|min:0',
        'status' => 'nullable|integer',
    ];

    public function mount()
    {
        abort_if(!auth()->user()->can('inventory view'), 403);
    }

    public function create()
    {
        $this->resetValidation();
        $this->reset();
        $this->isEditMode = false;
        $this->dispatch('showModal_item');
    }

    public function edit($id)
    {
        $product = PurchaseItem::findOrFail($id);
        $this->productId = $product->id;
        $this->item_name = $product->item_name;
        $this->group_id = $product->group_id;
        $this->price = $product->price;
        $this->balance = $product->balance;
        $this->can_be_sold = $product->can_be_sold;
        $this->financial_year_id = $product->financial_year_id;
        $this->status = $product->status;
        $this->company_id = $product->company_id;

        $this->resetValidation();
        $this->isEditMode = true;
        $this->dispatch('showModal_item');
    }

    public function store()
    {
        $this->validate();

        PurchaseItem::updateOrCreate(
            ['id' => $this->productId],
            [
                'item_name' => $this->item_name,
                'group_id' => $this->group_id,
                'price' => $this->price,
                'balance' => $this->balance,
                'can_be_sold' => $this->can_be_sold,
                'financial_year_id' => $this->financial_year_id,
                'status' => $this->status,
                'company_id' => session('company_id'),
                'created_by' => Auth::id(),
            ]
        );

        session()->flash('message', $this->productId ? 'Item updated successfully.' : 'Item added successfully.');
        $this->dispatch('hideModal_item');
        $this->resetInputFields();
        $this->resetValidation();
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

        // Fetch purchase items filtered by company_id and search term
        $products = PurchaseItem::with('group')
            ->where('company_id', $companyId) // Filter by company_id
            ->where('item_name', 'like', $searchTerm) // Apply search filter
            ->paginate($this->itemsPerPage);

        return view('livewire.inventory.purchase.item', ['products' => $products]);
    }


    private function resetInputFields()
    {
        $this->productId = null;
        $this->item_name = '';
        $this->group_id = '';
        $this->quantity = '';
        $this->price = '';
        $this->balance = '';
        $this->financial_year_id = null;
        $this->status = null;
        $this->company_id = null;
        $this->isEditMode = false;
    }

    public function confirmDeletion($id)
    {
        // This method can be used to confirm and trigger the deletion
        $this->deleteProdcut($id);
    }


    public function deleteProdcut($id)
    {
        $product = PurchaseItem::findOrFail($id);

        $product->delete();

        session()->flash('message', 'Product deleted successfully.');
    }




}
