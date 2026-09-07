<?php
/**
 * print_file.php — نسخه چاپی (PDF از طریق چاپ مرورگر) یک فایل ملکی
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    abort(400, 'شناسه معتبر نیست.');
}

$file = find_property_file($id);

$pdo = db();

$det = $pdo->prepare('SELECT * FROM property_details WHERE property_file_id = :id LIMIT 1');
$det->execute(['id' => $id]);
$details = $det->fetch();

$cust = $pdo->prepare(
    'SELECT name, phone, report, contacted
     FROM customers
     WHERE property_file_id = :id
     ORDER BY id DESC'
);
$cust->execute(['id' => $id]);
$customers = $cust->fetchAll();

$canSeePhones = can_see_private($file['salesperson']);
$appName = config('app')['name'];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="utf-8">
  <title>پرینت فایل #<?= e($file['code']) ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    @page { size: A4; margin: 14mm; }
    body { font-family: tahoma, sans-serif; color:#222; }
    .header { display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; }
    .logo { height:60px; }
    h1 { font-size:18px; margin:0; }
    .small { color:#666; font-size:12px; }
    table { width:100%; border-collapse: collapse; margin-top:10px; }
    th, td { border:1px solid #999; padding:6px 8px; font-size:13px; }
    th { background:#eee; text-align:right; }
    .muted { color:#888; }
    .section { margin-top:16px; font-weight:600; }
    .grid th { width:16.6%; }
    .grid td { width:16.6%; }
    .footer { margin-top:18px; font-size:12px; color:#666; display:flex; justify-content:space-between; }
    .nowrap { white-space:nowrap; }
  </style>
</head>
<body onload="window.print()">
  <div class="header">
    <img class="logo" src="assets/logo.png" alt="لوگو" onerror="this.style.display='none'">
    <div>
      <h1>گزارش فایل ملکی</h1>
      <div class="small">کد: <?= e($file['code']) ?> | کارشناس: <?= e($file['salesperson']) ?> | تاریخ: <?= e(date('Y/m/d')) ?></div>
    </div>
  </div>

  <div class="section">مشخصات و ویژگی‌ها</div>
  <table class="grid">
    <tbody>
      <tr>
        <th>وضعیت سند</th><td><?= e($details['document_status'] ?? '') ?></td>
        <th>متراژ</th><td><?= e($details['area'] ?? '') ?></td>
        <th>طبقه</th><td><?= e($details['floor'] ?? '') ?></td>
      </tr>
      <tr>
        <th>قیمت</th><td><?= e($details['price'] ?? '') ?></td>
        <th>سال ساخت</th><td><?= e($details['year_built'] ?? '') ?></td>
        <th>واحد در طبقه</th><td><?= e($details['unit_in_floor'] ?? '') ?></td>
      </tr>
      <tr>
        <th>خواب</th><td><?= e($details['rooms'] ?? '') ?></td>
        <th>متراژ انباری</th><td><?= e($details['storage_area'] ?? '') ?></td>
        <th>متراژ پارکینگ</th><td><?= e($details['parking_area'] ?? '') ?></td>
      </tr>
      <tr>
        <th>متراژ حیاط</th><td><?= e($details['yard_area'] ?? '') ?></td>
        <th>نوع فایل</th><td><?= e($details['file_type'] ?? '') ?></td>
        <th>کد</th><td><?= e($details['code'] ?? $file['code']) ?></td>
      </tr>
      <tr>
        <th>مشخصات مالک</th><td colspan="3"><?= enl($details['owner_info'] ?? '') ?></td>
        <th>تأییدیه ثبت</th><td><?= e($details['register_status'] ?? '') ?></td>
      </tr>
    </tbody>
  </table>

  <div class="section">لیست مشتریان و تماس‌ها</div>
  <table>
    <thead>
      <tr>
        <th>نام</th>
        <th>شماره</th>
        <th>آخرین گزارش</th>
        <th class="nowrap">وضعیت تماس</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td><?= e($c['name']) ?></td>
          <td>
            <?php if ($canSeePhones): ?>
              <?= e($c['phone']) ?>
            <?php else: ?>
              <span class="muted">محرمانه</span>
            <?php endif; ?>
          </td>
          <td><?= enl($c['report'] ?? '') ?></td>
          <td><?= $c['contacted'] ? 'گرفته شد' : 'منتظر تماس' ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$customers): ?>
        <tr><td colspan="4" class="muted">مشتری ثبت نشده است.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>

  <div class="footer">
    <div>سیستم <?= e($appName) ?></div>
    <div>تاریخ چاپ: <?= e(date('Y/m/d H:i')) ?></div>
  </div>
</body>
</html>
