<?php

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('momnest:remind', function (NotificationService $service) {
    $service->reminders();
})->purpose('Gửi lời nhắc MomNest theo cấu hình cá nhân');

Schedule::command('momnest:remind')->everyMinute()->withoutOverlapping();

Artisan::command('momnest:milestones', function (NotificationService $service) {
    app()->call([$service, 'milestones']);
})->purpose('Kiểm tra các mốc thai kỳ, huy hiệu và xu hướng cân nặng');

Schedule::command('momnest:milestones')->everyFifteenMinutes()->withoutOverlapping();

Artisan::command('momnest:create-admin {email} {name}', function () {
    $password = $this->secret('Mật khẩu quản trị (tối thiểu 12 ký tự)');
    $data = Validator::make([
        'email' => $this->argument('email'), 'name' => $this->argument('name'), 'password' => $password,
    ], ['email' => 'required|email|max:190|unique:users', 'name' => 'required|max:100', 'password' => 'required|string|min:12'])->validate();
    $user = new User($data);
    $user->role = 'admin';
    $user->save();
    $this->info('Đã tạo tài khoản quản trị.');
})->purpose('Tạo một tài khoản quản trị');
