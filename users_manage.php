<?php
/**
 * users_manage.php — مدیریت کاربران (فقط مدیر)
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

require_role('admin');

$users = db()->query('SELECT id, username, fullname, role, status FROM users ORDER BY id ASC')->fetchAll();

$pageTitle = 'مدیریت کاربران';
$bodyClass = 'bg-light';
require __DIR__ . '/src/views/header.php';
?>
<div class="container my-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0">👥 مدیریت کاربران</h4>
    <a href="index.php" class="btn btn-secondary">بازگشت</a>
  </div>

  <div class="card mb-4">
    <div class="card-header">➕ افزودن کاربر جدید</div>
    <div class="card-body">
      <form method="POST" action="create_user.php" class="row g-2">
        <?= csrf_field() ?>
        <div class="col-md-3">
          <input type="text" name="username" class="form-control" placeholder="نام کاربری" required>
        </div>
        <div class="col-md-3">
          <input type="text" name="fullname" class="form-control" placeholder="نام کامل (برای مالکیت فایل)">
        </div>
        <div class="col-md-2">
          <input type="password" name="password" class="form-control" placeholder="رمز عبور" minlength="6" required>
        </div>
        <div class="col-md-2">
          <select name="role" class="form-select" required>
            <option value="">نقش را انتخاب کنید</option>
            <?php foreach (ROLE_LABELS as $val => $label): ?>
              <option value="<?= e($val) ?>"><?= e($label) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-2">
          <button class="btn btn-primary w-100" type="submit">افزودن</button>
        </div>
      </form>
    </div>
  </div>

  <div class="card">
    <div class="card-header">فهرست کاربران</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered table-hover align-middle">
          <thead>
            <tr>
              <th style="width:20%;">نام کاربری</th>
              <th style="width:20%;">نام کامل</th>
              <th style="width:20%;">نقش</th>
              <th style="width:40%;">عملیات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <?= e($u['username']) ?>
                <?php if ($u['status'] !== 'active'): ?>
                  <span class="badge bg-secondary">غیرفعال</span>
                <?php endif; ?>
              </td>
              <td><?= e($u['fullname']) ?></td>
              <td>
                <form method="POST" action="update_user.php" class="d-flex gap-2">
                  <?= csrf_field() ?>
                  <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                  <select name="role" class="form-select form-select-sm"
                          <?= (int)$u['id'] === current_user_id() ? 'disabled' : '' ?> required>
                    <?php foreach (ROLE_LABELS as $val => $label): ?>
                      <option value="<?= e($val) ?>" <?= $u['role'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php if ((int)$u['id'] !== current_user_id()): ?>
                    <button class="btn btn-sm btn-outline-primary">ثبت</button>
                  <?php endif; ?>
                </form>
              </td>
              <td>
                <div class="d-flex flex-wrap gap-2">
                  <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#pwModal<?= (int)$u['id'] ?>">
                    🔒 تغییر رمز
                  </button>

                  <?php if ((int)$u['id'] !== current_user_id()): ?>
                    <form method="POST" action="delete_user.php" class="d-inline" onsubmit="return confirm('آیا از حذف این کاربر مطمئن هستید؟');">
                      <?= csrf_field() ?>
                      <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                      <button class="btn btn-sm btn-danger">🗑 حذف</button>
                    </form>
                  <?php endif; ?>
                </div>

                <div class="modal fade" id="pwModal<?= (int)$u['id'] ?>" tabindex="-1" aria-hidden="true">
                  <div class="modal-dialog">
                    <div class="modal-content">
                      <form method="POST" action="reset_password.php">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                        <div class="modal-header">
                          <h5 class="modal-title">تغییر رمز برای: <?= e($u['username']) ?></h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                        </div>
                        <div class="modal-body">
                          <div class="mb-3">
                            <label class="form-label">رمز جدید</label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                          </div>
                          <div class="mb-1 small text-muted">حداقل ۶ کاراکتر. ترکیبی از حروف و اعداد پیشنهاد می‌شود.</div>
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
              <tr><td colspan="4" class="text-center text-muted">کاربری ثبت نشده است</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>
<?php require __DIR__ . '/src/views/footer.php'; ?>
