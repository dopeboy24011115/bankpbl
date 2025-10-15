<?php
session_start();

// DATABASE CONFIG
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bankpbl";

$current_step = $_SESSION['step'] ?? 1;
$error_message = '';

function generateAccountNumber() {
    return date('Y') . mt_rand(100000, 999999);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['submit_personal_details'])) {
        $_SESSION['personal_details'] = $_POST;
        $_SESSION['step'] = 2;
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    if (isset($_POST['submit_contact_details'])) {
        $_SESSION['contact_details'] = $_POST;
        try {
            $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $personal = $_SESSION['personal_details'];
            $contact = $_SESSION['contact_details'];
            $account_number = generateAccountNumber();

            $stmt = $conn->prepare("INSERT INTO customers (account_number, full_name, gender, email, phone_number, id_type, id_number, dob, marital_status, nationality, address) VALUES (:account_number, :full_name, :gender, :email, :phone_number, :id_type, :id_number, :dob, :marital_status, :nationality, :address)");
            $stmt->bindParam(':account_number', $account_number);
            $stmt->bindParam(':full_name', $personal['full_name']);
            $stmt->bindParam(':gender', $personal['gender']);
            $stmt->bindParam(':email', $personal['email']);
            $stmt->bindParam(':phone_number', $personal['phone_number']);
            $stmt->bindParam(':id_type', $personal['id_type']);
            $stmt->bindParam(':id_number', $personal['id_number']);
            $stmt->bindParam(':dob', $personal['dob']);
            $stmt->bindParam(':marital_status', $personal['marital_status']);
            $stmt->bindParam(':nationality', $personal['nationality']);
            $stmt->bindParam(':address', $contact['address']);
            $stmt->execute();

            $_SESSION['new_account_number'] = $account_number;
            $_SESSION['step'] = 3;
            unset($_SESSION['personal_details'], $_SESSION['contact_details']);
            header("Location: " . $_SERVER['PHP_SELF']); exit();

        } catch(PDOException $e) {
            $error_message = ($e->getCode() == 23000) ? "Account already exists." : "Database error: ".$e->getMessage();
            $_SESSION['step'] = 1;
        }
        $conn = null;
    }

    if (isset($_POST['submit_pin'])) {
        $pin = $_POST['pin']; $confirm_pin = $_POST['confirm_pin']; $account_number = $_SESSION['new_account_number'];
        if (strlen($pin) === 4 && is_numeric($pin) && $pin === $confirm_pin) {
            $hashed_pin = password_hash($pin, PASSWORD_DEFAULT);
            try {
                $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
                $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $stmt = $conn->prepare("UPDATE customers SET pin = :pin WHERE account_number = :account_number");
                $stmt->bindParam(':pin', $hashed_pin);
                $stmt->bindParam(':account_number', $account_number);
                $stmt->execute();

                $stmt = $conn->prepare("SELECT id, full_name, account_number FROM customers WHERE account_number = :account_number");
                $stmt->bindParam(':account_number', $account_number); $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_account_number'] = $user['account_number'];
                    $_SESSION['user_full_name'] = $user['full_name'];
                    unset($_SESSION['step'], $_SESSION['new_account_number']);
                    header("Location: dashboard.php"); exit();
                } else { $error_message = "Could not log in automatically."; $_SESSION['step'] = 3; }
            } catch(PDOException $e) { $error_message = "Error setting PIN: ".$e->getMessage(); $_SESSION['step'] = 3; }
        } else { $error_message = "PINs must be 4 digits and match."; $_SESSION['step'] = 3; }
    }
}

if (isset($_GET['reset'])) { session_destroy(); header("Location: ".$_SERVER['PHP_SELF']); exit(); }
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Open Bank Account</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
:root{
    --primary:#4a90e2; --secondary:#f0f4ff; --accent:#ff6b6b; --card:#ffffffbf; --shadow:0 10px 30px rgba(0,0,0,0.15);
}
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}
body{min-height:100vh;display:flex;justify-content:center;align-items:center;background:linear-gradient(135deg,#89f7fe 0%,#66a6ff 100%);padding:20px;}
.signup-container{background:var(--card);backdrop-filter:blur(15px);padding:3rem 2.5rem;border-radius:25px;box-shadow:var(--shadow);max-width:700px;width:100%;position:relative;overflow:hidden;transition:transform 0.4s;}
.signup-container:hover{transform:translateY(-5px);}
.form-header{text-align:center;margin-bottom:2rem;}
.form-header h1{color:var(--primary);font-size:2rem;margin-bottom:0.3rem;}
.form-header p{color:#555;font-size:1rem;}
.progress-bar{display:flex;justify-content:space-between;position:relative;margin-bottom:2rem;}
.progress-step{text-align:center;width:33.33%;position:relative;z-index:2;transition:all 0.4s;}
.step-circle{height:40px;width:40px;border-radius:50%;background:#fff;border:3px solid #ccc;display:inline-flex;justify-content:center;align-items:center;font-weight:600;color:#ccc;transition:all 0.4s;}
.progress-step.active .step-circle{border-color:var(--primary);color:var(--primary);}
.progress-step.completed .step-circle{background:var(--primary);border-color:var(--primary);color:#fff;}
.progress-line{position:absolute;top:20px;left:0;height:4px;width:100%;background:#ccc;z-index:1;}
.progress-line-fill{position:absolute;top:0;left:0;height:100%;background:var(--primary);width:0%;transition:width 0.4s ease;}
.form-section h2{font-size:1.25rem;color:#333;border-left:4px solid var(--primary);padding-left:10px;margin-bottom:1.5rem;}
.input-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:1.5rem;}
.form-group{display:flex;flex-direction:column;position:relative;}
.form-group label{font-weight:500;margin-bottom:6px;font-size:0.9rem;color:#555;transition:0.3s;}
.form-group input,.form-group select,.form-group textarea{padding:14px 15px;border-radius:10px;border:1px solid #ccc;font-size:1rem;transition:0.3s; background:#fff;}
.form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border:2px solid var(--primary);box-shadow:0 0 12px rgba(74,144,226,0.3);}
.btn{width:100%;padding:14px 20px;border:none;border-radius:12px;background:var(--primary);color:#fff;font-weight:600;font-size:1rem;cursor:pointer;margin-top:1.5rem;transition:0.3s;}
.btn:hover{background:#3570c1;transform:translateY(-2px);}
.success-message{text-align:center;margin-bottom:1.5rem;}
.success-message .icon{font-size:5rem;color:var(--primary);}
.account-number{background:var(--secondary);padding:15px;border-radius:10px;font-size:1.5rem;font-weight:600;color:var(--primary);letter-spacing:2px;border:1px dashed var(--primary);margin:1rem 0;}
.error{background:#ffe6e6;color:var(--accent);padding:12px;border-radius:10px;margin-bottom:1rem;border:1px solid var(--accent);text-align:center;animation:shake 0.3s;}
@keyframes shake{0%{transform:translateX(0);}25%{transform:translateX(-5px);}50%{transform:translateX(5px);}75%{transform:translateX(-5px);}100%{transform:translateX(0);}}
</style>
</head>
<body>

<div class="signup-container">
    <div class="form-header">
        <h1>Create Your Digital Bank Account</h1>
        <p>Start banking securely in 3 simple steps.</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <!-- Progress Bar -->
    <div class="progress-bar">
        <?php $step = $_SESSION['step'] ?? 1; $progress_width = (($step-1)/3)*100; ?>
        <div class="progress-line"><div class="progress-line-fill" style="width:<?php echo $progress_width; ?>%;"></div></div>
        <div class="progress-step <?php echo ($step>=1)?'completed':''; echo ($step==1)?' active':'';?>"><div class="step-circle">1</div></div>
        <div class="progress-step <?php echo ($step>=2)?'completed':''; echo ($step==2)?' active':'';?>"><div class="step-circle">2</div></div>
        <div class="progress-step <?php echo ($step>=3)?'completed':''; echo ($step==3)?' active':'';?>"><div class="step-circle">3</div></div>
    </div>

    <!-- STEP 1: Personal Details -->
    <?php if($step==1): ?>
    <form action="" method="post" class="form-section">
        <h2>Personal Details</h2>
        <div class="input-grid">
            <div class="form-group"><label>Full Name</label><input type="text" name="full_name" required></div>
            <div class="form-group"><label>Email</label><input type="email" name="email" required></div>
            <div class="form-group"><label>Phone Number</label><input type="tel" name="phone_number" required></div>
            <div class="form-group"><label>Date of Birth</label><input type="date" name="dob" required></div>
            <div class="form-group"><label>ID Type</label><select name="id_type" required><option value="">--Select--</option><option>Aadhaar</option><option>Passport</option><option>Voter ID</option><option>Driving License</option></select></div>
            <div class="form-group"><label>ID Number</label><input type="text" name="id_number" required></div>
            <div class="form-group"><label>Gender</label><select name="gender" required><option value="">--Select--</option><option>Male</option><option>Female</option><option>Other</option></select></div>
            <div class="form-group"><label>Marital Status</label><select name="marital_status" required><option value="">--Select--</option><option>Single</option><option>Married</option></select></div>
            <div class="form-group"><label>Nationality</label><input type="text" name="nationality" value="Indian" required></div>
        </div>
        <button type="submit" name="submit_personal_details" class="btn">Next &rarr;</button>
    </form>
    <?php endif; ?>

    <!-- STEP 2: Contact Details -->
    <?php if($step==2): ?>
    <form action="" method="post" class="form-section">
        <h2>Contact Details</h2>
        <div class="input-grid">
            <div class="form-group" style="grid-column:1/-1;"><label>Address</label><textarea name="address" rows="4" required></textarea></div>
        </div>
        <button type="submit" name="submit_contact_details" class="btn">Create Account</button>
    </form>
    <?php endif; ?>

    <!-- STEP 3: Set PIN -->
    <?php if($step==3): ?>
    <div class="success-message">
        <div class="icon">&#10004;</div>
        <h2>Account Created!</h2>
        <p>Your new account number:</p>
        <div class="account-number"><?php echo htmlspecialchars($_SESSION['new_account_number']); ?></div>
    </div>
    <form action="" method="post" class="form-section">
        <h2>Set 4-Digit PIN</h2>
        <div class="input-grid">
            <div class="form-group"><label>PIN</label><input type="password" name="pin" maxlength="4" pattern="\d{4}" inputmode="numeric" required></div>
            <div class="form-group"><label>Confirm PIN</label><input type="password" name="confirm_pin" maxlength="4" pattern="\d{4}" inputmode="numeric" required></div>
        </div>
        <button type="submit" name="submit_pin" class="btn">Set PIN & Go to Dashboard</button>
    </form>
    <?php endif; ?>
</div>

</body>
</html>
