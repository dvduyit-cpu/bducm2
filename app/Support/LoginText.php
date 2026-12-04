<?php

namespace App\Support;

use App\Models\SystemSetting;

class LoginText
{
    public const FIELDS = [
        'brand_subtitle' => ['Dòng dưới tên phần mềm', 'Hệ thống quản lý trung tâm', 150],
        'intro_button' => ['Nút bên trái', 'Bắt đầu công việc', 80],
        'form_title' => ['Lời chào bên phải', 'Xin chào!', 120],
        'form_description' => ['Giới thiệu bên phải', 'Đăng nhập để tiếp tục công việc của bạn.', 300],
        'email_label' => ['Nhãn tài khoản', 'Tài khoản', 80],
        'email_placeholder' => ['Gợi ý trong ô tài khoản', 'Tên tài khoản hoặc email', 150],
        'email_hint' => ['Hướng dẫn nhập tài khoản', 'Có thể bỏ phần {domain} khi nhập tài khoản.', 300],
        'password_label' => ['Nhãn mật khẩu', 'Mật khẩu', 80],
        'password_placeholder' => ['Gợi ý trong ô mật khẩu', 'Nhập mật khẩu', 150],
        'show_password' => ['Nút hiện mật khẩu', 'Hiện mật khẩu', 80],
        'hide_password' => ['Nút ẩn mật khẩu', 'Ẩn mật khẩu', 80],
        'remember' => ['Ghi nhớ đăng nhập', 'Ghi nhớ đăng nhập trên thiết bị này', 200],
        'submit' => ['Nút đăng nhập và tiêu đề tab', 'Đăng nhập', 80],
        'account_help' => ['Hướng dẫn cấp tài khoản', 'Chưa có tài khoản? Liên hệ quản trị viên để được cấp.', 400],
        'reset_help' => ['Hướng dẫn đặt lại mật khẩu', 'Cần đặt lại mật khẩu? Liên hệ quản trị viên.', 400],
        'loading' => ['Thông báo đang tải', 'Đang tải dữ liệu...', 150],
    ];

    public static function values(): array
    {
        $values = array_column(self::FIELDS, 1);
        $defaults = array_combine(array_keys(self::FIELDS), $values);
        $stored = SystemSetting::query()->whereIn('key', array_map(
            fn ($key) => 'login_text_'.$key, array_keys(self::FIELDS)
        ))->pluck('value', 'key');

        foreach ($defaults as $key => $default) {
            $defaults[$key] = $stored->get('login_text_'.$key) ?? $default;
        }

        return $defaults;
    }
}
