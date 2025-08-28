<?php

namespace App\Livewire\Inventory\Sales;

use Livewire\Component;
use App\Models\SalesProduct;
use App\Models\SalesProductGroup;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

class Product extends Component
{
    use WithPagination;

    public $productId, $product_name, $group_id, $quantity, $price, $balance, $financial_year_id, $status, $company_id;
    public $isEditMode = false;
    public $itemsPerPage = 50;
    public $searchTerm = '';

    protected $rules = [
        'product_name' => 'required|string|max:255',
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
        $this->reset();
        $this->isEditMode = false;
        $this->dispatch('showModal_product');
    }

    public function edit($id)
    {
        $product = SalesProduct::findOrFail($id);
        $this->productId = $product->id;
        $this->product_name = $product->product_name;
        $this->group_id = $product->group_id;
        $this->price = $product->price;
        $this->balance = $product->balance;
        $this->financial_year_id = $product->financial_year_id;
        $this->status = $product->status;
        $this->company_id = $product->company_id;

        $this->resetValidation();
        $this->isEditMode = true;
        $this->dispatch('showModal_product');
    }

    public function store()
    {
        $this->validate();

        SalesProduct::updateOrCreate(
            ['id' => $this->productId],
            [
                'product_name' => $this->product_name,
                'group_id' => $this->group_id,
                'price' => $this->price,
                'balance' => $this->balance,
                'financial_year_id' => $this->financial_year_id,
                'status' => $this->status,
                'company_id' => session('company_id'),
                'created_by' => Auth::id(),
            ]
        );

        session()->flash('message', $this->productId ? 'Product updated successfully.' : 'Product added successfully.');
        $this->dispatch('hideModal_product');
        $this->resetInputFields();
        $this->resetValidation();
    }


    public function deleteProduct($id)
    {
        $product = SalesProduct::findOrFail($id);
        $product->delete();

        session()->flash('message', 'Product deleted successfully.');
    }

    public function render()
    {
        $companyId = session('company_id'); // Retrieve the company_id from the session
        $searchTerm = '%' . $this->searchTerm . '%';

        // Fetch products filtered by company_id and search term
        $products = SalesProduct::with('group')
            ->where('company_id', $companyId) // Filter by company_id
            ->where('product_name', 'like', $searchTerm) // Apply search filter
            ->paginate($this->itemsPerPage);

        return view('livewire.inventory.sales.product', ['products' => $products]);
    }


    private function resetInputFields()
    {
        $this->productId = null;
        $this->product_name = '';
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
        $product = SalesProduct::findOrFail($id);

        $product->delete();

        session()->flash('message', 'Product deleted successfully.');
    }




}
