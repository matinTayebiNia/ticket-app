@extends('tickets.layout')

@section('title', 'ثبت‌نام')

@section('app')
    <div class="flex justify-center py-10">
        <div class="auth-card">
            <h1 class="text-lg font-bold mb-1">ساخت حساب کاربری</h1>
            <p class="text-xs text-muted mb-6">برای ثبت تیکت جدید یک حساب بسازید.</p>

            <form method="POST" action="{{ route('register') }}" class="space-y-4">
                @csrf

                <div>
                    <label for="name" class="field-label">نام</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                           autocomplete="name" class="field-input">
                    @error('name')
                    <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="field-label">ایمیل</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" required
                           autocomplete="username" class="field-input">
                    @error('email')
                    <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="field-label">رمز عبور</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password"
                           class="field-input">
                    @error('password')
                    <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="field-label">تکرار رمز عبور</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required
                           autocomplete="new-password" class="field-input">
                    @error('password_confirmation')
                    <p class="field-error">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="btn-primary w-full">ثبت‌نام</button>
            </form>

            <p class="mt-6 text-center text-xs text-muted">
                قبلاً ثبت‌نام کرده‌اید؟
                <a href="{{ route('login') }}">وارد شوید</a>
            </p>
        </div>
    </div>
@endsection
