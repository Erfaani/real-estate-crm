<?php
/**
 * edit_file.php — ویرایش فایل ملکی
 *
 * - مدیر: ویرایش کد فایل و تغییر کارشناس فروش
 * - کارشناس: فقط اگر مالک فایل باشد، فقط ویرایش کد فایل
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_login();
require_post();
csrf_verify();

$id          = (int)($_POST['id'] ?? 0);
$code        = post('code');
$salesperson = post('salesperson');

if ($id <= 0 || $code === '') {
    abort(400, 'اطلاعات ناقص است.');
}

$file = find_property_file($id);

if (is_admin()) {
    if ($salesperson === '') {
        abort(400, 'نام کارشناس فروش الزامی است.');
    }
    $upd = db()->prepare('UPDATE property_files SET code = :c, salesperson = :s WHERE id = :id');
    $params = ['c' => $code, 's' => $salesperson, 'id' => $id];
} elseif (has_role('sales') && owns_file($file['salesperson'])) {
    // کارشناس اجازه تغییر مالک فایل را ندارد
    $upd = db()->prepare('UPDATE property_files SET code = :c WHERE id = :id');
    $params = ['c' => $code, 'id' => $id];
} else {
    abort(403, 'دسترسی غیرمجاز.');
}

try {
    $upd->execute($params);
} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash('فایل دیگری با کد «' . $code . '» وجود دارد.', 'warning');
        redirect_back();
    }
    error_log('edit_file failed: ' . $e->getMessage());
    flash('ویرایش فایل ناموفق بود.', 'danger');
    redirect_back();
}

flash('فایل ملکی به‌روزرسانی شد.', 'success');
redirect_back();
