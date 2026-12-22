<main class="login">
  <a class="logo" href="/"><img src="/assets/img/volta.svg" alt="" width="34" height="34">Volta</a>
  <h1>Đăng nhập quản trị</h1>
  <?php if ($error): ?><p class="flash flash-error" role="alert"><?= e($error) ?></p><?php endif ?>
  <form method="post" action="/quan-tri/dang-nhap">
    <?= csrf_field() ?>
    <label for="username">Tên đăng nhập</label>
    <input id="username" name="username" autocomplete="username" maxlength="40" required value="<?= e($username) ?>">
    <label for="password">Mật khẩu</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required>
    <button class="btn">Đăng nhập</button>
  </form>
</main>
