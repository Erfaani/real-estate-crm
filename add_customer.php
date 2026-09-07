<?php
/**
 * add_customer.php — افزودن مشتری به یک فایل ملکی
 *
 * کارشناس فروش فقط می‌تواند برای فایل‌های خودش مشتری ثبت کند.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin', 'supervisor', 'sales', 'instagram_admin');
require_post();
csrf_verify();

$fileId = (int)($_POST['file_id'] ?? 0);
$name   = post('name');
$phone  = post('phone');

if ($fileId <= 0 || $name === '' || $phone === '') {
    abort(400, 'همه فیلدها باید پر شوند.');
}

$file = find_property_file($fileId);

// کارشناس فقط برای فایل خودش
if (has_role('sales') && !owns_file($file['salesperson'])) {
    abort(403, 'شما فقط می‌توانید برای فایل‌های خودتان مشتری اضافه کنید.');
}

$stmt = db()->prepare(
    "INSERT INTO customers (property_file_id, name, phone, report, contacted, created_at, updated_at)
     VALUES (:fid, :n, :p, '', 0, NOW(), NOW())"
);
$stmt->execute([
    'fid' => $fileId,
    'n'   => $name,
    'p'   => $phone,
]);

flash('مشتری افزوده شد.', 'success');
redirect("index.php#collapseFile{$fileId}");
