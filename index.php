<?php
/**
 * index.php — داشبورد اصلی: فهرست فایل‌های ملکی، مشتریان و مشخصات
 *
 * دسترسی بر اساس نقش (RBAC) در src/auth.php تعریف شده است:
 *   admin            دسترسی کامل
 *   supervisor       دیدن همه، ویرایش مشخصات، بدون حذف
 *   sales            فقط فایل‌های خودش؛ دیدن شماره فقط برای فایل‌های خودش
 *   instagram_admin  فقط افزودن/ویرایش مشتری، بدون دیدن شماره
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_login();

$CSRF = csrf_token();

$isAdmin      = is_admin();
$isSupervisor = has_role('supervisor');
$isSales      = has_role('sales');
$isInstagram  = has_role('instagram_admin');

$fullname = trim((string)($_SESSION['fullname'] ?? ''));
$username = current_username();

// --- جست‌وجو و صفحه‌بندی ---
$search  = get('search');
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

$pdo = db();

// شمارش کل نتایج
$countSql = 'SELECT COUNT(*) FROM property_files';
$countParams = [];
if ($search !== '') {
    // دو placeholder جدا برای دو ستون؛ چون با EMULATE_PREPARES=false
    // درایور MySQL از استفاده تکراری یک نام پارامتر در یک کوئری پشتیبانی نمی‌کند.
    $countSql .= ' WHERE code LIKE :s1 OR salesperson LIKE :s2';
    $countParams['s1'] = "%{$search}%";
    $countParams['s2'] = "%{$search}%";
}
$stmCount = $pdo->prepare($countSql);
$stmCount->execute($countParams);
$totalRows  = (int)$stmCount->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

// فهرست فایل‌ها
$listSql = 'SELECT id, code, salesperson, created_at FROM property_files';
$listParams = $countParams;
if ($search !== '') {
    $listSql .= ' WHERE code LIKE :s1 OR salesperson LIKE :s2';
}
$listSql .= ' ORDER BY created_at DESC LIMIT :limit OFFSET :offset';

$stmFiles = $pdo->prepare($listSql);
foreach ($listParams as $k => $v) {
    $stmFiles->bindValue(":$k", $v, PDO::PARAM_STR);
}
$stmFiles->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmFiles->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmFiles->execute();
$files = $stmFiles->fetchAll();

// مشتری‌ها، تماس‌های امروز و مشخصات برای همه فایل‌های این صفحه
$customersByFile = [];
$todayMap        = [];
$detailsByFile   = [];

if (!empty($files)) {
    $ids = array_column($files, 'id');
    $ph  = implode(',', array_fill(0, count($ids), '?'));

    $stmCust = $pdo->prepare(
        "SELECT id, property_file_id, name, phone, report, contacted, updated_at
         FROM customers
         WHERE property_file_id IN ($ph)
         ORDER BY id DESC"
    );
    $stmCust->execute($ids);
    foreach ($stmCust as $row) {
        $customersByFile[(int)$row['property_file_id']][] = $row;
    }

    $todayStart = date('Y-m-d 00:00:00');
    $todayEnd   = date('Y-m-d 23:59:59');
    $stmToday = $pdo->prepare(
        "SELECT property_file_id, COUNT(*) AS c
         FROM customers
         WHERE contacted = 1
           AND updated_at BETWEEN ? AND ?
           AND property_file_id IN ($ph)
         GROUP BY property_file_id"
    );
    $stmToday->execute(array_merge([$todayStart, $todayEnd], $ids));
    foreach ($stmToday as $r) {
        $todayMap[(int)$r['property_file_id']] = (int)$r['c'];
    }

    $stmDet = $pdo->prepare("SELECT * FROM property_details WHERE property_file_id IN ($ph)");
    $stmDet->execute($ids);
    foreach ($stmDet as $d) {
        $detailsByFile[(int)$d['property_file_id']] = $d;
    }
}

$pageTitle = 'مدیریت فایل‌های ملکی';
$bodyClass = '';
$pageStyle = <<<CSS
  :root { --main-orange:#db6534; --hover-orange:#b34f29; }
  body { background:#fafafa; }
  .header-logo { height:45px; }
  .rotate-icon { transition:transform .2s ease; color:var(--main-orange); }
  .rotate-icon.open { transform:rotate(180deg); }
  .card { border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,.05); }
  .card-header { background:#fff; border-bottom:2px solid var(--main-orange); cursor:pointer; }
  .badge { font-size:.85rem; }
  .pagination .page-link { border-radius:10px; }
  .muted { color:#6c757d; }
  .section-title { border-right:4px solid var(--main-orange); padding-right:.5rem; margin:1rem 0 .75rem; font-weight:600; }
CSS;

require __DIR__ . '/src/views/header.php';
?>
<div class="container my-4">

  <!-- سربرگ -->
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div class="d-flex align-items-center gap-2">
      <img src="assets/logo.png" class="header-logo" alt="لوگو" onerror="this.style.display='none'">
      <h5 class="mb-0">📁 مدیریت فایل‌های ملکی</h5>
    </div>

    <div class="d-flex flex-wrap gap-2">
      <span class="align-self-center me-2 text-muted small">
        👋 <?= e($fullname !== '' ? $fullname : $username) ?> (<?= e(role_label(current_role())) ?>)
      </span>
      <?php if ($isAdmin): ?>
        <a href="users_manage.php" class="btn btn-outline-secondary">👥 کاربران</a>
      <?php endif; ?>
      <?php if ($isAdmin || $isSupervisor): ?>
        <a href="attendance.php" class="btn btn-outline-secondary">🗓 حضور و غیاب</a>
      <?php endif; ?>
      <?php if ($isAdmin): ?>
        <a href="report.php" class="btn btn-outline-primary">📊 داشبورد مدیریت</a>
      <?php endif; ?>
      <a href="advanced_search.php" class="btn btn-outline-success">🔎 جست‌وجوی پیشرفته</a>
      <a href="logout.php" class="btn btn-outline-danger">خروج</a>
    </div>
  </div>

  <!-- جست‌وجو -->
  <form method="GET" class="mb-3">
    <div class="input-group flex-wrap">
      <input type="text" name="search" class="form-control mb-2 mb-md-0"
             placeholder="جستجوی کد فایل یا کارشناس..."
             value="<?= e($search) ?>">
      <button class="btn btn-primary ms-md-2 mb-2 mb-md-0" type="submit">🔍 جستجو</button>
      <a href="index.php" class="btn btn-success">📄 همه فایل‌ها</a>
    </div>
  </form>

  <!-- افزودن فایل -->
  <?php if ($isAdmin || $isSupervisor || $isSales): ?>
    <form method="POST" action="add_file.php" class="mb-4">
      <?= csrf_field() ?>
      <div class="row g-2">
        <div class="col-12 col-md-5">
          <input type="text" name="code" class="form-control" placeholder="کد فایل جدید" required>
        </div>
        <div class="col-12 col-md-5">
          <input type="text" name="salesperson" class="form-control"
                 placeholder="کارشناس فروش"
                 value="<?= e($fullname !== '' ? $fullname : $username) ?>"
                 <?= $isSales ? 'readonly' : '' ?>
                 required>
        </div>
        <div class="col-12 col-md-2">
          <button class="btn btn-primary w-100" type="submit">➕ افزودن فایل</button>
        </div>
      </div>
    </form>
  <?php endif; ?>

  <?php if (empty($files)): ?>
    <div class="alert alert-info">هیچ فایلی یافت نشد.</div>
  <?php endif; ?>

  <?php $modalBucket = []; ?>

  <?php foreach ($files as $file): ?>
    <?php
      $fid            = (int)$file['id'];
      $customers      = $customersByFile[$fid] ?? [];
      $todayCalls     = $todayMap[$fid] ?? 0;
      $totalCustomers = count($customers);
      $details        = $detailsByFile[$fid] ?? null;

      $ownsFile            = owns_file($file['salesperson']);
      $canSeePhonesForFile = can_see_private($file['salesperson']);
      $canSeeLocation2     = $isAdmin || $ownsFile;
      $canEditDetails      = $isAdmin || $isSupervisor || ($isSales && $ownsFile);
    ?>

    <div class="card mb-3">
      <div class="card-header d-flex justify-content-between align-items-center flex-wrap">
        <div class="me-2">
          📌 <strong><?= e($file['code']) ?></strong>
          | 👤 <?= e($file['salesperson']) ?>
          | 🗓 <?= e(date('Y/m/d', strtotime((string)$file['created_at']))) ?>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2 mt-2 mt-md-0">
          <span class="badge bg-success">تماس امروز: <?= $todayCalls ?></span>
          <span class="badge bg-secondary">👥 مشتری: <?= $totalCustomers ?></span>

          <a href="print_file.php?id=<?= $fid ?>" target="_blank" class="btn btn-sm btn-success">🖨️ پرینت PDF</a>

          <?php if ($isAdmin): ?>
            <form method="POST" action="delete_file.php" class="d-inline" onsubmit="return confirm('حذف این فایل ملکی؟');">
              <input type="hidden" name="id" value="<?= $fid ?>">
              <?= csrf_field() ?>
              <button class="btn btn-sm btn-outline-danger" type="submit">🗑 حذف</button>
            </form>
          <?php endif; ?>

          <?php if ($isAdmin): ?>
            <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#editFile<?= $fid ?>">✏️ ویرایش</button>
          <?php endif; ?>

          <button class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1"
                  data-bs-toggle="collapse"
                  data-bs-target="#collapseFile<?= $fid ?>"
                  aria-expanded="false"
                  aria-controls="collapseFile<?= $fid ?>">
            لیست مشتری‌ها <span class="rotate-icon ms-1">&#9660;</span>
          </button>
        </div>
      </div>

      <div id="collapseFile<?= $fid ?>" class="collapse">
        <div class="card-body">

          <div class="section-title">📋 مشخصات و ویژگی‌ها</div>

          <?php if ($details): ?>
            <div class="table-responsive mb-3">
              <table class="table table-bordered align-middle">
                <tbody>
                  <tr>
                    <th>وضعیت سند</th>   <td><?= e($details['document_status'] ?? '') ?></td>
                    <th>متراژ</th>       <td><?= e($details['area'] ?? '') ?></td>
                    <th>طبقه</th>        <td><?= e($details['floor'] ?? '') ?></td>
                  </tr>
                  <tr>
                    <th>قیمت</th>          <td><?= e($details['price'] ?? '') ?></td>
                    <th>سال ساخت</th>      <td><?= e($details['year_built'] ?? '') ?></td>
                    <th>واحد در طبقه</th>  <td><?= e($details['unit_in_floor'] ?? '') ?></td>
                  </tr>
                  <tr>
                    <th>خواب</th>            <td><?= e($details['rooms'] ?? '') ?></td>
                    <th>متراژ انباری</th>    <td><?= e($details['storage_area'] ?? '') ?></td>
                    <th>متراژ پارکینگ</th>   <td><?= e($details['parking_area'] ?? '') ?></td>
                  </tr>
                  <tr>
                    <th>متراژ حیاط</th>  <td><?= e($details['yard_area'] ?? '') ?></td>
                    <th>نوع فایل</th>    <td><?= e($details['file_type'] ?? '') ?></td>
                    <th>کد</th>          <td><?= e($details['code'] ?? '') ?></td>
                  </tr>
                  <tr>
                    <th>موقعیت</th>
                    <td><?= e($details['location'] ?? '') ?></td>
                    <th>تأییدیه ثبت</th>
                    <td><?= e($details['register_status'] ?? '') ?></td>
                    <th>آدرس دقیق</th>
                    <td>
                      <?php if ($canSeeLocation2): ?>
                        <?= e($details['location2'] ?? '') ?>
                      <?php else: ?>
                        <span class="muted">🔒 محرمانه</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                  <tr>
                    <th>مشخصات مالک</th>
                    <td colspan="5">
                      <?php if ($canSeeLocation2): ?>
                        <?= enl($details['owner_info'] ?? '') ?>
                      <?php else: ?>
                        <span class="muted">🔒 محرمانه</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          <?php else: ?>
            <div class="alert alert-light border mb-3">هنوز مشخصات این فایل تکمیل نشده است.</div>
          <?php endif; ?>

          <?php if ($canEditDetails): ?>
            <button class="btn btn-outline-secondary mb-4" data-bs-toggle="modal" data-bs-target="#editDetails<?= $fid ?>">
              🛠️ تکمیل / ویرایش مشخصات
            </button>
          <?php endif; ?>

          <!-- افزودن مشتری -->
          <?php if ($isAdmin || $isSupervisor || $isSales || $isInstagram): ?>
            <div class="section-title">➕ افزودن مشتری</div>
            <form method="POST" action="add_customer.php" class="row g-2 mb-3">
              <?= csrf_field() ?>
              <input type="hidden" name="file_id" value="<?= $fid ?>">
              <div class="col-12 col-md-4">
                <input type="text" name="name" class="form-control" placeholder="نام و نام‌خانوادگی" required>
              </div>
              <div class="col-12 col-md-4">
                <input type="text" name="phone" class="form-control" placeholder="شماره تماس" required>
              </div>
              <div class="col-12 col-md-4">
                <button type="submit" class="btn btn-primary w-100">افزودن</button>
              </div>
            </form>
          <?php endif; ?>

          <input class="form-control mb-2" type="text"
                 onkeyup="filterTable(this, 'table<?= $fid ?>')"
                 placeholder="🔍 جستجوی مشتری">

          <div class="table-responsive">
            <table class="table table-bordered table-hover" id="table<?= $fid ?>">
              <thead>
                <tr>
                  <th>نام</th>
                  <th>شماره</th>
                  <th>گزارش تماس</th>
                  <th>وضعیت</th>
                  <th style="width:260px">عملیات</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($customers as $c): ?>
                <tr>
                  <td><?= e($c['name']) ?></td>
                  <td>
                    <?php if ($canSeePhonesForFile): ?>
                      <?= e($c['phone']) ?>
                    <?php else: ?>
                      <span class="muted">🔒 محرمانه</span>
                    <?php endif; ?>
                  </td>
                  <td><?= enl($c['report'] ?? '') ?></td>
                  <td>
                    <?= $c['contacted']
                        ? '<span class="text-success">✅ گرفته شد</span>'
                        : '<span class="text-warning">⏳ منتظر تماس</span>'; ?>
                  </td>
                  <td class="d-flex flex-wrap gap-1">
                    <?php if ($isAdmin || $isSupervisor || $isSales): ?>
                      <button class="btn btn-sm btn-success"
                              data-bs-toggle="modal"
                              data-bs-target="#reportModal<?= (int)$c['id'] ?>">✏️ ثبت گزارش</button>
                    <?php endif; ?>

                    <?php if ($isAdmin): ?>
                      <form method="POST" action="delete_customer.php" class="d-inline"
                            onsubmit="return confirm('حذف مشتری؟');">
                        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-danger" type="submit">🗑 حذف</button>
                      </form>
                    <?php endif; ?>

                    <?php if ($isAdmin || $isSupervisor): ?>
                      <button class="btn btn-sm btn-warning"
                              data-bs-toggle="modal"
                              data-bs-target="#editCustomer<?= (int)$c['id'] ?>">✏️ ویرایش</button>
                    <?php endif; ?>
                  </td>
                </tr>

                <?php ob_start(); ?>
                <!-- Modal ثبت گزارش -->
                <div class="modal fade" id="reportModal<?= (int)$c['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form method="POST" action="update_status.php">
                        <?= csrf_field() ?>
                        <div class="modal-header">
                          <h5 class="modal-title">ثبت گزارش تماس</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                        </div>
                        <div class="modal-body">
                          <input type="hidden" name="customer_id" value="<?= (int)$c['id'] ?>">
                          <div class="mb-2">
                            <strong>نام:</strong> <?= e($c['name']) ?>
                            <?php if ($canSeePhonesForFile): ?>
                              <span class="ms-3"><strong>شماره:</strong> <?= e($c['phone']) ?></span>
                            <?php endif; ?>
                          </div>
                          <div class="mb-3">
                            <label class="form-label">گزارش تماس</label>
                            <textarea name="report" class="form-control" rows="4" placeholder="گزارش تماس..." required></textarea>
                          </div>
                          <div class="mb-3">
                            <label class="form-label">وضعیت تماس</label>
                            <select name="status" class="form-select" required>
                              <option value="منتظر تماس بعدی">منتظر تماس بعدی</option>
                              <option value="موفق">موفق</option>
                              <option value="ناموفق">ناموفق</option>
                            </select>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button name="contacted" value="1" class="btn btn-primary">ثبت</button>
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>

                <!-- Modal ویرایش مشتری -->
                <div class="modal fade" id="editCustomer<?= (int)$c['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form method="POST" action="edit_customer.php">
                        <?= csrf_field() ?>
                        <div class="modal-header">
                          <h5 class="modal-title">ویرایش مشتری</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                        </div>
                        <div class="modal-body">
                          <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                          <div class="mb-3">
                            <label class="form-label">نام</label>
                            <input type="text" name="name" class="form-control" value="<?= e($c['name']) ?>" required>
                          </div>
                          <div class="mb-3">
                            <label class="form-label">شماره تماس</label>
                            <input type="text" name="phone" class="form-control" value="<?= e($c['phone']) ?>" required>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="submit" class="btn btn-primary">ذخیره</button>
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                        </div>
                      </form>
                    </div>
                  </div>
                </div>
                <?php $modalBucket[] = ob_get_clean(); ?>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <?php
      // مودال ویرایش فایل (فقط مدیر)
      if ($isAdmin) {
        ob_start(); ?>
        <div class="modal fade" id="editFile<?= $fid ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <form method="POST" action="edit_file.php">
                <?= csrf_field() ?>
                <div class="modal-header">
                  <h5 class="modal-title">ویرایش فایل ملکی</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                </div>
                <div class="modal-body">
                  <input type="hidden" name="id" value="<?= $fid ?>">
                  <div class="mb-3">
                    <label class="form-label">کد فایل</label>
                    <input type="text" name="code" class="form-control" value="<?= e($file['code']) ?>" required>
                  </div>
                  <div class="mb-3">
                    <label class="form-label">کارشناس فروش</label>
                    <input type="text" name="salesperson" class="form-control" value="<?= e($file['salesperson']) ?>" required>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="submit" class="btn btn-primary">ذخیره</button>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php
        $modalBucket[] = ob_get_clean();
      }

      // مودال ویرایش/تکمیل مشخصات ملک (مدیر، سوپروایزر، یا کارشناسِ مالک فایل)
      if ($canEditDetails) {
        ob_start(); ?>
        <div class="modal fade" id="editDetails<?= $fid ?>" tabindex="-1" aria-hidden="true">
          <div class="modal-dialog modal-lg">
            <div class="modal-content">
              <form method="POST" action="save_property_details.php">
                <?= csrf_field() ?>
                <input type="hidden" name="property_file_id" value="<?= $fid ?>">
                <div class="modal-header">
                  <h5 class="modal-title">تکمیل / ویرایش مشخصات فایل</h5>
                  <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                </div>
                <div class="modal-body">
                  <div class="row g-3">
                    <div class="col-md-4">
                      <label class="form-label">وضعیت سند</label>
                      <input name="document_status" class="form-control" value="<?= e($details['document_status'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">متراژ</label>
                      <input name="area" type="number" class="form-control" value="<?= e($details['area'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">طبقه</label>
                      <input name="floor" class="form-control" value="<?= e($details['floor'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                      <label class="form-label">قیمت</label>
                      <input name="price" type="number" class="form-control" value="<?= e($details['price'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">سال ساخت</label>
                      <input name="year_built" class="form-control" value="<?= e($details['year_built'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">واحد در طبقه</label>
                      <input name="unit_in_floor" class="form-control" value="<?= e($details['unit_in_floor'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                      <label class="form-label">تعداد خواب</label>
                      <input name="rooms" type="number" class="form-control" value="<?= e($details['rooms'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">متراژ انباری</label>
                      <input name="storage_area" type="number" class="form-control" value="<?= e($details['storage_area'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">متراژ پارکینگ</label>
                      <input name="parking_area" type="number" class="form-control" value="<?= e($details['parking_area'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                      <label class="form-label">متراژ حیاط</label>
                      <input name="yard_area" type="number" class="form-control" value="<?= e($details['yard_area'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">نوع فایل</label>
                      <input name="file_type" class="form-control" value="<?= e($details['file_type'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">کد</label>
                      <input name="code" class="form-control" value="<?= e($details['code'] ?? '') ?>">
                    </div>

                    <div class="col-md-4">
                      <label class="form-label">موقعیت (عمومی)</label>
                      <input name="location" class="form-control" value="<?= e($details['location'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                      <label class="form-label">تأییدیه ثبت</label>
                      <input name="register_status" class="form-control" value="<?= e($details['register_status'] ?? '') ?>">
                    </div>
                    <?php if ($canSeeLocation2): ?>
                    <div class="col-md-4">
                      <label class="form-label">آدرس دقیق (محرمانه)</label>
                      <input name="location2" class="form-control" value="<?= e($details['location2'] ?? '') ?>">
                    </div>
                    <?php endif; ?>

                    <div class="col-md-8">
                      <label class="form-label">مشخصات مالک</label>
                      <textarea name="owner_info" rows="3" class="form-control"><?= e($details['owner_info'] ?? '') ?></textarea>
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="submit" class="btn btn-primary">ذخیره</button>
                  <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">بستن</button>
                </div>
              </form>
            </div>
          </div>
        </div>
        <?php
        $modalBucket[] = ob_get_clean();
      }
      ?>
    </div>
  <?php endforeach; ?>

  <!-- صفحه‌بندی -->
  <?php if ($totalPages > 1): ?>
    <nav class="mt-4">
      <ul class="pagination justify-content-center flex-wrap gap-1">
        <?php
          $buildLink = function (int $p) use ($search): string {
              $q = ['page' => $p];
              if ($search !== '') {
                  $q['search'] = $search;
              }
              return 'index.php?' . http_build_query($q);
          };
        ?>
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
          <a class="page-link" href="<?= e($buildLink(max(1, $page - 1))) ?>">قبلی</a>
        </li>
        <?php
          $start = max(1, $page - 2);
          $end   = min($totalPages, $page + 2);
          for ($i = $start; $i <= $end; $i++):
        ?>
          <li class="page-item <?= $i === $page ? 'active' : '' ?>">
            <a class="page-link" href="<?= e($buildLink($i)) ?>"><?= $i ?></a>
          </li>
        <?php endfor; ?>
        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
          <a class="page-link" href="<?= e($buildLink(min($totalPages, $page + 1))) ?>">بعدی</a>
        </li>
      </ul>
    </nav>
  <?php endif; ?>

</div>

<?php if (!empty($modalBucket)) echo implode("\n", $modalBucket); ?>

<?php
$pageScript = <<<'JS'
document.querySelectorAll('.card-header').forEach(header => {
  header.addEventListener('click', (e) => {
    const target = e.target;
    if (target.closest('button, a, form, input')) return;
    const collapseBtn = header.querySelector('[data-bs-target^="#collapseFile"]');
    if (collapseBtn) collapseBtn.click();
  });
});
document.querySelectorAll('[id^="collapseFile"]').forEach(el => {
  el.addEventListener('show.bs.collapse', () => {
    const icon = el.parentElement.querySelector('.rotate-icon');
    if (icon) icon.classList.add('open');
  });
  el.addEventListener('hide.bs.collapse', () => {
    const icon = el.parentElement.querySelector('.rotate-icon');
    if (icon) icon.classList.remove('open');
  });
});
function filterTable(input, tableId) {
  const filter = input.value.toUpperCase();
  const table = document.getElementById(tableId);
  if (!table) return;
  const rows = table.getElementsByTagName('tr');
  for (let i = 1; i < rows.length; i++) {
    const tds = rows[i].getElementsByTagName('td');
    if (!tds || tds.length < 2) continue;
    const txtName  = (tds[0].textContent || tds[0].innerText).toUpperCase();
    const txtPhone = (tds[1].textContent || tds[1].innerText).toUpperCase();
    rows[i].style.display = (txtName.indexOf(filter) > -1 || txtPhone.indexOf(filter) > -1) ? '' : 'none';
  }
}
JS;
require __DIR__ . '/src/views/footer.php';
