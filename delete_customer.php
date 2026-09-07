<?php
/**
 * delete_customer.php — حذف مشتری (فقط مدیر)
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');
require_post();
csrf_verify();

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    abort(400, 'شناسه معتبر نیست.');
}

$stm = db()->prepare('DELETE FROM customers WHERE id = :id');
$stm->execute(['id' => $id]);

flash($stm->rowCount() > 0 ? 'مشتری حذف شد.' : 'مشتری پیدا نشد.',
      $stm->rowCount() > 0 ? 'success' : 'warning');

redirect_back();
