<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'سامانه تیکت')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: oklch(0.985 0.002 260); color: oklch(0.26 0.012 260); font-family: 'Vazirmatn', system-ui, sans-serif; font-size: 14px; line-height: 1.7; -webkit-font-smoothing: antialiased; }
        a { color: oklch(0.52 0.13 255); text-decoration: none; }
        a:hover { color: oklch(0.42 0.13 255); text-decoration: underline; }
        button, input, textarea, select { font-family: inherit; font-size: inherit; color: inherit; }
        :focus-visible { outline: 2px solid oklch(0.52 0.13 255); outline-offset: 2px; border-radius: 6px; }
        ::placeholder { color: oklch(0.68 0.01 260); }
    </style>

    @stack('vite')
</head>
<body>
<div dir="rtl" lang="fa" style="min-height: 100vh; padding-bottom: 40px">

    <header style="position: sticky; top: 0; z-index: 40; background: oklch(0.995 0.001 260); border-bottom: 1px solid oklch(0.9 0.006 260)">
        <div style="max-width: 1160px; margin: 0 auto; padding: 14px 24px; display: flex; align-items: center; gap: 16px; flex-wrap: wrap">
            <div style="display: flex; align-items: baseline; gap: 10px">
                <span style="font-size: 16px; font-weight: 700; letter-spacing: -0.01em">سامانه تیکت</span>
            </div>
            @auth
                <nav aria-label="صفحه‌ها" style="display: flex; gap: 6px; flex-wrap: wrap">
                    <a href="/tickets" style="padding: 7px 13px; border-radius: 8px; font-size: 13px; background: {{ request()->routeIs('tickets.index') ? 'oklch(0.955 0.025 255)' : '#fff' }}; color: {{ request()->routeIs('tickets.index') ? 'oklch(0.38 0.11 255)' : 'oklch(0.4 0.012 260)' }}; border: 1px solid {{ request()->routeIs('tickets.index') ? 'oklch(0.85 0.05 255)' : 'oklch(0.9 0.006 260)' }}">تیکت‌های من</a>
                    <a href="/tickets/create" style="padding: 7px 13px; border-radius: 8px; font-size: 13px; background: {{ request()->routeIs('tickets.create') ? 'oklch(0.955 0.025 255)' : '#fff' }}; color: {{ request()->routeIs('tickets.create') ? 'oklch(0.38 0.11 255)' : 'oklch(0.4 0.012 260)' }}; border: 1px solid {{ request()->routeIs('tickets.create') ? 'oklch(0.85 0.05 255)' : 'oklch(0.9 0.006 260)' }}">تیکت جدید</a>
                    @if (auth()->user()->role->isAdmin())
                        <a href="/admin/tickets" style="padding: 7px 13px; border-radius: 8px; font-size: 13px; background: {{ request()->routeIs('admin.tickets.index') ? 'oklch(0.955 0.025 255)' : '#fff' }}; color: {{ request()->routeIs('admin.tickets.index') ? 'oklch(0.38 0.11 255)' : 'oklch(0.4 0.012 260)' }}; border: 1px solid {{ request()->routeIs('admin.tickets.index') ? 'oklch(0.85 0.05 255)' : 'oklch(0.9 0.006 260)' }}">صف مدیر</a>
                    @endif
                </nav>
                <div style="margin-inline-start: auto; display: flex; align-items: center; gap: 8px; font-size: 12px; color: oklch(0.54 0.015 260)">
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; background: oklch(0.96 0.01 260); border: 1px solid oklch(0.9 0.006 260)">{{ auth()->user()->name }} · {{ auth()->user()->role->label() }}</span>
                    <form method="POST" action="/logout">
                        @csrf
                        <button type="submit" style="border: none; background: transparent; color: oklch(0.54 0.015 260); cursor: pointer; font-size: 12px; text-decoration: underline">خروج</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main style="max-width: 1160px; margin: 0 auto; padding: 28px 24px 0">
        @yield('app')
    </main>
</div>
</body>
</html>
