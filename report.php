<?php
/**
 * report.php — داشبورد مدیریتی: آمار، نمودار، گزارش تماس‌ها، مدیریت کاربران
 *
 * فقط مدیر دسترسی دارد. مدیریت کاربران در این صفحه با users_manage.php
 * یکسان است (همان اکشن‌ها) تا مدیر لازم نباشد صفحه عوض کند.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');

$pdo = db();

// ---------- ورودی‌ها و فیلترها ----------
$start_date     = valid_date(get('start_date', date('Y-m-01')), date('Y-m-01'));
$end_date       = valid_date(get('end_date', date('Y-m-d')), date('Y-m-d'));
$sales_filter   = get('salesperson');
$file_code      = get('file_code');
$contact_status = get('contact_status'); // '' (موفق) | all | pending

// ---------- POST: مدیریت کاربران ----------
$msg = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    $action = post('action');
    try {
        if ($action === 'create_user') {
            $username = post('username');
            $password = (string)($_POST['password'] ?? '');
            $fullname = post('fullname');
            $role     = post('role');

            if ($username === '' || mb_strlen($password) < 6 || !in_array($role, ROLES, true)) {
                $msg = 'ورودی نامعتبر برای ایجاد کاربر.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stm = $pdo->prepare(
                    "INSERT INTO users (username, password, fullname, role, status, created_at, updated_at)
                     VALUES (:u, :p, :f, :r, 'active', NOW(), NOW())"
                );
                $stm->execute([
                    'u' => $username,
                    'p' => $hash,
                    'f' => $fullname !== '' ? $fullname : $username,
                    'r' => $role,
                ]);
                $msg = 'کاربر با موفقیت افزوده شد.';
            }
        } elseif ($action === 'update_role') {
            $uid  = (int)($_POST['id'] ?? 0);
            $role = post('role');

            if ($uid <= 0 || !in_array($role, ROLES, true)) {
                $msg = 'ورودی نامعتبر برای تغییر نقش.';
            } elseif ($uid === current_user_id()) {
                $msg = 'نمی‌توانید نقش خودتان را تغییر دهید.';
            } else {
                $stm = $pdo->prepare('UPDATE users SET role = :r, updated_at = NOW() WHERE id = :id');
                $stm->execute(['r' => $role, 'id' => $uid]);
                $msg = 'نقش کاربر به‌روزرسانی شد.';
            }
        } elseif ($action === 'reset_password') {
            $uid  = (int)($_POST['id'] ?? 0);
            $pass = (string)($_POST['password'] ?? '');

            if ($uid <= 0 || mb_strlen($pass) < 6) {
                $msg = 'رمز جدید نامعتبر است (حداقل ۶ کاراکتر).';
            } else {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $stm = $pdo->prepare('UPDATE users SET password = :p, updated_at = NOW() WHERE id = :id');
                $stm->execute(['p' => $hash, 'id' => $uid]);
                $msg = 'رمز کاربر تغییر کرد.';
            }
        } elseif ($action === 'delete_user') {
            $uid = (int)($_POST['id'] ?? 0);

            if ($uid <= 0) {
                $msg = 'شناسه کاربر نامعتبر است.';
            } elseif ($uid === current_user_id()) {
                $msg = 'امکان حذف کاربر جاری وجود ندارد.';
            } else {
                $stm = $pdo->prepare('DELETE FROM users WHERE id = :id');
                $stm->execute(['id' => $uid]);
                $msg = 'کاربر حذف شد.';
            }
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            $msg = 'نام کاربری تکراری است.';
        } else {
            error_log('report.php user action failed: ' . $e->getMessage());
            $msg = 'خطایی در عملیات رخ داد.';
        }
    }
}

// ---------- آمار کلی ----------
$total_files     = (int)$pdo->query('SELECT COUNT(*) FROM property_files')->fetchColumn();
$total_customers = (int)$pdo->query('SELECT COUNT(*) FROM customers')->fetchColumn();
$total_calls     = (int)$pdo->query('SELECT COUNT(*) FROM customers WHERE contacted = 1')->fetchColumn();

$stmToday = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE contacted = 1 AND DATE(updated_at) = ?');
$stmToday->execute([date('Y-m-d')]);
$today_calls = (int)$stmToday->fetchColumn();

// ---------- تماس‌ها در بازه انتخابی + فیلترها ----------
$contactedClause = 'c.contacted = 1';
if ($contact_status === 'pending') {
    $contactedClause = 'c.contacted = 0';
} elseif ($contact_status === 'all') {
    $contactedClause = '1=1';
}

$where  = [$contactedClause, 'DATE(c.updated_at) BETWEEN :s AND :e'];
$params = ['s' => $start_date, 'e' => $end_date];

if ($sales_filter !== '') {
    $where[] = 'p.salesperson LIKE :sp';
    $params['sp'] = "%{$sales_filter}%";
}
if ($file_code !== '') {
    $where[] = 'p.code LIKE :fc';
    $params['fc'] = "%{$file_code}%";
}

$sqlContacts = '
    SELECT c.*, p.code AS file_code, p.salesperson
    FROM customers c
    JOIN property_files p ON c.property_file_id = p.id
    WHERE ' . implode(' AND ', $where) . '
    ORDER BY c.updated_at DESC';

$stmContacts = $pdo->prepare($sqlContacts);
$stmContacts->execute($params);
$contacts = $stmContacts->fetchAll();

// ---------- نمودار ۷ روز اخیر ----------
$chart_data = [];
$stmCountDay = $pdo->prepare('SELECT COUNT(*) FROM customers WHERE contacted = 1 AND DATE(updated_at) = ?');
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $stmCountDay->execute([$date]);
    $chart_data[] = ['date' => $date, 'count' => (int)$stmCountDay->fetchColumn()];
}

// ---------- چاپ PDF (تب جدید) ----------
if (get('print') === '1') {
    ?>
    <!DOCTYPE html>
    <html lang="fa" dir="rtl">
    <head>
      <meta charset="UTF-8">
      <title>چاپ گزارش تماس‌ها</title>
      <meta name="viewport" content="width=device-width, initial-scale=1">
      <style>
        @page { size: A4; margin: 14mm; }
        body { font-family: tahoma, sans-serif; color:#222; }
        h2 { margin:0 0 10px 0; }
        .small { color:#666; font-size:12px; margin-bottom:10px; }
        table { width:100%; border-collapse: collapse; font-size:12px; }
        th, td { border:1px solid #999; padding:6px 8px; }
        th { background:#eee; text-align:right; }
      </style>
    </head>
    <body onload="window.print()">
      <h2>گزارش تماس‌ها</h2>
      <div class="small">
        بازه: <?= e($start_date) ?> تا <?= e($end_date) ?>
        <?php if ($sales_filter !== ''): ?> | کارشناس: <?= e($sales_filter) ?><?php endif; ?>
        <?php if ($file_code !== ''): ?> | کد فایل: <?= e($file_code) ?><?php endif; ?>
        <?php if ($contact_status !== ''): ?> | وضعیت: <?= e($contact_status) ?><?php endif; ?>
      </div>
      <table>
        <thead>
          <tr>
            <th>نام مشتری</th><th>شماره تماس</th><th>گزارش</th>
            <th>فایل ملکی</th><th>کارشناس</th><th>زمان تماس</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($contacts as $c): ?>
            <tr>
              <td><?= e($c['name']) ?></td>
              <td><?= e($c['phone']) ?></td>
              <td><?= enl($c['report'] ?? '') ?></td>
              <td><?= e($c['file_code']) ?></td>
              <td><?= e($c['salesperson']) ?></td>
              <td><?= e($c['updated_at']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$contacts): ?>
            <tr><td colspan="6" style="text-align:center;color:#777;">رکوردی برای چاپ نیست</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </body>
    </html>
    <?php
    exit;
}

// ---------- داده‌های تب مدیریت کاربران ----------
$users = $pdo->query('SELECT id, username, fullname, role, status FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'گزارش‌گیری و مدیریت | ' . config('app')['name'];
$pageStyle = <<<CSS
  :root { --main-orange: #db6534; --hover-orange:#b34f29; }
  .card-header { background-color: var(--main-orange); color: #fff; font-weight: bold; }
  .nav-pills .nav-link.active { background: var(--main-orange); }
  .badge-soft { background:#fff; color:#333; border:1px solid #ddd; }
CSS;

require __DIR__ . '/src/views/header.php';
?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<div class="container my-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4>📊 داشبورد مدیریتی CRM</h4>
    <a href="index.php" class="btn btn-secondary">🏠 بازگشت</a>
  </div>

  <?php if ($msg !== ''): ?>
    <div class="alert alert-info"><?= e($msg) ?></div>
  <?php endif; ?>

  <ul class="nav nav-pills mb-3" id="pills-tab" role="tablist">
    <li class="nav-item" role="presentation">
      <button class="nav-link active" id="pills-analytics-tab" data-bs-toggle="pill" data-bs-target="#pills-analytics" type="button" role="tab">📈 آمار و نمودار</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="pills-contacts-tab" data-bs-toggle="pill" data-bs-target="#pills-contacts" type="button" role="tab">📞 گزارش تماس‌ها</button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link" id="pills-users-tab" data-bs-toggle="pill" data-bs-target="#pills-users" type="button" role="tab">👥 مدیریت کاربران</button>
    </li>
  </ul>

  <div class="tab-content" id="pills-tabContent">

    <!-- تب ۱: آمار و نمودار -->
    <div class="tab-pane fade show active" id="pills-analytics" role="tabpanel">
      <div class="row g-3 mb-4">
        <div class="col-6 col-md-3"><div class="card text-center"><div class="card-header">📁 فایل‌های ملکی</div><div class="card-body fs-4"><?= $total_files ?></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-center"><div class="card-header">👥 مشتریان</div><div class="card-body fs-4"><?= $total_customers ?></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-center"><div class="card-header">📞 تماس‌های کل</div><div class="card-body fs-4"><?= $total_calls ?></div></div></div>
        <div class="col-6 col-md-3"><div class="card text-center"><div class="card-header">📅 تماس‌های امروز</div><div class="card-body fs-4"><?= $today_calls ?></div></div></div>
      </div>

      <div class="card mb-4">
        <div class="card-header">📉 نمودار تماس‌های ۷ روز اخیر</div>
        <div class="card-body">
          <canvas id="callsChart" height="100"></canvas>
        </div>
      </div>
    </div>

    <!-- تب ۲: گزارش تماس‌ها -->
    <div class="tab-pane fade" id="pills-contacts" role="tabpanel">

      <form method="GET" class="row g-2 mb-3 align-items-end">
        <input type="hidden" name="tab" value="contacts">
        <div class="col-12 col-md-3">
          <label class="form-label">از تاریخ</label>
          <input type="date" name="start_date" class="form-control" value="<?= e($start_date) ?>">
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label">تا تاریخ</label>
          <input type="date" name="end_date" class="form-control" value="<?= e($end_date) ?>">
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label">کارشناس</label>
          <input type="text" name="salesperson" class="form-control" placeholder="نام کارشناس..." value="<?= e($sales_filter) ?>">
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label">کد فایل</label>
          <input type="text" name="file_code" class="form-control" placeholder="کد فایل..." value="<?= e($file_code) ?>">
        </div>
        <div class="col-12 col-md-3">
          <label class="form-label">وضعیت تماس</label>
          <select name="contact_status" class="form-select">
            <option value="">فقط تماس‌های موفق</option>
            <option value="all" <?= $contact_status === 'all' ? 'selected' : '' ?>>همه</option>
            <option value="pending" <?= $contact_status === 'pending' ? 'selected' : '' ?>>منتظر تماس</option>
          </select>
        </div>
        <div class="col-12 col-md-3 d-grid">
          <button class="btn btn-primary">🔍 اعمال فیلتر</button>
        </div>
        <div class="col-12 col-md-3 d-grid">
          <a class="btn btn-success" target="_blank"
             href="report.php?print=1&start_date=<?= urlencode($start_date) ?>&end_date=<?= urlencode($end_date) ?>&salesperson=<?= urlencode($sales_filter) ?>&file_code=<?= urlencode($file_code) ?>&contact_status=<?= urlencode($contact_status) ?>">
            🖨️ چاپ PDF
          </a>
        </div>
        <div class="col-12 col-md-3 d-grid">
          <a class="btn btn-outline-secondary" href="report.php">↩️ پاک‌سازی فیلتر</a>
        </div>
      </form>

      <div class="table-responsive mb-4">
        <table class="table table-bordered table-striped">
          <thead class="table-light">
            <tr>
              <th>نام مشتری</th><th>شماره تماس</th><th>گزارش</th>
              <th>فایل ملکی</th><th>کارشناس</th><th>زمان تماس</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($contacts): ?>
              <?php foreach ($contacts as $c): ?>
                <tr>
                  <td><?= e($c['name']) ?></td>
                  <td><?= e($c['phone']) ?></td>
                  <td><?= enl($c['report'] ?? '') ?></td>
                  <td><?= e($c['file_code']) ?></td>
                  <td><?= e($c['salesperson']) ?></td>
                  <td><?= e($c['updated_at']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="6" class="text-center text-muted">رکوردی برای نمایش وجود ندارد.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- تب ۳: مدیریت کاربران -->
    <div class="tab-pane fade" id="pills-users" role="tabpanel">
      <div class="row g-3">
        <div class="col-12 col-lg-4">
          <div class="card">
            <div class="card-header">➕ افزودن کاربر جدید</div>
            <div class="card-body">
              <form method="POST" class="row g-2">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_user">
                <div class="col-12">
                  <label class="form-label">نام کاربری</label>
                  <input type="text" name="username" class="form-control" required>
                </div>
                <div class="col-12">
                  <label class="form-label">نام کامل</label>
                  <input type="text" name="fullname" class="form-control" placeholder="برای تشخیص مالکیت فایل">
                </div>
                <div class="col-12">
                  <label class="form-label">رمز عبور</label>
                  <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="col-12">
                  <label class="form-label">نقش</label>
                  <select name="role" class="form-select" required>
                    <option value="">انتخاب نقش...</option>
                    <?php foreach (ROLE_LABELS as $val => $label): ?>
                      <option value="<?= e($val) ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-12">
                  <button class="btn btn-primary w-100">ثبت کاربر</button>
                </div>
              </form>
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-8">
          <div class="card">
            <div class="card-header">فهرست کاربران</div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-bordered align-middle">
                  <thead>
                    <tr>
                      <th>نام کاربری</th>
                      <th>نقش</th>
                      <th>وضعیت</th>
                      <th style="width:320px;">عملیات</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($users as $u): ?>
                      <tr>
                        <td><?= e($u['username']) ?></td>
                        <td>
                          <form method="POST" class="d-flex gap-2">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_role">
                            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                            <select name="role" class="form-select form-select-sm"
                                    <?= (int)$u['id'] === current_user_id() ? 'disabled' : '' ?> required>
                              <?php foreach (ROLE_LABELS as $val => $label): ?>
                                <option value="<?= e($val) ?>" <?= $u['role'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                              <?php endforeach; ?>
                            </select>
                            <?php if ((int)$u['id'] !== current_user_id()): ?>
                              <button class="btn btn-sm btn-outline-primary">ثبت نقش</button>
                            <?php endif; ?>
                          </form>
                        </td>
                        <td>
                          <span class="badge badge-soft"><?= e($u['status'] ?: 'active') ?></span>
                        </td>
                        <td>
                          <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#pwModal<?= (int)$u['id'] ?>">🔒 تغییر رمز</button>

                            <?php if ((int)$u['id'] !== current_user_id()): ?>
                              <form method="POST" onsubmit="return confirm('حذف این کاربر؟');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                <button class="btn btn-sm btn-danger">🗑 حذف</button>
                              </form>
                            <?php endif; ?>
                          </div>

                          <div class="modal fade" id="pwModal<?= (int)$u['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog">
                              <div class="modal-content">
                                <form method="POST">
                                  <?= csrf_field() ?>
                                  <input type="hidden" name="action" value="reset_password">
                                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                  <div class="modal-header">
                                    <h5 class="modal-title">تغییر رمز: <?= e($u['username']) ?></h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                                  </div>
                                  <div class="modal-body">
                                    <label class="form-label">رمز جدید</label>
                                    <input type="password" name="password" class="form-control" minlength="6" required>
                                    <div class="small text-muted mt-2">حداقل ۶ کاراکتر (ترکیبی از حروف و اعداد توصیه می‌شود).</div>
                                  </div>
                                  <div class="modal-footer">
                                    <button class="btn btn-primary">ذخیره</button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                                  </div>
                                </form>
                              </div>
                            </div>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    <?php if (!$users): ?>
                      <tr><td colspan="4" class="text-center text-muted">کاربری ثبت نشده است.</td></tr>
                    <?php endif; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>

</div>

<?php
$safeChartJson = json_encode($chart_data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
$pageScript = <<<JS
(function(){
  const urlParams = new URLSearchParams(window.location.search);
  const tab = urlParams.get('tab');
  if (tab === 'contacts') {
    const triggerEl = document.querySelector('#pills-contacts-tab');
    if (triggerEl) new bootstrap.Tab(triggerEl).show();
  } else if (tab === 'users') {
    const triggerEl = document.querySelector('#pills-users-tab');
    if (triggerEl) new bootstrap.Tab(triggerEl).show();
  }
})();

const ctx = document.getElementById('callsChart');
if (ctx) {
  const chartData = {$safeChartJson};
  const labels = chartData.map(i => i.date);
  const data = chartData.map(i => i.count);
  new Chart(ctx, {
    type: 'line',
    data: { labels, datasets: [{ label: 'تعداد تماس‌های روزانه', data, borderColor: '#db6534', backgroundColor: 'rgba(219,101,52,.15)', tension: .3, fill: true, pointRadius: 4 }]},
    options: { scales: { y: { beginAtZero: true } }, plugins: { legend: { display:false } } }
  });
}
JS;
require __DIR__ . '/src/views/footer.php';
