<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/db.php';
require_admin();
$mysqli = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = intval($_POST['id'] ?? 0);
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $balance = isset($_POST['balance']) ? floatval($_POST['balance']) : 0;
    $is_admin = isset($_POST['is_admin']) ? 1 : 0;
    if (!$id || !$full_name || !$email) {
        flash_set('error', 'All fields are required.');
        redirect('admin_edit.php?id=' . $id);
    }
    $stmt = $mysqli->prepare('UPDATE users SET full_name=?, email=?, balance=?, is_admin=? WHERE id=?');
    $stmt->bind_param('ssdii', $full_name, $email, $balance, $is_admin, $id);
    $stmt->execute();
    $stmt->close();
    flash_set('success', 'User updated successfully.');
    redirect('admin.php');
}

// GET: fetch user
$id = intval($_GET['id'] ?? 0);
$stmt = $mysqli->prepare('SELECT id, full_name, email, balance, is_admin FROM users WHERE id=?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->bind_result($uid, $full_name, $email, $balance, $is_admin);
if (!$stmt->fetch()) {
    $stmt->close();
    flash_set('error', 'User not found.');
    redirect('admin.php');
}
$stmt->close();
require_once __DIR__ . '/../templates/header.php';
?>
<div class="auth-card" style="max-width:400px;margin:2rem auto;">
    <h2>Edit User</h2>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo h(get_csrf_token()); ?>">
        <input type="hidden" name="id" value="<?php echo h($uid); ?>">
        <div style="margin-bottom:1rem;">
            <label for="full_name">Full Name</label><br>
            <input type="text" id="full_name" name="full_name" value="<?php echo h($full_name); ?>" required style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <div style="margin-bottom:1rem;">
            <label for="email">Email</label><br>
            <input type="email" id="email" name="email" value="<?php echo h($email); ?>" required style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <div style="margin-bottom:1rem;">
            <label for="balance">Balance</label><br>
            <input type="number" id="balance" name="balance" min="0" step="0.01" value="<?php echo h(money($balance)); ?>" required style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <div style="margin-bottom:1rem;">
            <label><input type="checkbox" name="is_admin" value="1" <?php if ($is_admin) echo 'checked'; ?>> Admin</label>
        </div>
        <button type="submit" class="btn" style="width:100%;">Save Changes</button>
    </form>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
