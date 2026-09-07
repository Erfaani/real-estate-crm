<?php
/**
 * attendance.php — ثبت و گزارش حضور و غیاب (مدیر و سوپروایزر)
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin', 'supervisor');

$pdo = db();

// --- ثبت حضور ---
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && post('action') === 'save') {
    csrf_verify();

    $userId = (int)($_POST['user_id'] ?? 0);
    $date   = post('date');
    $shift  = post('shift', 'morning');
    $status = post('status', 'present');

    if ($userId > 0
        && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1
        && in_array($shift, ['morning', 'evening'], true)
        && in_array($status, ['present', 'absent'], true)
    ) {
        // upsert اتمیک بر اساس قید یکتای (user_id, date, shift)
        $stm = $pdo->prepare(
            'INSERT INTO attendance (user_id, date, shift, status)
             VALUES (:u, :d, :s, :st)
             ON DUPLICATE KEY UPDATE status = VALUES(status)'
        );
        $stm->execute(['u' => $userId, 'd' => $date, 's' => $shift, 'st' => $status]);
        flash('حضور با موفقیت ثبت شد.', 'success');
    } else {
        flash('اطلاعات ناقص یا نامعتبر است.', 'danger');
    }

    redirect('attendance.php');
}

$users = $pdo->query(
    "SELECT id, fullname, username, role FROM users WHERE status = 'active' ORDER BY role, fullname"
)->fetchAll();

// --- فیلتر گزارش ---
$from = valid_date(get('from', date('Y-m-01')), date('Y-m-01'));
$to   = valid_date(get('to', date('Y-m-d')), date('Y-m-d'));

$stm = $pdo->prepare(
    'SELECT a.*, u.fullname, u.username, u.role
     FROM attendance a
     JOIN users u ON u.id = a.user_id
     WHERE a.date BETWEEN :f AND :t
     ORDER BY a.date DESC, a.shift ASC, u.fullname ASC'
);
$stm->execute(['f' => $from, 't' => $to]);
$rows = $stm->fetchAll();

$pageTitle = 'حضور و غیاب';
require __DIR__ . '/src/views/header.php';
?>
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>🗓 ثبت حضور و غیاب</h4>
    <a class="btn btn-outline-secondary" href="index.php">بازگشت</a>
  </div>

  <div class="card mb-4">
    <div class="card-header">ثبت حضور امروز/روز دلخواه</div>
    <div class="card-body">
      <form method="POST" class="row g-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <div class="col-md-4">
          <label class="form-label">کاربر</label>
          <select name="user_id" class="form-select" required>
            <option value="">انتخاب...</option>
            <?php foreach ($users as $u): ?>
              <option value="<?= (int)$u['id'] ?>">
                <?= e($u['fullname'] ?: $u['username']) ?> (<?= e(role_label($u['role'])) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">تاریخ</label>
          <input type="date" name="date" class="form-control" value="<?= e(date('Y-m-d')) ?>" required>
        </div>
        <div class="col-md-3">
          <label class="form-label">شیفت</label>
          <select name="shift" class="form-select">
            <option value="morning">صبح</option>
            <option value="evening">عصر</option>
          </select>
        </div>
        <div class="col-md-2">
          <label class="form-label">وضعیت</label>
          <select name="status" class="form-select">
            <option value="present">حاضر</option>
            <option value="absent">غایب</option>
          </select>
        </div>
        <div class="col-12">
          <button class="btn btn-primary">ثبت</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">گزارش حضور</div>
    <div class="card-body">
      <form method="GET" class="row g-2 mb-3">
        <div class="col-md-3">
          <label class="form-label">از تاریخ</label>
          <input type="date" name="from" class="form-control" value="<?= e($from) ?>">
        </div>
        <div class="col-md-3">
          <label class="form-label">تا تاریخ</label>
          <input type="date" name="to" class="form-control" value="<?= e($to) ?>">
        </div>
        <div class="col-md-2 align-self-end">
          <button class="btn btn-outline-primary">نمایش</button>
        </div>
      </form>

      <div class="table-responsive">
        <table class="table table-bordered">
          <thead>
            <tr><th>تاریخ</th><th>شیفت</th><th>نام</th><th>نقش</th><th>وضعیت</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): ?>
              <tr>
                <td><?= e($r['date']) ?></td>
                <td><?= $r['shift'] === 'morning' ? 'صبح' : 'عصر' ?></td>
                <td><?= e($r['fullname'] ?: $r['username']) ?></td>
                <td><?= e(role_label($r['role'])) ?></td>
                <td><?= $r['status'] === 'present' ? 'حاضر' : 'غایب' ?></td>
              </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
              <tr><td colspan="5" class="text-center text-muted">رکوردی نیست</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/src/views/footer.php'; ?>
