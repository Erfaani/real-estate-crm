<?php
/**
 * src/views/header.php — سربرگ مشترک صفحات
 *
 * متغیرهای اختیاری قبل از include:
 *   $pageTitle  string  عنوان صفحه
 *   $bodyClass  string  کلاس تگ body
 *   $pageStyle  string  CSS اختصاصی صفحه
 */

declare(strict_types=1);

$pageTitle = $pageTitle ?? config('app')['name'];
$bodyClass = $bodyClass ?? '';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
  <link rel="stylesheet" href="assets/style.css">
  <?php if (!empty($pageStyle)): ?>
  <style><?= $pageStyle ?></style>
  <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<?php foreach (flash_take() as $f): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show" role="alert">
      <?= e($f['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="بستن"></button>
    </div>
  </div>
<?php endforeach; ?>
