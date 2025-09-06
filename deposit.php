<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/db.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
    if ($amount < 1) {
        flash_set('error', 'Amount must be at least 1.00');
        redirect('deposit.php');
    }
    $uid = $_SESSION['uid'];
    $mysqli = db();
    try {
        $mysqli->begin_transaction();
        // Insert transaction as pending
        $stmt = $mysqli->prepare('INSERT INTO transactions (user_id, type, amount, status) VALUES (?, "deposit", ?, "pending")');
        $stmt->bind_param('id', $uid, $amount);
        $stmt->execute();
        $stmt->close();
        $mysqli->commit();
        // Send email notification to admin
        $admin_email = env('admin_email');
        $user_id = $uid;
        $subject = 'New Deposit Request';
        $message = "User ID: $user_id\nAmount: $amount\nA new deposit request has been submitted and is pending approval.";
        send_mail($admin_email, $subject, $message);
        flash_set('success', 'Deposit request submitted and is pending admin approval.');
        redirect('dashboard.php');
    } catch (Exception $e) {
        $mysqli->rollback();
        flash_set('error', 'Deposit failed: ' . h($e->getMessage()));
        redirect('deposit.php');
    }
}

require_once __DIR__ . '/../templates/header.php';
?>
<div class="auth-card" style="max-width:400px;margin:2rem auto;">
    <h2>Deposit Funds</h2>
    <div style="margin-bottom:1.2rem;">
        <div style="font-size:0.98rem;color:#555;margin-bottom:0.3rem;">Send USDT (TRC20) to:</div>
        <div style="font-family:monospace;background:#f4f4f4;padding:0.7rem 1rem;border-radius:5px;display:flex;align-items:center;justify-content:space-between;">
            <span id="wallet-address">TA1y2EXAMPLEADDRESS345</span>
            <button type="button" class="btn" style="font-size:0.9rem;padding:0.3rem 0.7rem;margin-left:1rem;" onclick="navigator.clipboard.writeText(document.getElementById('wallet-address').textContent)">Copy</button>
        </div>
    </div>
    <form method="post" autocomplete="off">
        <input type="hidden" name="csrf" value="<?php echo h(get_csrf_token()); ?>">
        <div style="margin-bottom:1rem;">
            <label for="amount">Amount</label><br>
            <input type="number" id="amount" name="amount" min="1" step="0.01" required style="width:100%;padding:0.5rem;margin-top:0.2rem;outline:2px solid transparent;outline-offset:2px;" onfocus="this.style.outlineColor='#4062bb'" onblur="this.style.outlineColor='transparent'">
        </div>
        <button type="submit" class="btn" style="width:100%;">Confirm Deposit</button>
    </form>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
