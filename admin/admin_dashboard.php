<?php
session_start();

// --- CSRF TOKEN ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// --- LOGOUT LOGIC ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: admin_login.php");
    exit();
}

// --- AUTH CHECK ---
if (!isset($_SESSION['admin_id'])) {
    header("Location: admin_login.php");
    exit();
}

// --- DATABASE CONNECTION ---
$servername = "localhost"; $username = "root"; $password = ""; $dbname = "bankpbl";
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Use exceptions and emulate prepares off for safety
    $conn->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch(PDOException $e) { die("Database Connection Failed: " . $e->getMessage()); }

// Function to generate a unique account number
function generateAccountNumber($conn) {
    // Ensure uniqueness by checking DB
    do {
        $acc = date('Y') . mt_rand(100000, 999999);
        $stmt = $conn->prepare("SELECT COUNT(*) FROM customers WHERE account_number = :acc");
        $stmt->execute(['acc' => $acc]);
        $count = $stmt->fetchColumn();
    } while($count > 0);
    return $acc;
}

// --- ADMIN ACTIONS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $_SESSION['flash_message'] = "Invalid CSRF Token. Request Denied.";
        $_SESSION['flash_message_type'] = 'error';
    } else {
        try {
            $message = '';

            // Use transaction only around multi-step DB ops
            // Add New Customer
            if(isset($_POST['add_customer'])) {
                $conn->beginTransaction();
                $account_number = generateAccountNumber($conn);
                $default_pin = '1234';
                $hashed_pin = password_hash($default_pin, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("INSERT INTO customers (account_number, full_name, email, phone_number, address, dob, pin, gender, id_type, id_number, marital_status, nationality, balance, status, created_at) VALUES (:acc_no, :name, :email, :phone, :addr, :dob, :pin, 'Not Specified', 'N/A', 'N/A', 'Single', 'Indian', 0, 'active', NOW())");
                $stmt->execute([
                    'acc_no' => $account_number,
                    'name' => $_POST['full_name'],
                    'email' => $_POST['email'],
                    'phone' => $_POST['phone_number'],
                    'addr' => $_POST['address'],
                    'dob' => $_POST['dob'],
                    'pin' => $hashed_pin
                ]);
                $conn->commit();
                $message = "New customer added. Account No: $account_number, Default PIN: 1234.";
            }

            // Block User
            if (isset($_POST['block_user'])) {
                $conn->beginTransaction();
                $stmt = $conn->prepare("UPDATE customers SET status = 'blocked' WHERE id = :id");
                $stmt->execute(['id' => $_POST['user_id']]);
                $conn->commit();
                $message = 'User has been blocked.';
            }
            // Unblock User
            if (isset($_POST['unblock_user'])) {
                $conn->beginTransaction();
                $stmt = $conn->prepare("UPDATE customers SET status = 'active' WHERE id = :id");
                $stmt->execute(['id' => $_POST['user_id']]);
                $conn->commit();
                $message = 'User has been unblocked.';
            }

            // Approve Loan (Hardened - idempotent)
            if (isset($_POST['approve_loan'])) {
                 $loan_id = intval($_POST['loan_id']);
                 $customer_id = intval($_POST['customer_id']);
                 $amount = floatval($_POST['amount']);

                 if ($amount <= 0) {
                     throw new Exception("Invalid loan amount.");
                 }

                 // Start transaction and lock loan row to avoid race conditions
                 $conn->beginTransaction();

                 // Lock loan row
                 $stmt = $conn->prepare("SELECT id, status FROM loans WHERE id = :id FOR UPDATE");
                 $stmt->execute(['id' => $loan_id]);
                 $loanRow = $stmt->fetch(PDO::FETCH_ASSOC);
                 if (!$loanRow) {
                     throw new Exception("Loan record not found.");
                 }

                 // If already processed, don't process again
                 if (strtolower($loanRow['status']) !== 'pending') {
                     // safe rollback and throw message (or set friendly message)
                     $conn->rollBack();
                     $_SESSION['flash_message'] = "Loan #$loan_id has already been processed (status: {$loanRow['status']}).";
                     $_SESSION['flash_message_type'] = 'error';
                     // Redirect to loans page to avoid form resubmission
                     header("Location: " . $_SERVER['PHP_SELF'] . "?page=loans");
                     exit();
                 }

                 // Update loan: mark approved, set outstanding balance and disbursed_at
                 $stmt = $conn->prepare("UPDATE loans SET status = 'Approved', outstanding_balance = :amount, disbursed_at = NOW() WHERE id = :id");
                 $stmt->execute(['amount' => $amount, 'id' => $loan_id]);

                 // Credit customer's account
                 $stmt = $conn->prepare("UPDATE customers SET balance = balance + :amount WHERE id = :id");
                 $stmt->execute(['amount' => $amount, 'id' => $customer_id]);

                 // Insert transaction with loan reference in details
                 $details = "Loan Disbursed (Loan ID: $loan_id)";
                 $stmt = $conn->prepare("INSERT INTO transactions (customer_id, transaction_type, amount, details, transaction_date) VALUES (:cid, 'Loan Disbursement', :amount, :details, NOW())");
                 $stmt->execute(['cid' => $customer_id, 'amount' => $amount, 'details' => $details]);

                 $conn->commit();
                 $message = 'Loan approved and amount credited.';
            }

            // Reject Loan
            if (isset($_POST['reject_loan'])) {
                 $conn->beginTransaction();
                 $stmt = $conn->prepare("UPDATE loans SET status = 'Rejected' WHERE id = :id");
                 $stmt->execute(['id' => $_POST['loan_id']]);
                 $conn->commit();
                 $message = 'Loan application has been rejected.';
            }

            // Close Ticket
            if (isset($_POST['close_ticket'])) {
                 $conn->beginTransaction();
                 $stmt = $conn->prepare("UPDATE support_tickets SET status = 'Closed' WHERE id = :id");
                 $stmt->execute(['id' => $_POST['ticket_id']]);
                 $conn->commit();
                 $message = 'Support ticket has been closed.';
            }

            // Reset User PIN
            if (isset($_POST['reset_pin'])) {
                $user_id = intval($_POST['user_id']);
                $new_pin = $_POST['new_pin'];
                if(strlen($new_pin) != 4 || !is_numeric($new_pin)) {
                    throw new Exception("PIN must be exactly 4 digits.");
                }
                $hashed_pin = password_hash($new_pin, PASSWORD_DEFAULT);
                $conn->beginTransaction();
                $stmt = $conn->prepare("UPDATE customers SET pin = :pin WHERE id = :id");
                $stmt->execute(['pin' => $hashed_pin, 'id' => $user_id]);
                $conn->commit();
                $message = "User's PIN has been reset successfully.";
            }

            // If we got a message set success flash
            if (!empty($message)) {
                $_SESSION['flash_message'] = $message;
                $_SESSION['flash_message_type'] = 'success';
            }

        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $_SESSION['flash_message'] = "An error occurred: " . $e->getMessage();
            $_SESSION['flash_message_type'] = 'error';
        }
    }

    // After any POST action redirect to clear POST and avoid form re-submission.
    // Prefer landing back on the loans page if loan action, otherwise current page.
    $redirectPage = 'dashboard';
    if (!empty($_GET['page'])) $redirectPage = $_GET['page'];
    // If we performed loan actions, prefer loans page
    if (isset($_POST['approve_loan']) || isset($_POST['reject_loan'])) $redirectPage = 'loans';
    header("Location: " . $_SERVER['PHP_SELF'] . "?page=" . $redirectPage);
    exit();
}

// --- PAGE ROUTING & DATA FETCHING ---
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

$stats = [];
$users = $transactions = $loans = $active_loans = $tickets = [];

if ($page == 'dashboard') {
    $stats['total_users'] = $conn->query("SELECT count(*) FROM customers")->fetchColumn();
    $stats['total_balance'] = $conn->query("SELECT IFNULL(SUM(balance),0) FROM customers")->fetchColumn();
    $stats['pending_loans'] = $conn->query("SELECT count(*) FROM loans WHERE LOWER(status)='pending'")->fetchColumn();
    $stats['open_tickets'] = $conn->query("SELECT count(*) FROM support_tickets WHERE LOWER(status)='open'")->fetchColumn();
}

if ($page == 'users') {
    $search_query = "";
    $params = [];
    if (!empty($_GET['search'])) {
        $search_term = '%' . $_GET['search'] . '%';
        $search_query = "WHERE full_name LIKE :term OR account_number LIKE :term ";
        $params['term'] = $search_term;
    }
    $stmt = $conn->prepare("SELECT id, full_name, email, account_number, IFNULL(balance,0) as balance, status, created_at FROM customers $search_query ORDER BY id DESC");
    $stmt->execute($params);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($page == 'transactions') {
    $transactions = $conn->query("SELECT t.id, c.full_name, t.transaction_type, t.amount, t.details, t.transaction_date FROM transactions t JOIN customers c ON t.customer_id = c.id ORDER BY t.id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

if ($page == 'loans') {
    // Fetch all loans, show customer name and loan status
    $loans = $conn->query("SELECT l.id, c.full_name, l.amount, l.outstanding_balance, l.tenure, l.status, l.created_at, l.customer_id FROM loans l JOIN customers c ON l.customer_id = c.id ORDER BY l.id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

if ($page == 'active_loans') {
    $active_loans = $conn->query("SELECT l.id, c.full_name, c.account_number, l.amount, l.outstanding_balance, l.status, l.created_at FROM loans l JOIN customers c ON l.customer_id = c.id WHERE LOWER(l.status) = 'approved' ORDER BY l.id DESC")->fetchAll(PDO::FETCH_ASSOC);
}

if ($page == 'tickets') {
    $tickets = $conn->query("SELECT st.id, c.full_name, st.subject, st.message, st.status, st.created_at FROM support_tickets st JOIN customers c ON st.customer_id = c.id ORDER BY st.id DESC")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Gemini Bank</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f8f9fa; margin: 0; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: #343a40; color: white; display: flex; flex-direction: column; padding-top: 1rem; }
        .sidebar-header { padding: 1rem 1.5rem; font-size: 1.5rem; font-weight: bold; }
        .sidebar a { color: #adb5bd; text-decoration: none; padding: 1rem 1.5rem; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #495057; color: white; }
        .main-content { flex-grow: 1; display: flex; flex-direction: column; }
        .header { background: #fff; padding: 1rem 2rem; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 1.75rem; }
        .header a.logout { background: #dc3545; color: white; padding: 0.5rem 1rem; border-radius: 5px; text-decoration: none; }
        .content { padding: 2rem; overflow-y: auto; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; }
        .stat-card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .stat-card h3 { margin-top: 0; color: #6c757d; }
        .stat-card p { font-size: 2rem; font-weight: bold; margin-bottom: 0; }
        .table-container { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-top: 2rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #dee2e6; }
        th { background-color: #f8f9fa; }
        .status-active { color: #28a745; font-weight: bold; }
        .status-blocked { color: #dc3545; font-weight: bold; }
        .status-approved { color: #28a745; font-weight: bold; }
        .action-btn { background: #007bff; color: white; border: none; padding: 0.5rem 1rem; border-radius: 5px; cursor: pointer; margin: 2px; }
        .action-btn.block { background: #dc3545; }
        .action-btn.unblock, .action-btn.approve { background: #28a745; }
        .action-btn.reject, .action-btn.pin { background: #ffc107; color: #000; }
        .action-btn.close { background: #6c757d; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 5px; }
        .message.success { background: #d4edda; color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); justify-content: center; align-items: center; }
        .modal-content { background-color: #fefefe; margin: auto; padding: 2rem; border: 1px solid #888; width: 90%; max-width: 600px; border-radius: 10px; position: relative; }
        .modal-header h2 { margin-top: 0; }
        .close { color: #aaa; position: absolute; top: 1rem; right: 1rem; font-size: 28px; font-weight: bold; cursor: pointer; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 5px; }
        .modal-btn { background-color: #0052cc; color: white; padding: 12px 20px; border: none; cursor: pointer; width: 100%; border-radius: 5px; font-size: 1rem; }
        .toolbar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">Gemini Bank</div>
        <a href="?page=dashboard" class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
        <a href="?page=users" class="<?php echo $page == 'users' ? 'active' : ''; ?>">Users</a>
        <a href="?page=transactions" class="<?php echo $page == 'transactions' ? 'active' : ''; ?>">Transactions</a>
        <a href="?page=loans" class="<?php echo $page == 'loans' ? 'active' : ''; ?>">All Loans</a>
        <a href="?page=active_loans" class="<?php echo $page == 'active_loans' ? 'active' : ''; ?>">Active Loans</a>
        <a href="?page=tickets" class="<?php echo $page == 'tickets' ? 'active' : ''; ?>">Support Tickets</a>
    </div>

    <div class="main-content">
        <div class="header"><h1><?php echo ucwords(str_replace('_', ' ', $page)); ?></h1><a href="?logout=1" class="logout">Logout</a></div>
        <div class="content">
            <?php if (!empty($_SESSION['flash_message'])): ?>
                <div class="message <?php echo $_SESSION['flash_message_type']; ?>"><?php echo htmlspecialchars($_SESSION['flash_message']); ?></div>
                <?php unset($_SESSION['flash_message'], $_SESSION['flash_message_type']); ?>
            <?php endif; ?>

            <?php if ($page == 'dashboard'): ?>
                <div class="stats-grid">
                    <div class="stat-card"><h3>Total Users</h3><p><?php echo $stats['total_users']; ?></p></div>
                    <div class="stat-card"><h3>Total Bank Balance</h3><p>₹<?php echo number_format($stats['total_balance'], 2); ?></p></div>
                    <div class="stat-card"><h3>Pending Loans</h3><p><?php echo $stats['pending_loans']; ?></p></div>
                    <div class="stat-card"><h3>Open Tickets</h3><p><?php echo $stats['open_tickets']; ?></p></div>
                </div>
            <?php elseif ($page == 'users'): ?>
                <div class="table-container">
                    <div class="toolbar">
                        <form method="get"><input type="hidden" name="page" value="users"><input type="text" name="search" placeholder="Search by Name or Account..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>"><button type="submit">Search</button></form>
                        <button class="action-btn" onclick="openModal('addUserModal')">Add New Customer</button>
                    </div>
                    <table>
                        <tr><th>ID</th><th>Naam</th><th>Account No.</th><th>Balance</th><th>Status</th><th>Actions</th></tr>
                        <?php foreach($users as $user): ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($user['account_number']); ?></td>
                            <td>₹<?php echo number_format($user['balance'], 2); ?></td>
                            <td><span class="status-<?php echo htmlspecialchars(strtolower($user['status'])); ?>"><?php echo ucfirst($user['status']); ?></span></td>
                            <td>
                                <form method="post" style="display:inline-block;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <?php if (strtolower($user['status']) == 'active'): ?>
                                        <button type="submit" name="block_user" class="action-btn block">Block</button>
                                    <?php else: ?>
                                        <button type="submit" name="unblock_user" class="action-btn unblock">Unblock</button>
                                    <?php endif; ?>
                                </form>
                                <button class="action-btn pin" onclick="openResetPinModal('<?php echo $user['id']; ?>', '<?php echo htmlspecialchars($user['full_name']); ?>')">Reset PIN</button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php elseif ($page == 'transactions'): ?>
                 <div class="table-container">
                    <table>
                        <tr><th>ID</th><th>Customer</th><th>Type</th><th>Amount</th><th>Details</th><th>Date</th></tr>
                        <?php foreach($transactions as $t): ?>
                        <tr>
                            <td><?php echo $t['id']; ?></td>
                            <td><?php echo htmlspecialchars($t['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_type']); ?></td>
                            <td>₹<?php echo number_format($t['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($t['details']); ?></td>
                            <td><?php echo date('d M Y, h:i A', strtotime($t['transaction_date'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php elseif ($page == 'loans'): ?>
                 <div class="table-container">
                    <table>
                        <tr><th>ID</th><th>Customer</th><th>Amount</th><th>Outstanding</th><th>Tenure</th><th>Status</th><th>Actions</th></tr>
                         <?php foreach($loans as $loan): ?>
                        <tr>
                            <td><?php echo $loan['id']; ?></td>
                            <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                            <td>₹<?php echo number_format($loan['amount'], 2); ?></td>
                            <td>₹<?php echo number_format($loan['outstanding_balance'] ?? 0, 2); ?></td>
                            <td><?php echo $loan['tenure']; ?> months</td>
                            <td><span class="status-<?php echo strtolower($loan['status']); ?>"><?php echo $loan['status']; ?></span></td>
                            <td>
                                <?php if (strtolower($loan['status']) == 'pending'): ?>
                                <form method="post" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                    <input type="hidden" name="loan_id" value="<?php echo $loan['id']; ?>">
                                    <input type="hidden" name="customer_id" value="<?php echo $loan['customer_id']; ?>">
                                    <input type="hidden" name="amount" value="<?php echo $loan['amount']; ?>">
                                    <button type="submit" name="approve_loan" class="action-btn approve">Approve</button>
                                    <button type="submit" name="reject_loan" class="action-btn reject">Reject</button>
                                </form>
                                <?php else: ?>
                                    <!-- Show quick link to active loans or view details -->
                                    <a href="?page=active_loans" class="action-btn">View Active</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php elseif ($page == 'active_loans'): ?>
                 <div class="table-container">
                    <h3>All Active Loans</h3>
                    <table>
                        <tr><th>Customer Name</th><th>Account No.</th><th>Loan Amount</th><th>Outstanding</th><th>Status</th></tr>
                        <?php if(empty($active_loans)): ?><tr><td colspan="5" style="text-align:center;">No active loans found.</td></tr><?php endif; ?>
                        <?php foreach($active_loans as $loan): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($loan['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($loan['account_number']); ?></td>
                            <td>₹<?php echo number_format($loan['amount'], 2); ?></td>
                            <td>₹<?php echo number_format($loan['outstanding_balance'] ?? 0, 2); ?></td>
                            <td><span class="status-<?php echo strtolower($loan['status']); ?>"><?php echo $loan['status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php elseif ($page == 'tickets'): ?>
                 <div class="table-container">
                    <table>
                        <tr><th>ID</th><th>Customer</th><th>Subject</th><th>Status</th><th>Actions</th></tr>
                        <?php foreach($tickets as $ticket): ?>
                        <tr>
                            <td><?php echo $ticket['id']; ?></td>
                            <td><?php echo htmlspecialchars($ticket['full_name']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                            <td><span class="status-<?php echo strtolower($ticket['status']); ?>"><?php echo $ticket['status']; ?></span></td>
                            <td>
                                 <button class="action-btn" onclick="openTicketModal(<?php echo htmlspecialchars(json_encode($ticket), ENT_QUOTES, 'UTF-8'); ?>)">View</button>
                                 <?php if (strtolower($ticket['status']) == 'open'): ?>
                                 <form method="post" style="display:inline;"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>"><input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>"><button type="submit" name="close_ticket" class="action-btn close">Close</button></form>
                                 <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modals -->
    <div id="ticketModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('ticketModal')">&times;</span><div class="modal-header"><h2 id="modal_subject"></h2></div><div class="modal-body"><p><strong>Customer:</strong> <span id="modal_customer"></span></p><p><strong>Status:</strong> <span id="modal_status"></span></p><p><strong>Message:</strong></p><p id="modal_message"></p></div></div></div>
    <div id="resetPinModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('resetPinModal')">&times;</span><div class="modal-header"><h2>Reset PIN for <span id="reset_pin_user_name"></span></h2></div><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>"><input type="hidden" name="user_id" id="reset_pin_user_id"><div class="form-group"><label for="new_pin">New 4-Digit PIN</label><input type="password" id="new_pin" name="new_pin" required maxlength="4" pattern="\d{4}"></div><button type="submit" name="reset_pin" class="modal-btn">Set New PIN</button></form></div></div>

    <div id="addUserModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addUserModal')">&times;</span>
            <div class="modal-header"><h2>Add New Customer</h2></div>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
                <div class="form-group"><label>Phone Number</label><input type="text" name="phone_number" required></div>
                <div class="form-group"><label>Address</label><input type="text" name="address" required></div>
                <div class="form-group"><label>Date of Birth</label><input type="date" name="dob" required></div>
                <button type="submit" name="add_customer" class="modal-btn">Add Customer</button>
            </form>
        </div>
    </div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(function(modal) {
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            });
        }

        function openTicketModal(ticket) {
            document.getElementById('modal_subject').innerText = ticket.subject;
            document.getElementById('modal_customer').innerText = ticket.full_name;
            document.getElementById('modal_status').innerText = ticket.status;
            document.getElementById('modal_message').innerText = ticket.message;
            openModal('ticketModal');
        }
        function openResetPinModal(userId, userName) {
            document.getElementById('reset_pin_user_id').value = userId;
            document.getElementById('reset_pin_user_name').innerText = userName;
            openModal('resetPinModal');
        }
    </script>
</body>
</html>
