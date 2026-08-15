<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'سامانه تیکت')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
    @stack('vite')
</head>
<body class="font-sans text-sm leading-relaxed">
<div dir="rtl" lang="fa" class="min-h-screen pb-10">

    <header class="sticky top-0 z-40 bg-surface border-b border-card-border">
        <div class="max-w-[1160px] mx-auto px-6 py-3.5 flex items-center gap-4 flex-wrap">
            <div class="flex items-baseline gap-2.5">
                <span class="text-base font-bold tracking-tight">سامانه تیکت</span>
            </div>
            @auth
                <nav aria-label="صفحه‌ها" class="flex gap-1.5 flex-wrap">
                    @if(!auth()->user()->role->isAdmin())
                        <x-nav-pill href="/tickets" :active="request()->routeIs('tickets.index')">تیکت‌های من</x-nav-pill>
                        <x-nav-pill href="/tickets/create" :active="request()->routeIs('tickets.create')">تیکت جدید</x-nav-pill>
                    @endif

                    @if (auth()->user()->role->isAdmin())
                        <x-nav-pill href="/admin/tickets" :active="request()->routeIs('admin.tickets.index')">صف مدیر</x-nav-pill>
                    @endif
                </nav>
                <div class="ms-auto flex items-center gap-2 text-xs text-muted">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-tone-neutral-bg border border-card-border">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                    <form method="POST" action="/logout">
                        @csrf
                        <button type="submit" class="border-0 bg-transparent text-muted cursor-pointer text-xs underline">
                            خروج
                        </button>
                    </form>
                </div>
            @endauth
            @guest
                <div class="ms-auto flex items-center gap-2 text-xs text-muted">
                    <a href="{{route('login')}}" >ورود</a>
                    <a href="{{route('register')}}" >ثبت‌نام</a>
                </div>
            @endguest
        </div>
    </header>

    <main class="max-w-[1160px] mx-auto px-6 pt-7">
        @yield('app')
    </main>
</div>
</body>
</html>
