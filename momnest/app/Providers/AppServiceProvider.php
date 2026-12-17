<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        ResetPassword::toMailUsing(fn ($user, string $token) => (new MailMessage)
            ->subject('Đặt lại mật khẩu Momnest')
            ->greeting('Chào '.$user->name.',')
            ->line('Momnest đã nhận được yêu cầu đặt lại mật khẩu của tài khoản này.')
            ->action('Đặt lại mật khẩu', route('password.reset', ['token' => $token, 'email' => $user->getEmailForPasswordReset()]))
            ->line('Nếu bạn chưa yêu cầu đổi mật khẩu, bạn có thể bỏ qua thư này.'));
    }
}
