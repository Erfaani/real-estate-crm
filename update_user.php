<?php
/**
 * update_user.php — تغییر نقش کاربر (فقط مدیر)
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');
require_post();
csrf_verify();

$id   = (int)($_POST['id'] ?? 0);
$role = post('role');

if ($id <= 0 || !in_array($role, ROLES, true)) {
    abort(400, 'اطلاعات نامعتبر.');
}

// مدیر نمی‌تواند نقش خودش را عوض کند (جلوگیری از قفل‌شدن خارج از پنل مدیریت)
if ($id === current_user_id() && $role !== 'admin') {
    flash('نمی‌توانید نقش خودتان را تغییر دهید.', 'warning');
    redirect('users_manage.php');
}

$stm = db()->prepare('UPDATE users SET role = :r, updated_at = NOW() WHERE id = :id');
$stm->execute(['r' => $role, 'id' => $id]);

flash('نقش کاربر به‌روزرسانی شد.', 'success');
redirect('users_manage.php');
