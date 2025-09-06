<?php
require_once __DIR__ . '/../src/auth.php';
require_admin(); // Only admin can access
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/csrf.php';

// Handle POST (add new user)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    verify_csrf(); // Check CSRF

    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $balance   = (float) ($_POST['balance'] ?? 0);
    $is_admin  = isset($_POST['is_admin']) ? 1 : 0;

    if (!$full_name || !$email || !$password) {
        flash_set('error', 'Full name, email, and password are required.');
        redirect('admin.php');
    }

    // Check for duplicate email
    $check = db()->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    $check->store_result();
    if ($check->num_rows > 0) {
        flash_set('error', 'Email already exists.');
        redirect('admin.php');
    }

    // Hash password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Insert user
    $stmt = db()->prepare("INSERT INTO users (full_name,email,password_hash,balance,is_admin) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssdi", $full_name, $email, $password_hash, $balance, $is_admin);
    try {
        $stmt->execute();
        flash_set('success', 'User added successfully.');
    } catch (Exception $e) {
        flash_set('error', 'Error adding user: ' . $e->getMessage());
    }
    redirect('admin.php');
}

// Handle deposit approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_deposit'])) {
    verify_csrf();
    $deposit_id = intval($_POST['deposit_id']);
    $action = $_POST['action'] ?? '';
    $mysqli = db();
    // Get deposit info
    $stmt = $mysqli->prepare('SELECT user_id, amount FROM transactions WHERE id = ? AND type = "deposit" AND status = "pending"');
    $stmt->bind_param('i', $deposit_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 1) {
        $stmt->bind_result($user_id, $amount);
        $stmt->fetch();
        $stmt->close();
        if ($action === 'approve') {
            $mysqli->begin_transaction();
            try {
                // Mark as completed
                $stmt = $mysqli->prepare('UPDATE transactions SET status = "completed" WHERE id = ?');
                $stmt->bind_param('i', $deposit_id);
                $stmt->execute();
                $stmt->close();
                // Add to user balance
                $stmt = $mysqli->prepare('UPDATE users SET balance = balance + ? WHERE id = ?');
                $stmt->bind_param('di', $amount, $user_id);
                $stmt->execute();
                $stmt->close();
                $mysqli->commit();
                flash_set('success', 'Deposit approved and balance updated.');
            } catch (Exception $e) {
                $mysqli->rollback();
                flash_set('error', 'Error approving deposit: ' . $e->getMessage());
            }
        } elseif ($action === 'reject') {
            $stmt = $mysqli->prepare('UPDATE transactions SET status = "failed" WHERE id = ?');
            $stmt->bind_param('i', $deposit_id);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Deposit rejected.');
        }
    } else {
        flash_set('error', 'Deposit not found or already processed.');
    }
    redirect('admin.php');
}
// Handle withdrawal approval/rejection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_withdrawal'])) {
    verify_csrf();
    $withdrawal_id = intval($_POST['withdrawal_id']);
    $action = $_POST['action'] ?? '';
    $mysqli = db();
    // Get withdrawal info
    $stmt = $mysqli->prepare('SELECT user_id, amount FROM transactions WHERE id = ? AND type = "withdrawal" AND status = "pending"');
    $stmt->bind_param('i', $withdrawal_id);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows === 1) {
        $stmt->bind_result($user_id, $amount);
        $stmt->fetch();
        $stmt->close();
        if ($action === 'approve') {
            $mysqli->begin_transaction();
            try {
                // Mark as completed
                $stmt = $mysqli->prepare('UPDATE transactions SET status = "completed" WHERE id = ?');
                $stmt->bind_param('i', $withdrawal_id);
                $stmt->execute();
                $stmt->close();
                // Deduct from user balance
                $stmt = $mysqli->prepare('UPDATE users SET balance = balance - ? WHERE id = ?');
                $stmt->bind_param('di', $amount, $user_id);
                $stmt->execute();
                $stmt->close();
                $mysqli->commit();
                flash_set('success', 'Withdrawal approved and balance updated.');
            } catch (Exception $e) {
                $mysqli->rollback();
                flash_set('error', 'Error approving withdrawal: ' . $e->getMessage());
            }
        } elseif ($action === 'reject') {
            $stmt = $mysqli->prepare('UPDATE transactions SET status = "failed" WHERE id = ?');
            $stmt->bind_param('i', $withdrawal_id);
            $stmt->execute();
            $stmt->close();
            flash_set('success', 'Withdrawal rejected.');
        }
    } else {
        flash_set('error', 'Withdrawal not found or already processed.');
    }
    redirect('admin.php');
}
// Fetch last 10 pending deposits
$pending_deposits = db()->query('SELECT t.id, t.user_id, u.full_name, t.amount, t.created_at FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.type = "deposit" AND t.status = "pending" ORDER BY t.created_at DESC LIMIT 10')->fetch_all(MYSQLI_ASSOC);

// Fetch last 10 pending withdrawals
$pending_withdrawals = db()->query('SELECT t.id, t.user_id, u.full_name, t.amount, t.created_at FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.type = "withdrawal" AND t.status = "pending" ORDER BY t.created_at DESC LIMIT 10')->fetch_all(MYSQLI_ASSOC);

// Fetch all users
$result = db()->query("SELECT id, full_name, email, balance, is_admin, created_at FROM users ORDER BY created_at DESC");
$users = $result->fetch_all(MYSQLI_ASSOC);
?>

<?php include __DIR__ . '/../templates/header.php'; ?>

<div style="max-width:900px;margin:0 auto;">
    <h2>Admin Panel - Users</h2>
    <a href="dashboard.php" class="btn" style="margin-bottom:1.2rem;">&larr; Back to Dashboard</a>
    <?php if ($flash = flash_get()): ?>
        <div class="flash <?=h($flash['type'])?>"><?=h($flash['msg'])?></div>
    <?php endif; ?>

    <!-- Add User Form -->
    <h3>Add New User</h3>
    <form method="POST">
        <input type="hidden" name="csrf" value="<?=h(get_csrf_token())?>">
        <label>Full Name:</label><br>
        <input type="text" name="full_name" required><br>

        <label>Email:</label><br>
        <input type="email" name="email" required><br>

        <label>Password:</label><br>
        <input type="password" name="password" required><br>

        <label>Balance:</label><br>
        <input type="number" name="balance" step="0.01" value="0.00"><br>

        <label>Admin?</label>
        <input type="checkbox" name="is_admin"><br><br>

        <button type="submit" name="add_user">Add User</button>
    </form>

    <!-- Pending Deposits Section -->
    <h3>Pending Deposit Approvals (Last 10)</h3>
    <div style="overflow-x:auto;">
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Amount</th>
                <th>Requested At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pending_deposits as $dep): ?>
                <tr>
                    <td><?=h($dep['id'])?></td>
                    <td><?=h($dep['full_name'])?> (ID: <?=h($dep['user_id'])?>)</td>
                    <td><?=money($dep['amount'])?></td>
                    <td><?=h($dep['created_at'])?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?=h(get_csrf_token())?>">
                            <input type="hidden" name="deposit_id" value="<?=h($dep['id'])?>">
                            <button type="submit" name="approve_deposit" value="1" name="action" value="approve">Approve</button>
                            <button type="submit" name="approve_deposit" value="1" name="action" value="reject" style="background:#e74c3c;color:#fff;">Reject</button>
                            <input type="hidden" name="action" value="approve">
                        </form>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?=h(get_csrf_token())?>">
                            <input type="hidden" name="deposit_id" value="<?=h($dep['id'])?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" name="approve_deposit" value="1" style="background:#e74c3c;color:#fff;">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Pending Withdrawals Section -->
    <h3>Pending Withdrawal Approvals (Last 10)</h3>
    <div style="overflow-x:auto;">
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>ID</th>
                <th>User</th>
                <th>Amount</th>
                <th>Requested At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pending_withdrawals as $w): ?>
                <tr>
                    <td><?=h($w['id'])?></td>
                    <td><?=h($w['full_name'])?> (ID: <?=h($w['user_id'])?>)</td>
                    <td><?=money($w['amount'])?></td>
                    <td><?=h($w['created_at'])?></td>
                    <td>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?=h(get_csrf_token())?>">
                            <input type="hidden" name="withdrawal_id" value="<?=h($w['id'])?>">
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" name="approve_withdrawal" value="1">Approve</button>
                        </form>
                        <form method="post" style="display:inline;">
                            <input type="hidden" name="csrf" value="<?=h(get_csrf_token())?>">
                            <input type="hidden" name="withdrawal_id" value="<?=h($w['id'])?>">
                            <input type="hidden" name="action" value="reject">
                            <button type="submit" name="approve_withdrawal" value="1" style="background:#e74c3c;color:#fff;">Reject</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <!-- Users Table -->
    <h3>All Users</h3>
    <div style="overflow-x:auto;">
    <table border="1" cellpadding="5">
        <thead>
            <tr>
                <th>ID</th>
                <th>Full Name</th>
                <th>Email</th>
                <th>Balance</th>
                <th>Admin</th>
                <th>Created At</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td><?=h($u['id'])?></td>
                    <td><?=h($u['full_name'])?></td>
                    <td><?=h($u['email'])?></td>
                    <td><?=money($u['balance'])?></td>
                    <td><?= $u['is_admin'] ? 'Yes' : 'No' ?></td>
                    <td><?=h($u['created_at'])?></td>
                    <td><a href="admin_edit.php?id=<?=h($u['id'])?>" class="btn">Edit</a></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php include __DIR__ . '/../templates/footer.php'; ?>
