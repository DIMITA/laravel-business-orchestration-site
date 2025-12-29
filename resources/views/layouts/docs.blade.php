<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="@yield('description', 'Complete documentation for Laravel Business Orchestration Engine')">
    <title>@yield('title', 'Documentation') - Laravel Business Orchestration Engine</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 transition-colors duration-200" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen">
        @include('components.header')

        <div class="flex">
            <!-- Sidebar -->
            <aside
                class="fixed inset-y-0 left-0 z-40 w-64 bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 pt-16 overflow-y-auto transition-transform duration-300 lg:translate-x-0"
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
                @click.away="sidebarOpen = false"
            >
                @include('components.sidebar')
            </aside>

            <!-- Mobile sidebar overlay -->
            <div
                x-show="sidebarOpen"
                x-cloak
                class="fixed inset-0 bg-gray-900 bg-opacity-50 dark:bg-opacity-75 z-30 lg:hidden"
                @click="sidebarOpen = false"
            ></div>

            <!-- Main content -->
            <main class="flex-1 lg:ml-64 pt-20">
                <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
                    @yield('content')
                </div>
            </main>
        </div>

        @include('components.footer')
    </div>
</body>
</html>
