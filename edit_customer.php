<?php
/**
 * edit_customer.php — ویرایش نام و شماره مشتری
 *
 * مجاز: مدیر، سوپروایزر، ادمین اینستاگرام، و کارشناسِ مالکِ فایل مربوطه.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin', 'supervisor', 'instagram_admin', 'sales');
require_post();
csrf_verify();

$id    = (int)($_POST['id'] ?? 0);
$name  = post('name');
$phone = post('phone');

if ($id <= 0 || $name === '' || $phone === '') {
    abort(400, 'همه فیلدها باید پر شوند.');
}

// کارشناس فقط مشتریِ فایل خودش را ویرایش می‌کند
if (has_role('sales')) {
    $q = db()->prepare(
        'SELECT pf.salesperson
         FROM customers c
         JOIN property_files pf ON pf.id = c.property_file_id
         WHERE c.id = :id
         LIMIT 1'
    );
    $q->execute(['id' => $id]);
    $salesperson = $q->fetchColumn();

    if ($salesperson === false) {
        abort(404, 'مشتری یافت نشد.');
    }
    if (!owns_file((string)$salesperson)) {
        abort(403, 'دسترسی غیرمجاز.');
    }
}

$stmt = db()->prepare(
    'UPDATE customers SET name = :n, phone = :p, updated_at = NOW() WHERE id = :id'
);
$stmt->execute(['n' => $name, 'p' => $phone, 'id' => $id]);

flash('اطلاعات مشتری به‌روزرسانی شد.', 'success');
redirect_back();
