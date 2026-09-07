<?php
/**
 * reset_password.php — تغییر رمز عبور یک کاربر (فقط مدیر)
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');
require_post();
csrf_verify();

$id   = (int)($_POST['id'] ?? 0);
$pass = (string)($_POST['password'] ?? '');

if ($id <= 0 || mb_strlen($pass) < 6) {
    abort(400, 'رمز جدید معتبر نیست (حداقل ۶ کاراکتر).');
}

$hash = password_hash($pass, PASSWORD_DEFAULT);

$stm = db()->prepare('UPDATE users SET password = :p, updated_at = NOW() WHERE id = :id');
$stm->execute(['p' => $hash, 'id' => $id]);

flash($stm->rowCount() > 0 ? 'رمز عبور کاربر تغییر کرد.' : 'کاربر یافت نشد.',
      $stm->rowCount() > 0 ? 'success' : 'warning');

redirect('users_manage.php');
