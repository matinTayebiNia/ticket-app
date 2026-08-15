@extends('tickets.layout')

@section('title', 'ورود')

@section('app')
    <div class="flex justify-center py-10">
        <div class="auth-card">
            <h1 class="text-lg font-bold mb-1">ورود به حساب کاربری</h1>
            <p class="text-xs text-muted mb-6">برای مشاهده و ثبت تیکت وارد شوید.</p>

            <form method="POST" action="{{ route('login') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="email" class="field-label">ایمیل</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                           autocomplete="username" class="field-input">
                    @error('email')
                    <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="field-label">رمز عبور</label>
                    <input id="password" type="password" name="password" required autocomplete="current-password"
                           class="field-input">
                    @error('password')
                    <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-xs text-ink">
                    <input type="checkbox" name="remember" class="rounded border-input-border text-accent focus:ring-accent">
                    مرا به خاطر بسپار
                </label>

                <button type="submit" class="btn-primary w-full">ورود</button>
            </form>

            <p class="mt-6 text-center text-xs text-muted">
                حساب کاربری ندارید؟
                <a href="{{ route('register') }}">ثبت‌نام کنید</a>
            </p>
        </div>
    </div>
@endsection
