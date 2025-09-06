<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';

if (is_authed()) {
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    verify_csrf();
    if ($email && $password) {
        login($email, $password); // will redirect on success
        // If login fails, flash_set is called in login()
    } else {
        flash_set('error', 'Email and password are required.');
    }
}

require_once __DIR__ . '/../templates/header.php';
?>
<div class="auth-card">
    <h2>Sign In</h2>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo h(get_csrf_token()); ?>">
        <div style="margin-bottom:1rem;">
            <label for="email">Email</label><br>
            <input type="email" id="email" name="email" required autofocus style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <div style="margin-bottom:1rem;">
            <label for="password">Password</label><br>
            <input type="password" id="password" name="password" required style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <button type="submit" class="btn" style="width:100%;">Login</button>
    </form>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
