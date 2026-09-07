<?php
/**
 * save_property_details.php — ثبت/ویرایش مشخصات یک فایل ملکی
 *
 * مجاز: مدیر، سوپروایزر، و کارشناسِ مالکِ همان فایل.
 * از یک قید یکتا روی property_details.property_file_id برای
 * upsert امن (بدون race condition) استفاده می‌شود.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_login();
require_post();
csrf_verify();

$pid = (int)($_POST['property_file_id'] ?? 0);
if ($pid <= 0) {
    abort(400, 'شناسه فایل معتبر نیست.');
}

$file = find_property_file($pid);

if (!can_edit_file($file['salesperson']) && !has_role('supervisor')) {
    abort(403, 'دسترسی غیرمجاز.');
}

// فیلدهای مجاز — هر چیز خارج از این لیست نادیده گرفته می‌شود
$fields = [
    'document_status', 'area', 'floor', 'price', 'year_built', 'unit_in_floor',
    'rooms', 'storage_area', 'parking_area', 'yard_area', 'owner_info', 'file_type',
    'code', 'register_status',
];

// location2 (آدرس دقیق/محرمانه) فقط برای مدیر یا مالک فایل قابل تنظیم است
$canSetLocation = is_admin() || owns_file($file['salesperson']);
if ($canSetLocation) {
    $fields[] = 'location';
    $fields[] = 'location2';
}

$data = [];
foreach ($fields as $f) {
    $data[$f] = post($f);
}
// اگر location/location2 مجاز نبودند، فقط برای INSERT اول مقدار خالی لازم است؛
// در UPDATE این دو ستون اصلاً در SQL زیر ذکر نمی‌شوند تا دست‌نخورده بمانند.
if (!$canSetLocation) {
    $data += ['location' => '', 'location2' => ''];
}

$pdo = db();

try {
    $sql = 'INSERT INTO property_details
                (property_file_id, document_status, area, floor, price, year_built,
                 unit_in_floor, rooms, storage_area, parking_area, yard_area,
                 owner_info, file_type, code, register_status, location, location2)
            VALUES
                (:pid, :document_status, :area, :floor, :price, :year_built,
                 :unit_in_floor, :rooms, :storage_area, :parking_area, :yard_area,
                 :owner_info, :file_type, :code, :register_status, :location, :location2)
            ON DUPLICATE KEY UPDATE
                document_status = VALUES(document_status),
                area            = VALUES(area),
                floor           = VALUES(floor),
                price           = VALUES(price),
                year_built      = VALUES(year_built),
                unit_in_floor   = VALUES(unit_in_floor),
                rooms           = VALUES(rooms),
                storage_area    = VALUES(storage_area),
                parking_area    = VALUES(parking_area),
                yard_area       = VALUES(yard_area),
                owner_info      = VALUES(owner_info),
                file_type       = VALUES(file_type),
                code            = VALUES(code),
                register_status = VALUES(register_status)'
        . ($canSetLocation ? ', location = VALUES(location), location2 = VALUES(location2)' : '');

    $stmt = $pdo->prepare($sql);
    $stmt->execute($data + ['pid' => $pid]);
} catch (PDOException $e) {
    error_log('save_property_details failed: ' . $e->getMessage());
    flash('ذخیره مشخصات فایل ناموفق بود.', 'danger');
    redirect("index.php#collapseFile{$pid}");
}

flash('مشخصات فایل ذخیره شد.', 'success');
redirect("index.php#collapseFile{$pid}");
