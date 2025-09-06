<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/db.php';
require_auth();
$mysqli = db();
$uid = $_SESSION['uid'];

// Fetch current balance for display
$stmt = $mysqli->prepare('SELECT balance FROM users WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$stmt->bind_result($current_balance);
$stmt->fetch();
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    if ($amount == 0) {
        flash_set('error', 'Withdrawal amount must be greater than 0.');
        redirect('withdraw.php');
    }
    if ($amount > $current_balance) {
        flash_set('error', 'Insufficient funds. You cannot withdraw more than your balance.');
        // Log failed transaction
        $stmt = $mysqli->prepare('INSERT INTO transactions (user_id, type, amount, status) VALUES (?, "withdrawal", ?, "failed")');
        $stmt->bind_param('id', $uid, $amount);
        $stmt->execute();
        $stmt->close();
        redirect('withdraw.php');
    }
    try {
        $mysqli->begin_transaction();
        // Lock user row for update (optional, for consistency)
        $stmt = $mysqli->prepare('SELECT balance FROM users WHERE id = ? FOR UPDATE');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        $stmt->bind_result($balance);
        if (!$stmt->fetch()) {
            throw new Exception('User not found.');
        }
        $stmt->close();
        // Insert withdrawal as pending
        $stmt = $mysqli->prepare('INSERT INTO transactions (user_id, type, amount, status) VALUES (?, "withdrawal", ?, "pending")');
        $stmt->bind_param('id', $uid, $amount);
        $stmt->execute();
        $stmt->close();
        $mysqli->commit();
        // Send email notification to admin
        $admin_email = env('admin_email');
        $user_id = $uid;
        $subject = 'New Withdrawal Request';
        $message = "User ID: $user_id\nAmount: $amount\nA new withdrawal request has been submitted and is pending approval.";
        send_mail($admin_email, $subject, $message);
        flash_set('success', 'Withdrawal request submitted and is pending admin approval.');
        redirect('dashboard.php');
    } catch (Exception $e) {
        $mysqli->rollback();
        flash_set('error', 'Withdrawal failed: ' . h($e->getMessage()));
        redirect('withdraw.php');
    }
}

require_once __DIR__ . '/../templates/header.php';
?>
<div class="auth-card" style="max-width:400px;margin:2rem auto;">
    <h2>Withdraw Funds</h2>
    <div style="font-size:0.98rem;color:#555;margin-bottom:0.7rem;">Available balance: ₦<?php echo h(money($current_balance)); ?></div>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo h(get_csrf_token()); ?>">
        <div style="margin-bottom:1rem;">
            <label for="amount">Amount</label><br>
            <input type="number" id="amount" name="amount" min="1" step="0.01" required style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <div style="font-size:0.95rem;color:#888;margin-bottom:1.2rem;">Withdrawals require admin approval and will be processed as soon as possible.</div>
        <button type="submit" class="btn" style="width:100%;">Request Withdrawal</button>
    </form>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
