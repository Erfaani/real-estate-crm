<?php
/**
 * create_user.php — افزودن کاربر جدید (فقط مدیر)
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');
require_post();
csrf_verify();

$username = post('username');
$password = (string)($_POST['password'] ?? '');
$fullname = post('fullname');
$role     = post('role');

if ($username === '' || $password === '' || $role === '') {
    flash('تمام فیلدها الزامی هستند.', 'danger');
    redirect('users_manage.php');
}

if (!in_array($role, ROLES, true)) {
    flash('نقش انتخاب‌شده معتبر نیست.', 'danger');
    redirect('users_manage.php');
}

if (mb_strlen($password) < 6) {
    flash('رمز عبور باید حداقل ۶ کاراکتر باشد.', 'danger');
    redirect('users_manage.php');
}

// اگر نام کامل داده نشده، نام کاربری جایگزین می‌شود تا مالکیت فایل‌ها کار کند
if ($fullname === '') {
    $fullname = $username;
}

$hashed = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = db()->prepare(
        "INSERT INTO users (username, password, fullname, role, status, created_at, updated_at)
         VALUES (:u, :p, :f, :r, 'active', NOW(), NOW())"
    );
    $stmt->execute(['u' => $username, 'p' => $hashed, 'f' => $fullname, 'r' => $role]);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('نام کاربری «' . $username . '» قبلاً ثبت شده است.', 'warning');
        redirect('users_manage.php');
    }
    error_log('create_user failed: ' . $e->getMessage());
    flash('افزودن کاربر ناموفق بود.', 'danger');
    redirect('users_manage.php');
}

flash('کاربر با موفقیت افزوده شد.', 'success');
redirect('users_manage.php');
