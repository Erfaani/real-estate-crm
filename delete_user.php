<?php
/**
 * delete_user.php — حذف کاربر (فقط مدیر)
 *
 * فایل‌ها و مشتریانی که این کاربر ثبت کرده حذف نمی‌شوند —
 * فقط حساب کاربری از بین می‌رود.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');
require_post();
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    abort(400, 'شناسه نامعتبر.');
}

if ($id === current_user_id()) {
    flash('نمی‌توانید حساب کاربری خودتان را حذف کنید.', 'warning');
    redirect('users_manage.php');
}

$stm = db()->prepare('DELETE FROM users WHERE id = :id');
$stm->execute(['id' => $id]);

flash($stm->rowCount() > 0 ? 'کاربر حذف شد.' : 'کاربر یافت نشد.',
      $stm->rowCount() > 0 ? 'success' : 'warning');

redirect('users_manage.php');
