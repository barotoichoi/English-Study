<main class="auth-wrap">
    <section class="auth-art">
        <a class="brand" href="index.php"><span class="brand-mark">l.</span>lingo<span class="brand-dot">.</span>lab</a>
        <div class="art-copy"><span class="eyebrow">A LITTLE EVERY DAY ✳</span><h1>Thêm một ngôn ngữ,<br><em>thêm một phiên bản</em><br>của bạn.</h1><p>Học tiếng Anh và tiếng Trung theo nhịp riêng. Chậm một chút cũng được, miễn là mình vẫn tiến lên.</p></div>
        <div class="art-note"><span>✳</span><div><b>Keep showing up.</b><small>Hôm nay học một từ mới nhé?</small></div><span class="note-emoji">☁️</span></div>
        <div class="float float-one">你好!</div><div class="float float-two">hello ✨</div><span class="art-orbit orbit-one"></span><span class="art-orbit orbit-two"></span>
    </section>
    <section class="auth-panel">
        <div class="auth-inner">
            <span class="mobile-brand">lingo<span>.</span>lab</span>
            <span class="eyebrow violet">YOUR NEXT CHAPTER STARTS HERE</span>
            <h2>Chào bạn 👋</h2>
            <p class="muted">Đăng nhập để tiếp tục hành trình học ngôn ngữ.</p>
            <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <div class="auth-tabs">
                <button class="auth-tab <?= $authTab === 'login' ? 'active' : '' ?>" data-form="login-form">Đăng nhập</button>
                <button class="auth-tab <?= $authTab === 'register' ? 'active' : '' ?>" data-form="register-form">Tạo tài khoản</button>
                <button class="auth-tab <?= $authTab === 'recovery' ? 'active' : '' ?>" data-form="recovery-form">Tìm tài khoản</button>
            </div>
            <form id="login-form" class="auth-form <?= $authTab === 'login' ? '' : 'hidden' ?>" method="post">
                <input type="hidden" name="action" value="login">
                <label>Email hoặc số điện thoại<input type="text" name="identity" autocomplete="username" placeholder="ban@email.com hoặc 09..." required></label>
                <label>Mật khẩu<input type="password" name="password" autocomplete="current-password" placeholder="Ít nhất 6 ký tự" minlength="6" required></label>
                <button class="button primary full">Vào học thôi <span>↗</span></button>
            </form>
            <form id="register-form" class="auth-form <?= $authTab === 'register' ? '' : 'hidden' ?>" method="post">
                <input type="hidden" name="action" value="register">
                <label>Tên bạn muốn dùng<input name="name" autocomplete="name" placeholder="Tên thật dễ thương" required></label>
                <label>Email của bạn<input type="email" name="email" autocomplete="email" placeholder="ban@email.com" required></label>
                <label>Số điện thoại<input type="tel" name="phone" autocomplete="tel" placeholder="+84... hoặc 09..." required></label>
                <label>Mật khẩu<input type="password" name="password" autocomplete="new-password" placeholder="Ít nhất 6 ký tự" minlength="6" required></label>
                <button class="button primary full">Tạo tài khoản <span>↗</span></button>
            </form>
            <form id="recovery-form" class="auth-form <?= $authTab === 'recovery' ? '' : 'hidden' ?>" method="post">
                <input type="hidden" name="action" value="find_account">
                <p class="muted">Nhập số điện thoại đã đăng ký để tìm tài khoản. Vì chưa có dịch vụ SMS, đổi mật khẩu sẽ thực hiện sau khi đăng nhập bằng mật khẩu hiện tại.</p>
                <label>Số điện thoại<input type="tel" name="phone" autocomplete="tel" value="<?= htmlspecialchars($recoveryPhone, ENT_QUOTES, 'UTF-8') ?>" placeholder="+84... hoặc 09..." required></label>
                <button class="button primary full">Tìm tài khoản <span>⌕</span></button>
                <?php if ($recoveryNotice): ?><div class="recovery-result"><?= htmlspecialchars($recoveryNotice, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            </form>
            <p class="auth-foot">Một tài khoản nhỏ, một hành trình dài hơn <span>✦</span><br><a href="index.php">Tiếp tục học không cần đăng nhập ↗</a></p>
        </div>
    </section>
</main>
