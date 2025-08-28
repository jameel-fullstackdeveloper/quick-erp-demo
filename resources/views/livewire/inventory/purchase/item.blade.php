<div>
    <div class="row">
        <div class="col">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title">Purchase Items</h4>
                    <button type="button" wire:click="create()" class="btn btn-success">Add New Item</button>
                </div>

                <div class="card-body">
                    @if (session()->has('message'))
                        <div class="alert alert-success">
                            {{ session('message') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if (session()->has('error'))
                                    <div class="alert alert-danger alert-dismissible fade show material-shadow" role="alert">
                                        <i class="ri-notification-off-line label-icon"></i>  {{ session('error') }}
                                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                    </div>
                    @endif


                    <div class="row mb-3">
                    <div class="col-md-2 d-flex align-items-center">
                        <select wire:model="itemsPerPage" class="form-select" style="width:100px;">
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="150">150</option>
                            <option value="200">200</option>
                        </select>
                    </div>

                    <div class="col-md-3 ms-auto">
                            <div class="search-box">
                                            <input type="text" class="form-control" placeholder="Search..." wire:model.live="searchTerm" />
                                            <i class="ri-search-line search-icon"></i>
                        </div>
                    </div>
                </div>


    <div class="table-responsive">

        <table class="table table-centered align-middle table-nowrap mb-0">
        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Product Name</th>
                                <th>Group</th>
                                <th>Price</th>
                                <th>Opening Stock</th>
                                <th>Can Sold</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                        @php $sno=1 ; @endphp
                            @foreach ($products as $product)
                                <tr>
                                    <td>{{ $sno}}</td>
                                    <td class="text-uppercase"><strong>{{ $product->item_name }}</strong></td>
                                    <td>
                                    <span class="badge bg-success-subtle text-success text-uppercase" style="margin-right:5px;">
                                        {{ $product->group ? $product->group->name : 'No Group' }}</span></td>
                                    <td>{{ $product->price }}</td>
                                    <td>{{ number_format($product->balance) }}</td>
                                    <td>
                                        @if($product->can_be_sold == 1)
                                            <span class="text-uppercase badge bg-info-subtle text-info"> Yes </span>
                                        @else
                                             <span class="text-uppercase badge bg-danger-subtle text-danger"> No </span>
                                        @endif
                                         </td>

                                    <td>

                                    <div class="hstack gap-3 flex-wrap">
                                    @can('inventory edit')
                                        <a wire:click="edit({{ $product->id }})" href="javascript:void(0);" class="link-success fs-15"><i class="ri-edit-2-line" style="font-size:18px;"></i></a>
                                    @endcan

                                @can('inventory delete')
                                    <a onclick="confirmDeletionProduct{{ $product->id }}({{ $product->id }})" href="javascript:void(0);" class="link-danger fs-15">
                                        <i class="ri-delete-bin-line" style="font-size:18px;"></i></a>
                                @endcan
                                            <div class="dropdown">
                                                                <a href="#" role="button" id="dropdownMenuLink1" data-bs-toggle="dropdown" aria-expanded="true" class="show">
                                                                    <i class="ri-more-2-fill text-dark"></i>
                                                                </a>

<ul class="dropdown-menu" aria-labelledby="dropdownMenuLink1" data-popper-placement="bottom-start" data-popper-escaped="" style="position: absolute; inset: 0px auto auto 0px; margin: 0px; transform: translate3d(-134.4px, 20.8px, 0px);">

<li><a class="dropdown-item" href="#">Created: {{ $product->userCreated->name }}, {{ $product->created_at->format('d-m-Y h: i A') }}</a></li>

@if($product->userUpdated != NULL)
<li><a class="dropdown-item" href="#">Updated: {{ $product->userUpdated->name }}, {{ $product->updated_at->format('d-m-Y h: i A') }}</a></li>
@endif
</ul>
                                            </div>
                                </div>
                                @can('inventory delete')
                                        <script>
                                                    function confirmDeletionProduct{{ $product->id }}(accountId) {
                                                        Swal.fire({
                                                        title: 'Are you sure?',
                                                        text: "You won't be able to revert this!",
                                                        icon: 'warning',
                                                        showCancelButton: true,
                                                        confirmButtonColor: '#3085d6',
                                                        cancelButtonColor: '#d33',
                                                        confirmButtonText: 'Yes, delete it!'
                                                        }).then((result) => {
                                                            if (result.isConfirmed) {
                                                            @this.confirmDeletion(accountId);
                                                            }
                                                        });
                                                    }
                                        </script>
                                @endcan
                                       <!-- <button wire:click="edit({{ $product->id }})" class="btn btn-primary">Edit</button>
                                        <button wire:click="deleteProduct({{ $product->id }})" class="btn btn-danger">Delete</button>-->
                                    </td>
                                </tr>


                                @php  $sno = $sno + 1; @endphp


                            @endforeach
                        </tbody>
                    </table>
                                                </div>

                    <div class="d-flex justify-content-between mt-3">
                        <div>Showing {{ $products->firstItem() }} to {{ $products->lastItem() }} of {{ $products->total() }} results</div>
                        <div>{{ $products->links() }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for Add/Edit Product -->
    <div wire:ignore.self class="modal fade" id="myModal_item" tabindex="-1" aria-labelledby="myModal_itemLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="myModal_itemLabel">{{ $isEditMode ? 'Edit Item' : 'Add Item' }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">


                    <form>
                        <div class="mb-3">
                            <label for="item_name">Item Name</label>
                            <input type="text" wire:model="item_name" class="form-control" id="item_name">
                            @error('item_name') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="group_id">Product Group</label>
                            <select wire:model="group_id" class="form-select">
                                <option value="">Select Group</option>
                                @foreach (App\Models\PurchaseItemGroup::all() as $group)
                                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                                @endforeach
                            </select>
                            @error('group_id') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="price">Price</label>
                            <input type="number" wire:model="price" class="form-control" id="price">
                            @error('price') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="price">Can be Sold</label>
                                <select wire:model="can_be_sold" class="form-select" id="can_be_sold">
                                        <option value="0"> No </option>
                                        <option value="1"> Yes </option>
                                </select>
                            @error('can_be_sold') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>

                        <div class="mb-3">
                            <label for="balance">Opening Stock</label>
                            <input type="number" wire:model="balance" class="form-control" id="balance">
                            @error('balance') <span class="text-danger">{{ $message }}</span> @enderror
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button wire:click="store()" class="btn btn-success">{{ $isEditMode ? 'Update' : 'Save' }}</button>
                </div>
            </div>
        </div>
    </div>
</div>

@script
<script>
    window.addEventListener('showModal_item', event => {
        var myModal_item = new bootstrap.Modal(document.getElementById('myModal_item'));
        myModal_item.show();
    });

    window.addEventListener('hideModal_item', event => {
        var myModal_item = bootstrap.Modal.getInstance(document.getElementById('myModal_item'));
        if (myModal_item) {
            myModal_item.hide();
        }
    });
</script>
@endscript
