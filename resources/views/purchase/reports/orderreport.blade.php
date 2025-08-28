<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ URL::asset('build/images/favicon.ico') }}">
    <title>Purchase Order Report | QuickERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            border:none !important;
            background-color:#fff !important;
            font-family: 'Roboto', sans-serif;
        }
      @page {
        size: A4 landscape;
        margin: 10mm;
      }

      @media print {
        body {
          width: 100%;
          margin: 0;
        }

        .invoice-container {
          width: 100%;
        }

        .no-print {
          display: none;
        }

        table {
          width: 100%;
          table-layout: fixed;
        }

        /*.group-total {
            page-break-before: always; /* Ensures a page break before each group */
        }*/
      }
    </style>
  </head>
  <body class="bg-gray-100">
    @php
        use App\Models\Company;
        $company = Company::find(session('company_id'));
    @endphp

    <div class="invoice-container max-w-full mx-auto bg-white p-6">
  <div class="flex items-center justify-between border-b pb-4">
    <!-- Company details and logo -->
    <div class="flex items-center space-x-4">
      <img src="{{ $company->avatar ? Storage::disk('spaces')->url($company->avatar) : asset('images/user-dummy-img.jpg') }}" alt="Company Logo" class="h-24 w-24 rounded-md">
      <div>
        <h1 class="text-2xl font-bold text-green-700 uppercase py-1">{{ $company->name }}</h1>
        <p class="text-sm text-gray-600 mb-1">{{ $company->address }}</p>
        <p class="text-sm text-gray-600 mb-1">Email: {{ $company->email }}</p>
        <p class="text-sm text-gray-600">Phone: {{ $company->phone }}</p>
      </div>
    </div>
    <div class="text-right">
      <h2 class="text-2xl font-bold uppercase mb-1 text-black">Purchase Orders Report</h2>
    </div>
  </div>

  <div class="mb-6">
    <div class="bg-gray-200 text-black text-left py-1 px-5 font-semibold text-l mb-0 uppercase group-total">
      Purchase Orders Report
    </div>

    <table class="min-w-full table-auto border-collapse border border-gray-300">
      <thead>
        <tr>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600 w-2">#</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Date</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">P.O #</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Vendor</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Item Name</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Details</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Inward Quantity</th>
          <th class="px-2 py-1 border-b text-left text-sm font-semibold text-gray-600">Balance</th>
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
          <td class="px-2 py-1 border-b text-sm">
            @if($order->vendor)
              {{ $order->vendor->name }}
            @else
              N/A
            @endif
          </td>
          <td class="px-2 py-1 border-b text-sm">{{ $item->product->item_name }}</td>
          <td class="px-2 py-1 border-b text-sm">{{ number_format($item->quantity) }}</td>
          <td class="px-2 py-1 border-b text-sm">{{ number_format($item->remaining_quantity) }}</td>
          <td class="px-2 py-1 border-b text-sm">{{ number_format($item->quantity - $item->remaining_quantity, 0) }}</td>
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

  <div class="mt-10 text-right no-print">
    <button onclick="window.print()" class="bg-blue-500 text-white px-4 py-2 rounded-md hover:bg-blue-600">Print</button>
    <button onclick="handleBackButton()" class="bg-gray-500 text-white px-4 py-2 rounded-md hover:bg-gray-600">Go Back</button>
  </div>
</div>

    <script>
      function handleBackButton() {
        if (window.history.length > 1) {
          window.history.back();
        } else {
          alert("No previous page in the history stack.");
        }
      }
    </script>
  </body>
</html>
