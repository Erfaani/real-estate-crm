<?php
/**
 * delete_file.php — حذف فایل ملکی (فقط مدیر)
 *
 * مشتری‌ها و مشخصات ملک از طریق ON DELETE CASCADE حذف می‌شوند.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');
require_post();
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    abort(400, 'شناسه نامعتبر است.');
}

try {
    $del = db()->prepare('DELETE FROM property_files WHERE id = :id');
    $del->execute(['id' => $id]);

    if ($del->rowCount() > 0) {
        flash('فایل ملکی با موفقیت حذف شد.', 'success');
    } else {
        flash('فایل ملکی پیدا نشد.', 'warning');
    }
} catch (PDOException $e) {
    // جزئیات خطا فقط در لاگ ثبت می‌شود، نه در آدرس مرورگر
    error_log('delete_file failed: ' . $e->getMessage());
    flash('حذف فایل ملکی ناموفق بود.', 'danger');
}

redirect('index.php');
