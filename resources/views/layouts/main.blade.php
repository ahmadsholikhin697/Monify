<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MIS Dashboard')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 text-gray-800">
    <div class="flex h-screen">
        <!-- Sidebar -->
        <aside class="w-64 bg-blue-700 text-white flex flex-col">
            <div class="p-6 text-2xl font-semibold border-b border-blue-500">
                MIS System
            </div>
            <nav class="flex-1 p-4 space-y-2">
                <a href="#" class="block py-2 px-4 rounded hover:bg-blue-600">Dashboard</a>
                <a href="#" class="block py-2 px-4 rounded hover:bg-blue-600">Users</a>
                <a href="#" class="block py-2 px-4 rounded hover:bg-blue-600">Data</a>
                <a href="#" class="block py-2 px-4 rounded hover:bg-blue-600">Reports</a>
                <a href="#" class="block py-2 px-4 rounded hover:bg-blue-600">Settings</a>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col">
            <!-- Navbar -->
            <header class="bg-white shadow p-4 flex justify-between items-center">
                <h1 class="text-xl font-semibold">@yield('page-title', 'Dashboard')</h1>
                <div class="flex items-center gap-4">
                    <span class="text-gray-700">Admin</span>
                    <button class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">Logout</button>
                </div>
            </header>

            <!-- Content -->
            <main class="p-6 overflow-auto flex-1">
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
