<?php
/**
 * add_file.php — افزودن فایل ملکی جدید
 *
 * مدیر و سوپروایزر می‌توانند کارشناس را انتخاب کنند؛
 * کارشناس فروش فقط برای خودش فایل ثبت می‌کند.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin', 'supervisor', 'sales');
require_post();
csrf_verify();

$code        = post('code');
$salesperson = post('salesperson');

if ($code === '') {
    flash('کد فایل الزامی است.', 'danger');
    redirect('index.php');
}

// کارشناس فقط می‌تواند فایل را به نام خودش ثبت کند (نه به نام دیگری)
if (has_role('sales')) {
    $salesperson = current_display_name();
}

if ($salesperson === '') {
    flash('نام کارشناس فروش الزامی است.', 'danger');
    redirect('index.php');
}

try {
    $stmt = db()->prepare(
        'INSERT INTO property_files (code, salesperson, created_at) VALUES (:c, :s, NOW())'
    );
    $stmt->execute(['c' => $code, 's' => $salesperson]);
} catch (PDOException $e) {
    // 23000 = نقض قید یکتایی روی ستون code
    if ($e->getCode() === '23000') {
        flash('فایلی با کد «' . $code . '» از قبل وجود دارد.', 'warning');
        redirect('index.php');
    }
    error_log('add_file failed: ' . $e->getMessage());
    flash('ثبت فایل ملکی ناموفق بود.', 'danger');
    redirect('index.php');
}

flash('فایل ملکی با موفقیت افزوده شد.', 'success');
redirect('index.php');
