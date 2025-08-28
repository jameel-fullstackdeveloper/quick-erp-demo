<?php

namespace App\Livewire\Costcenter;

use Livewire\Component;
use App\Models\Company;
use App\Models\Costcenter;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

class CostcenterManager extends Component
{
    use WithPagination, WithFileUploads;

    public $companyId;
    public $segment_id;
    public $name;
    public $abv;
    public $address;
    public $description;
    public $opening_date;
    public $closing_date;
    public $status;
    public $created_by;
    public $updated_by;
    public $isEditMode = false;
    public $itemsPerPage = 10;
    public $searchTerm = '';
    public $filtersegmentId = 0;

    protected $rules = [
        'segment_id' => 'required|string',
        'name' => 'required|string|max:255',
        'description' => 'required|string|max:250',
    ];

    public function mount()
    {
        abort_if(!auth()->user()->hasRole('Administrator') && !auth()->user()->hasRole('Super Admin'), 403);
    }

    public function create()
    {
        $this->resetFields();
        $this->isEditMode = false;
        $this->dispatch('showModal');
    }

    public function edit($id)
    {
        $company = Costcenter::findOrFail($id);
        $this->companyId = $company->id;
        $this->name = $company->name;
        $this->abv = $company->abv;
        $this->address = $company->address;
        $this->opening_date = $company->opening_date;
        $this->closing_date = $company->closing_date;
        $this->status = $company->status;
        $this->description = $company->description;
        $this->segment_id = $company->segment_id;
        $this->isEditMode = true;
        $this->dispatch('showModal');
    }

    public function store()
    {
        // Validation
        $this->validate([
            'segment_id' => 'required',
            'name' => 'required|string|max:255',
            'abv' => 'required|string|max:5',
            'description' => 'string|max:200',
            'address' => 'string|max:200',
            'opening_date' => 'date',
            'closing_date' => 'date',
            'status' => 'required',
         ]);


        // Create or update company
        Costcenter::updateOrCreate(
            ['id' => $this->companyId],
            [
                'segment_id' => $this->segment_id,
                'name' => $this->name,
                'description' => $this->description,
                'abv' => $this->abv,
                'address' => $this->address,
                'opening_date' => $this->opening_date,
                'closing_date' => $this->closing_date,
                'status' => $this->status,
                'created_by' => $this->isEditMode ? Costcenter::find($this->companyId)->created_by : Auth::id(),
                'updated_by' => Auth::id(),
            ]
        );

        // Reset fields
        $this->resetFields();

        // Flash success message and close modal
        session()->flash('message', $this->companyId ? 'Cost Center updated successfully.' : 'Cost Center added successfully.');
        $this->dispatch('hideModal');
    }


    public function confirmDeletion($id)
    {
        $this->deleteCompany($id);
    }

    public function deleteCompany($id)
    {
        Costcenter::findOrFail($id)->delete();
        session()->flash('message', 'Cost Center deleted successfully.');
    }

    public function render()
    {

        $searchTerm = '%' . $this->searchTerm . '%';
        /*$companies = Costcenter::where('name', 'like', $searchTerm)
            ->orWhere('description', 'like', $searchTerm)
            ->paginate($this->itemsPerPage);*/

        if($this->filtersegmentId == 0) {
            $companies= CostCenter::with('company') // Eager load the related company
            ->where('name', 'like', $searchTerm)
            ->orWhere('description', 'like', $searchTerm)
            ->paginate($this->itemsPerPage);
        }

        else {
            $companies = CostCenter::with('company') // Eager load the related company
            ->where('segment_id', '=', session('company_id'))
            ->where(function ($query) use ($searchTerm) {
                $query->where('name', 'like', $searchTerm)
                    ->orWhere('description', 'like', $searchTerm);
            })
            ->paginate($this->itemsPerPage);

            $this->segment_id = session('company_id');
        }

        $segment = Company::where('id', '=', session('company_id'))->first();

        return view('livewire.costcenter.costcenter-manager ', ['companies' => $companies, 'segment' => $segment]);
    }

    private function resetFields()
    {
        $this->companyId = null;
        $this->name = '';
        $this->description = '';
        $this->abv = '';
        $this->segment_id = null;
        $this->opening_date = '';
        $this->closing_date = '';
        $this->status = '';
    }
}
