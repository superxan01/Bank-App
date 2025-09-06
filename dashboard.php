<?php
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../templates/header.php';

require_auth();
$uid = $_SESSION['uid'];

// Fetch user row
$mysqli = db();
$stmt = $mysqli->prepare('SELECT full_name, balance FROM users WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$stmt->bind_result($full_name, $balance);
$stmt->fetch();
$stmt->close();

// Fetch 10 most recent transactions
$stmt = $mysqli->prepare('SELECT created_at, type, amount, status FROM transactions WHERE user_id = ? ORDER BY created_at DESC LIMIT 10');
$stmt->bind_param('i', $uid);
$stmt->execute();
$stmt->bind_result($created_at, $type, $amount, $status);
$transactions = [];
while ($stmt->fetch()) {
    $transactions[] = [
        'created_at' => $created_at,
        'type' => $type,
        'amount' => $amount,
        'status' => $status
    ];
}
$stmt->close();
?>
<div style="max-width:600px;margin:0 auto;">
    <h2 style="margin-bottom:1.5rem;">Hello, <?php echo h($full_name); ?>!</h2>
    <div class="auth-card" style="margin-bottom:2rem;text-align:center;">
        <div style="font-size:1.1rem;color:#888;">Account Balance</div>
        <div style="font-size:2.2rem;font-weight:bold;margin-top:0.3rem;">₦<?php echo h(money($balance)); ?></div>
        <div style="margin-top:1.2rem;">
            <a href="deposit.php" class="btn" style="margin-right:0.5rem;">Deposit</a>
            <a href="withdraw.php" class="btn">Withdraw</a>
        </div>
    </div>
    <h3 style="margin-bottom:1rem;">Recent Transactions</h3>
    <?php if (count($transactions) === 0): ?>
        <div style="text-align:center;color:#888;">No transactions found.</div>
    <?php else: ?>
    <div style="overflow-x:auto;">
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($transactions as $tx): ?>
            <tr>
                <td><?php echo h(date('Y-m-d H:i', strtotime($tx['created_at']))); ?></td>
                <td><?php echo h(ucfirst($tx['type'])); ?></td>
                <td><?php echo h(money($tx['amount'])); ?></td>
                <td><span class="badge <?php echo h($tx['status']); ?>"><?php echo h(ucfirst($tx['status'])); ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../templates/footer.php'; ?>
