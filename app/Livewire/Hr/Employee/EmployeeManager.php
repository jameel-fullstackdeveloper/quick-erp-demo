<?php

namespace App\Livewire\Hr\Employee;


use Livewire\Component;
use App\Models\CustomerDetail;
use App\Models\ChartOfAccount;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class EmployeeManager extends Component
{
    use WithPagination, WithFileUploads ;

    public $customerId;
    public $account_name;
    public $group_id;
    public $balance=0;
    public $cnic;
    public $address;
    public $phone;
    public $email;
    public $avatar;

    public $isEditMode = false;
    public $itemsPerPage = 50;
    public $searchTerm = '';
    public $selectedCategory = null; // Show all accounts by default

    public $drcr='Dr.';

    public $isSubmitting = false;


    protected $rules = [
        'account_name' => 'required|string|max:255',
        'balance' => 'required|numeric|min:0', // Ensure balance is not negative
        'email' => 'nullable|email',
        'phone' => 'nullable|string',
        'address' => 'nullable|string',
        'cnic' => 'nullable|string',
        'avatar' => 'nullable|image|max:1024',
        'drcr' => 'nullable|string',
    ];


    public function mount()
    {
         abort_if(!auth()->user()->can('customers view'), 403);
    }

    public function render()
    {
        $searchTerm = '%' . $this->searchTerm . '%';
        $companyId = session('company_id');

        // Query customers and their ChartOfAccount relationships only if the account is for a customer
        $customers = CustomerDetail::whereHas('coaTitle', function($query) use ($companyId) {
                $query->where('is_customer_vendor', 'employee') // Only fetch records where it's marked as a customer
                    ->where('company_id', $companyId); // Ensure it's for the correct company
            })
            ->with(['coaTitle' => function($query) use ($companyId) {
                $query->where('is_customer_vendor', 'employee')
                    ->where('company_id', $companyId); // Ensure it's for the correct company
            }])
            ->where(function($query) use ($searchTerm, $companyId) {
                $query->whereHas('coaTitle', function($query) use ($searchTerm, $companyId) {
                    $query->where('name', 'like', $searchTerm)
                        ->where('company_id', $companyId); // Search within ChartOfAccount's name
                })
                ->orWhere('strn', 'like', $searchTerm)
                ->orWhere('ntn', 'like', $searchTerm);
            })
            ->paginate($this->itemsPerPage);

        return view('livewire.hr.employee.employee-manager', ['customers' => $customers]);
    }

    public function create()
    {
        $this->reset();
        $this->isEditMode = false;
        $this->dispatch('showModal_customer');
    }

    public function store()
    {
        $this->isSubmitting = true; // Disable the button

        $this->validate();
        // Find the ChartOfAccount if updating, otherwise null
        $existingAccountId = $this->customerId ? CustomerDetail::find($this->customerId)->account_id : null;


        // Create or update the ChartOfAccount record
        $chartOfAccount = ChartOfAccount::updateOrCreate(
            ['id' => $this->customerId ? CustomerDetail::find($this->customerId)->account_id : null],
            [
                'name' => $this->account_name,
                'group_id' => 39,
                'balance' => $this->balance,
                'is_customer_vendor' => 'employee',
                'company_id' => session('company_id'),
                'drcr' => $this->drcr,
                'created_by' => $existingAccountId ? ChartOfAccount::find($existingAccountId)->created_by : Auth::id(), // Keep created_by if updating
                'updated_by' => $existingAccountId ? Auth::id() : null, // Set updated_by if updating

            ]
        );

        // Create or update the CustomerDetail record
        CustomerDetail::updateOrCreate(
            ['id' => $this->customerId],
            [
                'account_id' => $chartOfAccount->id,
                'cnic' => $this->cnic,
                'address' => $this->address,
                'phone' => $this->phone,
                'email' => $this->email,
                'created_by' => $this->customerId ? CustomerDetail::find($this->customerId)->created_by : Auth::id(), // Only set created_by for new records
                'updated_by' => $this->customerId ? Auth::id() : null, // Set updated_by only for updates

            ]
        );

        $this->resetInputFields();
        $this->resetValidation();

        $this->isSubmitting = false;

        session()->flash('message', $this->customerId ? 'Employee updated successfully.' : 'Farm added successfully.');
        $this->dispatch('hideModal_customer');
    }

    public function confirmDeletion($empid)
    {
        // This method can be used to confirm and trigger the deletion
        $this->dispatch('swal:confirm-deletion-farm', empid: $empid);
    }

    public function deleteEmployee($id)
    {
        DB::transaction(function () use ($id) {
            // Find the customer
            $customer = CustomerDetail::findOrFail($id);

            // Check if the customer has related voucher details by querying the `voucher_details` table
            $voucherExists = DB::table('voucher_details')
                ->where('account_id', $customer->account_id)
                ->exists();

            if ($voucherExists) {
                session()->flash('error', 'Employee cannot be deleted because they have associated records.');
                return;
            }

            // Delete the customer's avatar from storage if it exists
            if ($customer->avatar) {
                \Storage::disk('spaces')->delete($customer->avatar);
            }

            // Delete the customer
            $customer->delete();

            // Also delete the related ChartOfAccount record if needed
            ChartOfAccount::where('id', $customer->account_id)->delete();

            session()->flash('message', 'Employee deleted successfully.');
        }, 5);
    }

    private function resetInputFields()
    {
        $this->name = '';
        $this->email = '';
        $this->phone = '';
        $this->address = '';
        $this->cnic = '';
        $this->financial_year_id = null;
        $this->company_id = null;
        $this->account_id = '';
        $this->isEditing = false;
    }

    public function edit($id)
        {

        $customer = CustomerDetail::with('coaTitle')->findOrFail($id);
        $this->customerId = $customer->id;
        $this->account_name = $customer->coaTitle->name ?? '';
        $this->group_id = $customer->coaTitle->group_id ?? '';
        $this->balance = $customer->coaTitle->balance ?? 0;
        $this->drcr = $customer->coaTitle->drcr ?? 'Dr.';
        $this->cnic = $customer->cnic;
        $this->address = $customer->address;
        $this->phone = $customer->phone;
        $this->email = $customer->email;

        // Do not assign avatar here, it will be handled if a new file is uploaded
        $this->avatar = null;

        $this->resetValidation();
        $this->isEditMode = true;
        $this->dispatch('showModal_customer');
    }




}
