@extends('layouts.master')
@section('title')
    @lang('translation.dashboards')
@endsection

@section('css')
<style>
.card-titled {
    padding: 0px;
    margin: 0px;
    border-left: 0px;
    min-height: 0px;
    font-size: 13px !important;
    text-transform: uppercase;
    letter-spacing:1px;
}

.card-header {
    padding:10px !important;
}
.table td {
    border-right: 1px solid #ddd;
}
.table td:last-child {
    border-right: none;
}

</style>

@endsection

@section('content')


@php
    use App\Models\Company;
    $company = Company::find(session('company_id'));
@endphp


@if($company && $company->type=="Feed Mill")
    <livewire:dashboard />

    @if(auth()->user()->hasRole(['Administrator', 'Super Admin']))
    <div class="row">
            <div class="col-xl-6">
                <div class="card">
                <div class="card-header border-0 align-items-center d-flex">
                                        <h4 class="card-title mb-0 flex-grow-1 text-capitalize" style="border-left:none !important;">
                                        <i class="text-success  ri-shopping-cart-line fs-20"></i> Sales Metrics</h4>

                                        <div>
                                            <span class="text-muted fs-12 mt-1 d-none">Year of {{ date('Y') }}</span>

                                            <select name="year" class="form-select-sm mt-2" id="year-filter" style="padding:6px;">
                                                 <option value="2025" @if(request()->year == '2025')  selected @endif>2025</option>
                                                <option value="2024" @if(request()->year == '2024') selected @endif>2024</option>

                                                <!-- Add more years as needed -->
                                            </select>

                                            <!--<button type="button" class="btn btn-soft-secondary btn-sm material-shadow-none">
                                                ALL
                                            </button>
                                            <button type="button" class="btn btn-soft-secondary btn-sm material-shadow-none">
                                                1M
                                            </button>
                                            <button type="button" class="btn btn-soft-secondary btn-sm material-shadow-none">
                                                6M
                                            </button>
                                            <button type="button" class="btn btn-soft-primary btn-sm material-shadow-none">
                                                1Y
                                            </button>-->
                                        </div>
                                    </div>

                    <div class="card-body">
                            <div id="column_chart" class="apex-charts" dir="ltr"></div>

                    </div><!-- end card-body -->
                </div><!-- end card -->
            </div>
            <!-- end col -->

            <div class="col-xl-12">

            <div class="card">

                <div class="card-header border-0 align-items-center d-flex">
                                        <h4 class="card-title mb-0 flex-grow-1 text-capitalize" style="border-left:none !important;">
                                            <i class="text-info ri-truck-line fs-20"></i> Pending Trades</h4>
                </div>

                <div class="card-body">

                <div class="table-responsive">
                <table class="table table-centered align-middle table-nowrap mb-0">
      <thead class="table-light">
        <tr>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600 w-2">#</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Date</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">P.O #</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Vendor Name</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Item Name</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Trade</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Inward </th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Remaining</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Remarks</th>
        </tr>
      </thead>
      <tbody>
  @php
    $previousOrderNumber = null;
    $counter = 1; // Initialize counter
  @endphp

 @foreach($purchaseOrders as $order)
    @foreach($order->items as $item)
      @if( ($item->quantity - $item->remaining_quantity) > 0) <!-- Only show items with remaining quantity > 0 -->
        <tr>
          <td class="px-2 py-1 border-b text-sm">
            @if($order->order_number != $previousOrderNumber)
              {{ $counter++ }} <!-- Increment counter only when order number changes -->
            @else
              <!-- Do not display # for same P.O number -->
            @endif
          </td>
          <td class="px-2 py-1 border-b text-sm">
            {{ \Carbon\Carbon::parse($order->order_date)->format('d-m-Y') }}
          </td>
          <td class="px-2 py-1 border-b text-sm">{{ $order->order_number }}</td>
          <td class="px-2 py-1 border-b text-sm" style="word-wrap: break-word; white-space: normal;">
            @if($order->vendor)
              <span class="fw-medium text-uppercase">{{ $order->vendor->name }} </span>
            @else
              N/A
            @endif
          </td>
          <td class="px-2 py-1 border-b text-sm" style="word-wrap: break-word; white-space: normal;">
            <spna class="badge bg-primary-subtle text-primary">{{ $item->product->item_name }} </span> </td>
          <td class="px-2 py-1 border-b text-sm">{{ number_format($item->quantity) }} <span class="fs-10"> kgs</span> <br/>
                     <span class="text-success fw-medium fs-12 mb-0"> @ {{ $item->price }} </span></td>
          <td class="px-2 py-1 border-b text-sm">{{ number_format($item->remaining_quantity) }} <span class="fs-10"> kgs</span></td>
          <td class="px-2 py-1 border-b text-sm">{{ number_format($item->quantity - $item->remaining_quantity, 0) }} <span class="fs-10"> kgs</span></td>
          <td class="px-2 py-1 border-b text-sm">{{ $order->delivery_mode }}, {{ $order->comments }} </td>
        </tr>
        @php
          $previousOrderNumber = $order->order_number;
        @endphp
      @endif
    @endforeach
  @endforeach
</tbody>

    </table>
</div>

</div>
            </div>

            </div>

        </div>

    </div>
    </div>

    @endif


@endif
<?php //var_dump ($salesData) ?>

@endsection

@section('script')
<script src="{{ URL::asset('build/js/pages/modal.init.js') }}"></script>
<script src="{{ URL::asset('build/libs/apexcharts/apexcharts.min.js') }}"></script>
<script src="{{ URL::asset('build/js/app.js') }}"></script>

<script>

    document.addEventListener('DOMContentLoaded', function () {

        // Pass the sales and purchase data from the controller to JavaScript
        var salesData = @json($salesData);

        const salesData2024 = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 2671, 27938];

        var options = {
            chart: {
                height: 350,
                type: 'bar',
                toolbar: {
                    show: false, // Hide the toolbar, which removes the chart menu (three dots)
                },

            },
            series: [{
                name: 'Sales',
                data: salesData,
            }
            /*, {
                name: 'Purchases',
                data: purchaseData,
            }*/
                ],
            plotOptions: {
                bar: {
                    columnWidth: '60%',  // Decrease the bar width (default is 70%)
                    dataLabels: {
                        position: 'top', // top, center, bottom
                     },
                },

            },
            xaxis: {
                categories: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                /*title: {
                    text: 'Sales (Bags Sold)', // Caption for the x-axis
                    style: {
                        fontSize: '11px',
                        color: '#878a99', // Set caption color
                    },
                },*/
            },
            colors: ['#0ab39c', '#495057'], // Colors for Sales and Purchases

            dataLabels: {
                    enabled: true, // Enable the display of data labels on the bars
                    offsetY: -15,  // Position the label slightly above the bar
                    style: {
                        fontSize: '11px',
                        colors: ['#495057'] // Set text color to black
                    },
                    formatter: function(value) {
                            return value === 0 ? '' : value; // Hide 0 values
                    },
                },
        };

        var chart = new ApexCharts(document.querySelector("#column_chart"), options);
        chart.render();


        // Listen for year selection change
    document.getElementById("year-filter").addEventListener('change', function () {
        var selectedYear = this.value;

        // Update the sales data based on selected year
        if (selectedYear === '2023') {
            currentSalesData = salesData2023;
        } else if (selectedYear === '2024') {
            currentSalesData = salesData2024;
        } else if (selectedYear === '2025') {
            currentSalesData = salesData;
        }

        // Update the chart with the new sales data
        chart.updateOptions({
            series: [{
                name: 'Sales',
                data: currentSalesData,
            }],
        });
    });

    });
</script>


@endsection
