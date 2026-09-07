<?php
/**
 * login.php — ورود به سیستم
 */

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

// کاربر واردشده مستقیماً به داشبورد می‌رود
if (is_logged_in()) {
    redirect('index.php');
}

$error = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    csrf_verify();

    $username = post('username');
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = 'نام کاربری و رمز عبور الزامی است.';
    } else {
        $stmt = db()->prepare(
            "SELECT id, username, password, fullname, role
             FROM users
             WHERE username = :u AND status = 'active'
             LIMIT 1"
        );
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            // جلوگیری از session fixation: شناسه نشست بعد از ورود عوض می‌شود
            session_regenerate_id(true);

            $_SESSION['user_id']  = (int)$user['id'];
            $_SESSION['user']     = $user['username'];
            $_SESSION['role']     = $user['role'];
            $_SESSION['fullname'] = (string)($user['fullname'] ?? '');

            // توکن CSRF تازه برای نشست جدید
            unset($_SESSION['csrf']);
            csrf_token();

            // اگر الگوریتم هش قدیمی شده بود، بی‌سروصدا به‌روزرسانی شود
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                $rehash = db()->prepare('UPDATE users SET password = :p WHERE id = :id');
                $rehash->execute([
                    'p'  => password_hash($password, PASSWORD_DEFAULT),
                    'id' => (int)$user['id'],
                ]);
            }

            redirect('index.php');
        }

        // پیام یکسان برای «کاربر ناموجود» و «رمز اشتباه» تا نام‌های کاربری لو نروند
        $error = 'نام کاربری یا رمز عبور اشتباه است.';
        usleep(300000);
    }
}

$pageTitle = 'ورود به ' . config('app')['name'];
$pageStyle = <<<CSS
  body { background-color: #f5f5f5; }
  .login-card { max-width: 400px; margin: 50px auto; border-radius: 10px;
                box-shadow: 0 4px 20px rgba(0,0,0,.1); overflow: hidden; }
  .login-header { background-color: var(--main-orange); color: #fff; padding: 20px; text-align: center; }
  .login-card-body { padding: 30px; background-color: #fff; }
CSS;

require __DIR__ . '/src/views/header.php';
?>
<div class="login-card">
  <div class="login-header">
    <h3 class="mb-0"><?= e(config('app')['name']) ?></h3>
  </div>
  <div class="login-card-body">
    <h5 class="mb-4 text-center">ورود به سیستم</h5>

    <?php if ($error !== ''): ?>
      <div class="alert alert-danger text-center"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST" novalidate autocomplete="on">
      <?= csrf_field() ?>
      <div class="mb-3">
        <label class="form-label" for="username">نام کاربری</label>
        <input type="text" id="username" name="username" class="form-control"
               required autofocus autocomplete="username"
               placeholder="نام کاربری خود را وارد کنید">
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">رمز عبور</label>
        <input type="password" id="password" name="password" class="form-control"
               required autocomplete="current-password"
               placeholder="رمز عبور خود را وارد کنید">
      </div>
      <button type="submit" class="btn btn-primary w-100">ورود</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/src/views/footer.php'; ?>
