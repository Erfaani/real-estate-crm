<?php
/**
 * update_status.php — ثبت گزارش تماس و به‌روزرسانی وضعیت مشتری
 *
 * مجاز: مدیر، سوپروایزر، کارشناس فروش (فقط برای مشتریِ فایل خودش).
 * هر ثبت در contact_reports به‌عنوان تاریخچه ذخیره می‌شود و
 * آخرین وضعیت روی customers هم به‌روز می‌شود.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin', 'supervisor', 'sales');
require_post();
csrf_verify();

$customerId = (int)($_POST['customer_id'] ?? 0);
$report     = post('report');
$status     = post('status', 'منتظر تماس بعدی');
$contacted  = isset($_POST['contacted']) ? 1 : 0;

$allowedStatus = ['موفق', 'ناموفق', 'منتظر تماس بعدی'];
if ($customerId <= 0 || $report === '' || !in_array($status, $allowedStatus, true)) {
    abort(400, 'اطلاعات ناقص یا نامعتبر است.');
}

// کارشناس فقط برای مشتریِ فایل خودش می‌تواند گزارش ثبت کند
if (has_role('sales')) {
    $q = db()->prepare(
        'SELECT pf.salesperson
         FROM customers c
         JOIN property_files pf ON pf.id = c.property_file_id
         WHERE c.id = :cid
         LIMIT 1'
    );
    $q->execute(['cid' => $customerId]);
    $salesperson = $q->fetchColumn();

    if ($salesperson === false) {
        abort(404, 'مشتری یافت نشد.');
    }
    if (!owns_file((string)$salesperson)) {
        abort(403, 'دسترسی غیرمجاز.');
    }
}

$pdo = db();
$pdo->beginTransaction();
try {
    $ins = $pdo->prepare(
        'INSERT INTO contact_reports (customer_id, user_id, report, status, created_at)
         VALUES (:cid, :uid, :rep, :st, NOW())'
    );
    $ins->execute([
        'cid' => $customerId,
        'uid' => current_user_id() ?: null,
        'rep' => $report,
        'st'  => $status,
    ]);

    $upd = $pdo->prepare(
        'UPDATE customers
         SET report = :rep, contacted = :con, updated_at = NOW()
         WHERE id = :cid'
    );
    $upd->execute([
        'rep' => $report,
        'con' => $contacted,
        'cid' => $customerId,
    ]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
    error_log('update_status failed: ' . $e->getMessage());
    flash('ثبت گزارش تماس ناموفق بود.', 'danger');
    redirect_back();
}

flash('گزارش تماس ثبت شد.', 'success');
redirect_back();
