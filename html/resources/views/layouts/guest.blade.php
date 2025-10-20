<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>股市分析系統</title>

    <!-- Favicon -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><path d='M20 80L40 60L60 70L80 50' stroke='%234f46e5' stroke-width='10' fill='none' stroke-linecap='round'/></svg>">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="antialiased">
    <div class="relative min-h-screen bg-gray-900 text-gray-200 flex flex-col items-center justify-center overflow-hidden p-4 sm:p-6">
        <!-- Background Gradient -->
        <div class="absolute top-0 left-0 w-full h-full bg-gradient-to-br from-gray-900 via-gray-800 to-gray-900"></div>
        
        <!-- Abstract Shapes -->
        <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-indigo-900/30 rounded-full filter blur-3xl animate-blob"></div>
        <div class="absolute bottom-1/4 right-1/4 w-96 h-96 bg-purple-900/30 rounded-full filter blur-3xl animate-blob animation-delay-2000"></div>

        <!-- Centered Content -->
        <div class="relative z-10 flex flex-col items-center w-full">
            <!-- Logo -->
            <div>
                <a href="/">
                    <x-application-logo class="w-20 h-20 fill-current text-indigo-400" />
                </a>
            </div>

            <!-- Form Card -->
            <div class="w-full sm:max-w-md mt-6 px-6 py-8 bg-gray-800/50 backdrop-blur-lg shadow-2xl overflow-hidden rounded-lg">
                {{ $slot }}
            </div>
        </div>
    </div>
    <style>
        .animate-blob {
            animation: blob 7s infinite;
        }
        .animation-delay-2000 {
            animation-delay: 2s;
        }
        @keyframes blob {
            0% {
                transform: translate(0px, 0px) scale(1);
            }
            33% {
                transform: translate(30px, -50px) scale(1.1);
            }
            66% {
                transform: translate(-20px, 20px) scale(0.9);
            }
            100% {
                transform: translate(0px, 0px) scale(1);
            }
        }
    </style>
</body>
</html>