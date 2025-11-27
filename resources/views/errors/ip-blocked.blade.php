<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Denied | QuickERP</title>
    <link rel="shortcut icon" href="http://sfpro.quickerp.net/build/images/favicon.ico">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body class="bg-gray-100 min-h-screen flex flex-col items-center p-4">

<!-- Header Section -->
<header class="w-full bg-white shadow-md p-4">
    <div class="flex justify-between items-center">
        <div class="flex items-center space-x-2 font-bold text-xl">
            <img src="{{ asset('images/logo-sm-1.png') }}" alt="logo" class="w-12 h-auto sm:w-10 md:w-10" />
        </div>
        <div class="flex-1 text-center font-bold text-xl">
            QuickERP
        </div>
        <nav class="flex space-x-6"></nav>
    </div>
</header>

<!-- Main Content Section -->
<div class="bg-white shadow-md rounded-lg w-full max-w-md sm:max-w-lg p-6 mt-4">
    <div class="text-center">
        <div class="mb-4">
            <i class="fas fa-ban text-red-500 text-6xl"></i>
        </div>
        <h1 class="text-2xl font-bold text-red-600 mb-4">Access Denied</h1>
        <p class="text-gray-700 mb-4">Your IP is not allowed to access this application.</p>

        <div class="bg-gray-100 rounded-lg p-4 mb-6">
            <p class="text-sm text-gray-600 mb-1">Your IP Address:</p>
            <p class="text-lg font-mono font-bold text-gray-800">{{ $ip }}</p>
        </div>

        <div class="border-t pt-4">
            <p class="text-gray-600 mb-3">Please contact Administrator to unlock your IP:</p>
            <a href="https://wa.me/923003569418" target="_blank"
               class="inline-flex items-center justify-center bg-green-500 hover:bg-green-600 text-white font-semibold py-3 px-6 rounded-lg transition duration-200">
                <i class="fab fa-whatsapp text-xl mr-2"></i>
                WhatsApp: +92 300 3569418
            </a>
        </div>
    </div>
</div>

<!-- Footer Section -->
<footer class="bg-white shadow-md w-full p-4 mt-auto">
    <div class="flex justify-between items-center text-sm text-gray-600">
        <p>&copy; {{ date('Y') }} QuickERP</p>
        <p>Jameel Ahmed | 923453569417</p>
    </div>
</footer>

</body>
</html>
