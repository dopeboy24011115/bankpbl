<?php
session_start();

// --- DB CONFIG ---
$servername = "localhost"; $username = "root"; $password = ""; $dbname = "bankpbl";
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) { die("Connection failed: " . $e->getMessage()); }

// --- AUTH CHECK ---
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user_id'];

// --- CSRF TOKEN ---
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// --- ACTIONS ---
$message = ''; $message_type = 'success';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $message = "Invalid request. Please try again."; $message_type = 'error';
    } else {
        $conn->beginTransaction();
        try {
            // --- DEPOSIT ---
            if (isset($_POST['deposit'])) {
                $amt = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
                if ($amt <= 0) throw new Exception("Amount must be positive.");
                $stmt = $conn->prepare("UPDATE customers SET balance = balance + :amt WHERE id=:id");
                $stmt->execute(['amt' => $amt, 'id' => $user_id]);
                $stmt = $conn->prepare("INSERT INTO transactions (customer_id, transaction_type, amount, details) VALUES (:id, 'Deposit', :amt, 'Self Deposit')");
                $stmt->execute(['id' => $user_id, 'amt' => $amt]);
                $message = "₹" . number_format($amt, 2) . " deposited successfully.";
            }

            // --- WITHDRAW & TRANSFER (WITH PIN VERIFICATION) ---
            if (isset($_POST['withdraw']) || isset($_POST['transfer'])) {
                $amt = filter_var($_POST['amount'], FILTER_VALIDATE_FLOAT);
                $pin = $_POST['pin'];

                $stmt = $conn->prepare("SELECT balance, pin FROM customers WHERE id = :id");
                $stmt->execute(['id' => $user_id]);
                $user_data = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user_data || !password_verify($pin, $user_data['pin'])) {
                    throw new Exception("Incorrect PIN.");
                }
                if ($amt <= 0 || $amt > $user_data['balance']) {
                    throw new Exception("Invalid amount or insufficient balance.");
                }

                if (isset($_POST['withdraw'])) {
                    $stmt = $conn->prepare("UPDATE customers SET balance = balance - :amt WHERE id=:id");
                    $stmt->execute(['amt' => $amt, 'id' => $user_id]);
                    $stmt = $conn->prepare("INSERT INTO transactions (customer_id, transaction_type, amount, details) VALUES (:id, 'Withdrawal', :amt, 'Self Withdrawal')");
                    $stmt->execute(['id' => $user_id, 'amt' => $amt]);
                    $message = "₹" . number_format($amt, 2) . " withdrawn successfully.";
                }

                if (isset($_POST['transfer'])) {
                    $recipient_acc = $_POST['recipient_account_number'];
                    $stmt = $conn->prepare("SELECT id, full_name FROM customers WHERE account_number=:acc AND id != :current_user_id");
                    $stmt->execute(['acc' => $recipient_acc, 'current_user_id' => $user_id]);
                    $recipient = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$recipient) throw new Exception("Invalid recipient account number.");

                    $stmt = $conn->prepare("UPDATE customers SET balance = balance - :amt WHERE id=:id");
                    $stmt->execute(['amt' => $amt, 'id' => $user_id]);
                    $stmt = $conn->prepare("UPDATE customers SET balance = balance + :amt WHERE id=:id");
                    $stmt->execute(['amt' => $amt, 'id' => $recipient['id']]);

                    $details_sender = 'To: ' . $recipient['full_name'] . ' (' . substr($recipient_acc, -4) . ')';
                    $details_recipient = 'From: ' . $_SESSION['user_full_name'] . ' (' . substr($_SESSION['user_account_number'], -4) . ')';
                    $stmt = $conn->prepare("INSERT INTO transactions (customer_id, transaction_type, amount, details) VALUES (:id, 'Transfer', :amt, :details)");
                    $stmt->execute(['id' => $user_id, 'amt' => $amt, 'details' => $details_sender]);
                    $stmt->execute(['id' => $recipient['id'], 'amt' => $amt, 'details' => $details_recipient]);
                    $message = "₹" . number_format($amt, 2) . " transferred successfully.";
                }
            }
            
            // --- UPDATE PROFILE ---
            if(isset($_POST['update_profile'])){
                $full = filter_var($_POST['full_name'], FILTER_SANITIZE_STRING);
                $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
                $phone = filter_var($_POST['phone_number'], FILTER_SANITIZE_STRING);
                $addr = filter_var($_POST['address'], FILTER_SANITIZE_STRING);
                if(!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new Exception("Invalid email address.");
                
                $stmt = $conn->prepare("UPDATE customers SET full_name=:full, email=:email, phone_number=:phone, address=:addr WHERE id=:id");
                $stmt->execute(['full'=>$full, 'email'=>$email, 'phone'=>$phone, 'addr'=>$addr, 'id'=>$user_id]);
                $_SESSION['user_full_name'] = $full; // Update session name
                $message = "Profile updated successfully.";
            }

            // --- CHANGE PIN ---
            if(isset($_POST['change_pin'])){
                $old_pin = $_POST['old_pin']; $new_pin = $_POST['new_pin']; $confirm = $_POST['confirm_pin'];
                
                $stmt = $conn->prepare("SELECT pin FROM customers WHERE id=:id");
                $stmt->execute(['id'=>$user_id]);
                $hashed = $stmt->fetchColumn();
                
                if(!password_verify($old_pin, $hashed)) throw new Exception("Incorrect Old PIN.");
                if(strlen($new_pin) != 4 || !is_numeric($new_pin)) throw new Exception("New PIN must be exactly 4 digits.");
                if($new_pin !== $confirm) throw new Exception("New PINs do not match.");
                
                $stmt = $conn->prepare("UPDATE customers SET pin=:pin WHERE id=:id");
                $stmt->execute(['pin'=>password_hash($new_pin, PASSWORD_DEFAULT), 'id'=>$user_id]);
                $message="PIN updated successfully.";
            }

            if (isset($_POST['apply_loan'])) {
                $amt = (float)$_POST['loan_amount']; $tenure = (int)$_POST['loan_tenure'];
                if($amt <= 0 || $tenure <= 0) throw new Exception("Invalid loan details.");
                $stmt = $conn->prepare("INSERT INTO loans (customer_id,amount,tenure,status) VALUES (:id,:amt,:tenure,'Pending')");
                $stmt->execute(['id'=>$user_id,'amt'=>$amt,'tenure'=>$tenure]);
                $message="Loan application submitted successfully.";
            }
            if (isset($_POST['submit_ticket'])) {
                $sub = $_POST['subject']; $msg_t = $_POST['message'];
                if(empty($sub) || empty($msg_t)) throw new Exception("Subject & message required.");
                $stmt = $conn->prepare("INSERT INTO support_tickets (customer_id,subject,message) VALUES (:id,:sub,:msg)");
                $stmt->execute(['id'=>$user_id,'sub'=>$sub,'msg'=>$msg_t]);
                $message="Ticket submitted successfully.";
            }

            $conn->commit();
        } catch (Exception $e) {
            if ($conn->inTransaction()) $conn->rollBack();
            $message = "Error: " . $e->getMessage();
            $message_type = 'error';
        }
    }
}

// --- LOGOUT ---
if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// --- PAGE ROUTING & DATA FETCHING ---
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$user = $conn->query("SELECT * FROM customers WHERE id = $user_id")->fetch(PDO::FETCH_ASSOC);
if ($page == 'dashboard') {
    $transactions = $conn->query("SELECT * FROM transactions WHERE customer_id = $user_id ORDER BY transaction_date DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
} elseif ($page == 'transactions') {
    $transactions = $conn->query("SELECT * FROM transactions WHERE customer_id = $user_id ORDER BY transaction_date DESC")->fetchAll(PDO::FETCH_ASSOC);
} elseif ($page == 'my_loans') {
    $loans = $conn->query("SELECT * FROM loans WHERE customer_id = $user_id ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} elseif ($page == 'my_tickets') {
    $tickets = $conn->query("SELECT * FROM support_tickets WHERE customer_id = $user_id ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Customer Dashboard - Gemini Bank</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; background-color: #f8f9fa; margin: 0; display: flex; height: 100vh; }
        .sidebar { width: 250px; background: #0052cc; color: white; display: flex; flex-direction: column; padding-top: 1rem; }
        .sidebar-header { padding: 1rem 1.5rem; font-size: 1.5rem; font-weight: bold; }
        .sidebar a { color: #e9ecef; text-decoration: none; padding: 1rem 1.5rem; display: block; }
        .sidebar a:hover, .sidebar a.active { background: #0041a3; color: white; }
        .main-content { flex-grow: 1; display: flex; flex-direction: column; }
        .header { background: #fff; padding: 1rem 2rem; border-bottom: 1px solid #dee2e6; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 1.75rem; }
        .header a.logout { background: #dc3545; color: white; padding: 0.5rem 1rem; border-radius: 5px; text-decoration: none; }
        .content { padding: 2rem; overflow-y: auto; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; }
        .stat-card { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .stat-card h3 { margin-top: 0; color: #6c757d; }
        .stat-card p { font-size: 2rem; font-weight: bold; margin-bottom: 0; color: #0052cc; }
        .table-container { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-top: 2rem; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 1rem; text-align: left; border-bottom: 1px solid #dee2e6; }
        th { background-color: #f8f9fa; }
        .action-btn { background: #007bff; color: white; border: none; padding: 0.7rem 1.2rem; border-radius: 5px; cursor: pointer; display: block; width: 100%; text-align: center; text-decoration: none; margin-bottom: 0.5rem; }
        .action-btn.secondary { background-color: #6c757d; }
        .message { padding: 1rem; margin-bottom: 1rem; border-radius: 5px; }
        .message.success { background: #d4edda; color: #155724; }
        .message.error { background: #f8d7da; color: #721c24; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; overflow: auto; background-color: rgba(0,0,0,0.6); justify-content: center; align-items: center; }
        .modal-content { background-color: #fefefe; margin: auto; padding: 2rem; border: 1px solid #888; width: 90%; max-width: 500px; border-radius: 10px; position: relative; }
        .close { color: #aaa; float: right; font-size: 28px; font-weight: bold; cursor: pointer; }
        .form-group { margin-bottom: 1rem; }
        .form-group label { display: block; margin-bottom: 5px; }
        .form-group input, .form-group textarea { width: 100%; padding: 10px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 5px; }
        .modal-btn { background-color: #0052cc; color: white; padding: 12px 20px; border: none; cursor: pointer; width: 100%; border-radius: 5px; font-size: 1rem; }
        .status-pending { color: #ffc107; font-weight: bold; }
        .status-approved { color: #28a745; font-weight: bold; }
        .status-rejected { color: #dc3545; font-weight: bold; }
        .status-open { color: #17a2b8; font-weight: bold; }
        .status-closed { color: #6c757d; font-weight: bold; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="sidebar-header">Gemini Bank</div>
        <a href="?page=dashboard" class="<?php echo $page == 'dashboard' ? 'active' : ''; ?>">Dashboard</a>
        <a href="?page=transactions" class="<?php echo $page == 'transactions' ? 'active' : ''; ?>">All Transactions</a>
        <a href="?page=my_loans" class="<?php echo $page == 'my_loans' ? 'active' : ''; ?>">My Loans</a>
        <a href="?page=my_tickets" class="<?php echo $page == 'my_tickets' ? 'active' : ''; ?>">My Tickets</a>
        <a href="?page=settings" class="<?php echo $page == 'settings' ? 'active' : ''; ?>">Settings</a>
    </div>

    <div class="main-content">
        <div class="header">
            <h1><?php echo ucwords(str_replace('_', ' ', $page)); ?></h1>
            <a href="?logout=1" class="logout">Logout</a>
        </div>
        <div class="content">
            <?php if ($message): ?>
                <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>

            <?php if ($page == 'dashboard'): ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Current Balance</h3>
                        <p>₹<?php echo number_format($user['balance'], 2); ?></p>
                    </div>
                    <div class="stat-card">
                        <h3>Account Actions</h3>
                        <a href="#" class="action-btn" onclick="openModal('depositModal')">Deposit Money</a>
                        <a href="#" class="action-btn" onclick="openModal('withdrawModal')">Withdraw Money</a>
                        <a href="#" class="action-btn" onclick="openModal('transferModal')">Transfer Funds</a>
                    </div>
                    <div class="stat-card">
                        <h3>Services</h3>
                         <a href="#" class="action-btn secondary" onclick="openModal('loanModal')">Apply for Loan</a>
                         <a href="#" class="action-btn secondary" onclick="openModal('ticketModal')">Support Ticket</a>
                    </div>
                </div>
                <div class="table-container">
                    <h3>Recent Transactions</h3>
                    <table>
                        <tr><th>Date</th><th>Type</th><th>Amount</th><th>Details</th></tr>
                        <?php if(empty($transactions)): ?> <tr><td colspan="4">No recent transactions.</td></tr> <?php endif; ?>
                        <?php foreach($transactions as $t): ?>
                        <tr>
                            <td><?php echo date('d M, Y', strtotime($t['transaction_date'])); ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_type']); ?></td>
                            <td>₹<?php echo number_format($t['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($t['details']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

            <?php elseif ($page == 'transactions'): ?>
                <div class="table-container">
                    <table>
                        <tr><th>Date</th><th>Type</th><th>Amount</th><th>Details</th></tr>
                        <?php if(empty($transactions)): ?> <tr><td colspan="4">No transactions found.</td></tr> <?php endif; ?>
                        <?php foreach($transactions as $t): ?>
                        <tr>
                            <td><?php echo date('d M Y, h:i A', strtotime($t['transaction_date'])); ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_type']); ?></td>
                            <td>₹<?php echo number_format($t['amount'], 2); ?></td>
                            <td><?php echo htmlspecialchars($t['details']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            
            <?php elseif ($page == 'my_loans'): ?>
                 <div class="table-container">
                    <table>
                        <tr><th>Date</th><th>Amount</th><th>Tenure</th><th>Status</th></tr>
                        <?php if(empty($loans)): ?> <tr><td colspan="4">No loan applications found.</td></tr> <?php endif; ?>
                        <?php foreach($loans as $loan): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($loan['created_at'])); ?></td>
                            <td>₹<?php echo number_format($loan['amount'], 2); ?></td>
                            <td><?php echo $loan['tenure']; ?> months</td>
                            <td><span class="status-<?php echo strtolower($loan['status']); ?>"><?php echo $loan['status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

            <?php elseif ($page == 'my_tickets'): ?>
                 <div class="table-container">
                    <table>
                        <tr><th>Date</th><th>Subject</th><th>Status</th></tr>
                        <?php if(empty($tickets)): ?> <tr><td colspan="4">No support tickets found.</td></tr> <?php endif; ?>
                        <?php foreach($tickets as $ticket): ?>
                        <tr>
                            <td><?php echo date('d M Y', strtotime($ticket['created_at'])); ?></td>
                            <td><?php echo htmlspecialchars($ticket['subject']); ?></td>
                            <td><span class="status-<?php echo strtolower($ticket['status']); ?>"><?php echo $ticket['status']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                </div>

            <?php elseif ($page == 'settings'): ?>
                <div class="stats-grid">
                    <div class="stat-card">
                        <h3>Profile Settings</h3>
                        <p>Update your personal information.</p>
                        <a href="#" class="action-btn" onclick="openModal('profileModal')">Update Profile</a>
                    </div>
                    <div class="stat-card">
                        <h3>Security</h3>
                        <p>Change your 4-digit transaction PIN.</p>
                         <a href="#" class="action-btn secondary" onclick="openModal('pinModal')">Change PIN</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modals -->
    <div id="depositModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('depositModal')">&times;</span><h3>Deposit Money</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Amount</label><input type="number" name="amount" required></div><button type="submit" name="deposit" class="modal-btn">Deposit</button></form></div></div>
    <div id="withdrawModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('withdrawModal')">&times;</span><h3>Withdraw Money</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Amount</label><input type="number" name="amount" required></div><div class="form-group"><label>Enter PIN</label><input type="password" name="pin" required maxlength="4"></div><button type="submit" name="withdraw" class="modal-btn">Withdraw</button></form></div></div>
    <div id="transferModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('transferModal')">&times;</span><h3>Transfer Funds</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Recipient Account Number</label><input type="text" name="recipient_account_number" required></div><div class="form-group"><label>Amount</label><input type="number" name="amount" required></div><div class="form-group"><label>Enter PIN</label><input type="password" name="pin" required maxlength="4"></div><button type="submit" name="transfer" class="modal-btn">Transfer</button></form></div></div>
    <div id="loanModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('loanModal')">&times;</span><h3>Apply for Loan</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Loan Amount</label><input type="number" name="loan_amount" required></div><div class="form-group"><label>Tenure (months)</label><input type="number" name="loan_tenure" required></div><button type="submit" name="apply_loan" class="modal-btn">Apply</button></form></div></div>
    <div id="ticketModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('ticketModal')">&times;</span><h3>Submit a Ticket</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Subject</label><input type="text" name="subject" required></div><div class="form-group"><label>Message</label><textarea name="message" rows="4" required></textarea></div><button type="submit" name="submit_ticket" class="modal-btn">Submit</button></form></div></div>
    
    <!-- Profile and PIN Modals -->
    <div id="profileModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('profileModal')">&times;</span><h3>Update Profile</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']);?>" required></div><div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']);?>" required></div><div class="form-group"><label>Phone Number</label><input type="text" name="phone_number" value="<?php echo htmlspecialchars($user['phone_number']);?>" required></div><div class="form-group"><label>Address</label><textarea name="address" rows="3" required><?php echo htmlspecialchars($user['address']);?></textarea></div><button type="submit" name="update_profile" class="modal-btn">Save Changes</button></form></div></div>
    <div id="pinModal" class="modal"><div class="modal-content"><span class="close" onclick="closeModal('pinModal')">&times;</span><h3>Change PIN</h3><form method="post"><input type="hidden" name="csrf_token" value="<?php echo $csrf_token;?>"><div class="form-group"><label>Old PIN</label><input type="password" name="old_pin" required maxlength="4"></div><div class="form-group"><label>New PIN</label><input type="password" name="new_pin" required maxlength="4"></div><div class="form-group"><label>Confirm New PIN</label><input type="password" name="confirm_pin" required maxlength="4"></div><button type="submit" name="change_pin" class="modal-btn">Update PIN</button></form></div></div>

    <script>
        function openModal(id) { document.getElementById(id).style.display = 'flex'; }
        function closeModal(id) { document.getElementById(id).style.display = 'none'; }
         // Close modal if user clicks outside of it
        window.onclick = function(event) {
            const modals = document.querySelectorAll('.modal');
            modals.forEach(function(modal) {
                if (event.target == modal) {
                    modal.style.display = "none";
                }
            });
        }
    </script>
</body>
</html>

