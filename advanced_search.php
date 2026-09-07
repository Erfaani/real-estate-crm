<?php
/**
 * advanced_search.php — جست‌وجوی پیشرفته فایل‌های ملکی
 *
 * در نسخهٔ قبلی، ستون‌های property_details همیشه در SELECT قرار می‌گرفتند
 * حتی وقتی ستون در دیتابیس وجود نداشت (مثلاً pd.location) که باعث خطای
 * «Unknown column» می‌شد. اینجا SELECT هم مثل WHERE به‌صورت پویا و بر
 * اساس ستون‌های واقعاً موجود ساخته می‌شود.
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_login();

$pdo = db();

// -------- تشخیص وجود جدول و ستون‌ها --------
$hasDetails = false;
$cols = [];
try {
    $pdo->query('SELECT 1 FROM property_details LIMIT 1');
    $hasDetails = true;

    $q = $pdo->prepare(
        'SELECT COLUMN_NAME
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t'
    );
    $q->execute(['t' => 'property_details']);
    $cols = array_map(static fn($r) => $r['COLUMN_NAME'], $q->fetchAll());
} catch (Throwable $e) {
    $hasDetails = false;
    $cols = [];
}

/** آیا ستونی در property_details وجود دارد؟ */
$has = static fn(string $c): bool => in_array($c, $cols, true);

// -------- ورودی‌ها --------
$q_code       = get('code');
$q_sales      = get('salesperson');
$q_location   = get('location');
$q_rooms      = get('rooms');
$q_area_min   = get('area_min');
$q_area_max   = get('area_max');
$q_price_min  = get('price_min');
$q_price_max  = get('price_max');
$q_year_min   = get('year_min');
$q_year_max   = get('year_max');
$q_doc_status = get('document_status');
$q_file_type  = get('file_type');

$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset  = ($page - 1) * $perPage;

// -------- WHERE پویا --------
$where  = ['1=1'];
$params = [];

if ($q_code !== '')  { $where[] = 'pf.code LIKE :code';         $params['code']  = "%{$q_code}%"; }
if ($q_sales !== '') { $where[] = 'pf.salesperson LIKE :sales'; $params['sales'] = "%{$q_sales}%"; }

if ($hasDetails) {
    if ($q_location !== '' && $has('location'))         { $where[] = 'pd.location LIKE :loc';               $params['loc']   = "%{$q_location}%"; }
    if ($q_rooms !== '' && $has('rooms'))                { $where[] = 'pd.rooms = :rooms';                   $params['rooms'] = $q_rooms; }
    if ($q_area_min !== '' && $has('area'))              { $where[] = 'CAST(pd.area AS UNSIGNED) >= :amin';  $params['amin']  = $q_area_min; }
    if ($q_area_max !== '' && $has('area'))              { $where[] = 'CAST(pd.area AS UNSIGNED) <= :amax';  $params['amax']  = $q_area_max; }
    if ($q_price_min !== '' && $has('price'))            { $where[] = 'CAST(pd.price AS UNSIGNED) >= :pmin'; $params['pmin']  = $q_price_min; }
    if ($q_price_max !== '' && $has('price'))            { $where[] = 'CAST(pd.price AS UNSIGNED) <= :pmax'; $params['pmax']  = $q_price_max; }
    if ($q_year_min !== '' && $has('year_built'))        { $where[] = 'CAST(pd.year_built AS UNSIGNED) >= :ymin'; $params['ymin'] = $q_year_min; }
    if ($q_year_max !== '' && $has('year_built'))        { $where[] = 'CAST(pd.year_built AS UNSIGNED) <= :ymax'; $params['ymax'] = $q_year_max; }
    if ($q_doc_status !== '' && $has('document_status')) { $where[] = 'pd.document_status LIKE :ds';         $params['ds']    = "%{$q_doc_status}%"; }
    if ($q_file_type !== '' && $has('file_type'))        { $where[] = 'pd.file_type LIKE :ft';               $params['ft']    = "%{$q_file_type}%"; }
}

// -------- SELECT پویا: فقط ستون‌هایی که واقعاً وجود دارند --------
$detailCols = ['location', 'location2', 'rooms', 'area', 'price', 'year_built',
               'document_status', 'file_type', 'owner_info', 'register_status'];

$selectParts = [];
foreach ($detailCols as $c) {
    $selectParts[] = ($hasDetails && $has($c)) ? "pd.`$c`" : "NULL AS `$c`";
}
$selectDetails = implode(",\n            ", $selectParts);

$rows = [];
$totalRows = 0;
$totalPages = 1;
$fatalError = '';

try {
    $joinSql = $hasDetails ? 'LEFT JOIN property_details pd ON pd.property_file_id = pf.id' : '';

    $countSql = "SELECT COUNT(*) FROM property_files pf $joinSql WHERE " . implode(' AND ', $where);
    $stmCount = $pdo->prepare($countSql);
    $stmCount->execute($params);
    $totalRows  = (int)$stmCount->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));

    $listSql = "
        SELECT pf.id, pf.code, pf.salesperson, pf.created_at,
            $selectDetails
        FROM property_files pf
        $joinSql
        WHERE " . implode(' AND ', $where) . '
        ORDER BY pf.created_at DESC
        LIMIT :limit OFFSET :offset';

    $stm = $pdo->prepare($listSql);
    foreach ($params as $k => $v) {
        $stm->bindValue(":$k", $v, PDO::PARAM_STR);
    }
    $stm->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stm->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stm->execute();
    $rows = $stm->fetchAll();
} catch (Throwable $e) {
    error_log('advanced_search failed: ' . $e->getMessage());
    $fatalError = 'در اجرای جست‌وجو خطایی رخ داد. لطفاً فیلترها را ساده‌تر کنید یا بعداً دوباره تلاش کنید.';
}

/** لینک صفحه‌بندی با حفظ فیلترهای فعلی */
function build_query(array $extra = []): string
{
    $q = $_GET;
    foreach ($extra as $k => $v) {
        $q[$k] = $v;
    }
    return 'advanced_search.php?' . http_build_query($q);
}

$pageTitle = 'جست‌وجوی پیشرفته | فایل‌های ملکی';
$pageStyle = <<<CSS
  :root { --main-orange:#db6534; }
  .card { border-radius:12px; box-shadow:0 2px 10px rgba(0,0,0,.05); }
  .card-header { background:#fff; border-bottom:2px solid var(--main-orange); font-weight:600; }
  .table thead th { background:#fafafa; }
  .badge-muted { background:#eee; color:#555; }
CSS;

require __DIR__ . '/src/views/header.php';
?>
<div class="container my-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">🔎 جست‌وجوی پیشرفته فایل‌های ملکی</h5>
    <div class="d-flex gap-2">
      <a href="index.php" class="btn btn-outline-secondary">بازگشت</a>
      <a href="advanced_search.php" class="btn btn-outline-dark">پاک‌سازی فیلتر</a>
    </div>
  </div>

  <?php if (!$hasDetails): ?>
    <div class="alert alert-warning">
      جدول <code>property_details</code> در دیتابیس پیدا نشد. فعلاً جست‌وجو فقط بر اساس <b>کد فایل</b> و <b>کارشناس</b>
      انجام می‌شود.
    </div>
  <?php endif; ?>

  <?php if ($fatalError !== ''): ?>
    <div class="alert alert-danger"><?= e($fatalError) ?></div>
  <?php endif; ?>

  <form method="GET" class="card mb-3">
    <div class="card-header">فیلترها</div>
    <div class="card-body">
      <div class="row g-2">
        <div class="col-12 col-md-2">
          <input type="text" name="code" value="<?= e($q_code) ?>" class="form-control" placeholder="کد فایل">
        </div>
        <div class="col-12 col-md-2">
          <input type="text" name="salesperson" value="<?= e($q_sales) ?>" class="form-control" placeholder="کارشناس">
        </div>

        <?php if ($hasDetails): ?>
          <div class="col-12 col-md-2">
            <input type="text" name="location" value="<?= e($q_location) ?>" class="form-control" placeholder="موقعیت">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="rooms" value="<?= e($q_rooms) ?>" class="form-control" placeholder="تعداد خواب">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="area_min" value="<?= e($q_area_min) ?>" class="form-control" placeholder="متراژ از">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="area_max" value="<?= e($q_area_max) ?>" class="form-control" placeholder="متراژ تا">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="price_min" value="<?= e($q_price_min) ?>" class="form-control" placeholder="قیمت از">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="price_max" value="<?= e($q_price_max) ?>" class="form-control" placeholder="قیمت تا">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="year_min" value="<?= e($q_year_min) ?>" class="form-control" placeholder="سال ساخت از">
          </div>
          <div class="col-6 col-md-2">
            <input type="number" name="year_max" value="<?= e($q_year_max) ?>" class="form-control" placeholder="سال ساخت تا">
          </div>
          <div class="col-12 col-md-2">
            <input type="text" name="document_status" value="<?= e($q_doc_status) ?>" class="form-control" placeholder="وضعیت سند">
          </div>
          <div class="col-12 col-md-2">
            <input type="text" name="file_type" value="<?= e($q_file_type) ?>" class="form-control" placeholder="نوع فایل">
          </div>
        <?php endif; ?>

        <div class="col-12 col-md-2 d-flex align-items-end">
          <button type="submit" class="btn btn-primary w-100">جست‌وجو</button>
        </div>
      </div>
    </div>
  </form>

  <div class="card">
    <div class="card-header">نتایج (<?= $totalRows ?>)</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
          <thead>
            <tr>
              <th>کد فایل</th>
              <th>کارشناس</th>
              <th>خواب</th>
              <th>متراژ</th>
              <th>قیمت</th>
              <th>سال ساخت</th>
              <th>وضعیت سند</th>
              <th>نوع فایل</th>
              <th>آدرس دقیق</th>
              <th>مشخصات مالک</th>
              <th>عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rows): ?>
              <?php foreach ($rows as $r): ?>
                <?php $canPrivate = can_see_private($r['salesperson']); ?>
                <tr>
                  <td><?= e($r['code']) ?></td>
                  <td><?= e($r['salesperson']) ?></td>
                  <td><?= e($r['rooms'] ?? '—') ?></td>
                  <td><?= e($r['area'] ?? '—') ?></td>
                  <td><?= e($r['price'] ?? '—') ?></td>
                  <td><?= e($r['year_built'] ?? '—') ?></td>
                  <td><?= e($r['document_status'] ?? '—') ?></td>
                  <td><?= e($r['file_type'] ?? '—') ?></td>
                  <td>
                    <?php if ($canPrivate): ?>
                      <?= e($r['location2'] ?? '—') ?>
                    <?php else: ?>
                      <span class="badge badge-muted">محرمانه</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <?php if ($canPrivate): ?>
                      <?= enl($r['owner_info'] ?? '—') ?>
                    <?php else: ?>
                      <span class="badge badge-muted">محرمانه</span>
                    <?php endif; ?>
                  </td>
                  <td>
                    <a class="btn btn-sm btn-outline-primary" href="index.php#collapseFile<?= (int)$r['id'] ?>">مشاهده در لیست</a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="11" class="text-center text-muted">نتیجه‌ای یافت نشد.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
          <ul class="pagination justify-content-center flex-wrap gap-1">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e(build_query(['page' => max(1, $page - 1)])) ?>">قبلی</a>
            </li>
            <?php
              $start = max(1, $page - 2);
              $end   = min($totalPages, $page + 2);
              for ($i = $start; $i <= $end; $i++):
            ?>
              <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e(build_query(['page' => $i])) ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
              <a class="page-link" href="<?= e(build_query(['page' => min($totalPages, $page + 1)])) ?>">بعدی</a>
            </li>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>

</div>
<?php require __DIR__ . '/src/views/footer.php'; ?>
