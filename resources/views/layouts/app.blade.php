<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Complete documentation for Laravel Business Orchestration Engine - Saga Pattern, Workflow Management, Event Sourcing, and more.">
    <meta name="keywords" content="Laravel, Business Orchestration, Saga Pattern, Workflow Engine, Event Sourcing, Documentation">
    <title>@yield('title', 'Laravel Business Orchestration Engine Documentation')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased bg-gray-50 dark:bg-gray-900 text-gray-900 dark:text-gray-100 transition-colors duration-200" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen">
        @include('components.header')

        @yield('content')

        @include('components.footer')
    </div>
</body>
</html>
