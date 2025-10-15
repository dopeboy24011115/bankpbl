<?php
session_start();

if (isset($_SESSION['user_account_number'])) {
    header("Location: dashboard.php");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bankpbl";

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $account_number = $_POST['account_number'];
    $pin = $_POST['pin'];

    if (empty($account_number) || empty($pin)) {
        $error_message = "Account Number and PIN are required.";
    } else {
        try {
            $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
            $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            $stmt = $conn->prepare("SELECT * FROM customers WHERE account_number = :account_number");
            $stmt->bindParam(':account_number', $account_number);
            $stmt->execute();

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($pin, $user['pin'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_account_number'] = $user['account_number'];
                $_SESSION['user_full_name'] = $user['full_name'];

                header("Location: dashboard.php");
                exit();
            } else {
                $error_message = "Invalid Account Number or PIN. Please try again.";
            }

        } catch(PDOException $e) {
            $error_message = "Database error. Please try again later.";
        }
        $conn = null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Digital Bank</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<style>
    :root {
        --primary: #4a90e2;
        --secondary: #f0f4ff;
        --accent: #ff6b6b;
        --card-bg: rgba(255,255,255,0.9);
        --shadow: 0 10px 25px rgba(0,0,0,0.1);
    }

    * { margin:0; padding:0; box-sizing:border-box; font-family:'Poppins', sans-serif; }

    body {
        min-height:100vh;
        display:flex;
        justify-content:center;
        align-items:center;
        background: linear-gradient(135deg, #89f7fe 0%, #66a6ff 100%);
        padding: 20px;
    }

    .login-container {
        background: var(--card-bg);
        backdrop-filter: blur(15px);
        padding: 3rem 2.5rem;
        border-radius: 25px;
        box-shadow: var(--shadow);
        max-width: 420px;
        width: 100%;
        text-align: center;
        transition: transform 0.3s ease;
    }

    .login-container:hover {
        transform: translateY(-5px);
    }

    .login-header h1 {
        color: var(--primary);
        font-size: 2.2rem;
        margin-bottom: 0.3rem;
    }

    .login-header p {
        color: #555;
        margin-bottom: 2rem;
        font-size: 1rem;
    }

    .form-group {
        margin-bottom: 1.5rem;
        text-align: left;
    }

    .form-group label {
        display:block;
        margin-bottom: 6px;
        color:#333;
        font-weight:500;
    }

    .form-group input {
        width:100%;
        padding: 12px 15px;
        border-radius: 12px;
        border: 1px solid #ccc;
        font-size: 1rem;
        transition: 0.3s;
    }

    .form-group input:focus {
        outline:none;
        border: 2px solid var(--primary);
        box-shadow: 0 0 8px rgba(74,144,226,0.3);
    }

    .btn {
        width:100%;
        padding: 14px;
        border:none;
        border-radius: 12px;
        background: var(--primary);
        color:#fff;
        font-weight:600;
        font-size:1rem;
        cursor:pointer;
        transition:0.3s;
    }

    .btn:hover {
        background: #3570c1;
        transform: translateY(-2px);
    }

    .error {
        background: #ffe6e6;
        color: var(--accent);
        padding: 12px;
        border-radius: 10px;
        margin-bottom: 1.5rem;
        border: 1px solid var(--accent);
        animation: shake 0.3s;
    }

    @keyframes shake {
        0% { transform: translateX(0); }
        25% { transform: translateX(-5px); }
        50% { transform: translateX(5px); }
        75% { transform: translateX(-5px); }
        100% { transform: translateX(0); }
    }

    .signup-link {
        margin-top:1.5rem;
        font-size:0.9rem;
    }

    .signup-link a {
        color: var(--primary);
        text-decoration: none;
        font-weight: 500;
        transition: 0.3s;
    }

    .signup-link a:hover {
        text-decoration: underline;
    }

</style>
</head>
<body>

<div class="login-container">
    <div class="login-header">
        <h1>Welcome Back!</h1>
        <p>Login to manage your digital bank account securely.</p>
    </div>

    <?php if (!empty($error_message)): ?>
        <div class="error"><?php echo $error_message; ?></div>
    <?php endif; ?>

    <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
        <div class="form-group">
            <label for="account_number">Account Number</label>
            <input type="text" id="account_number" name="account_number" placeholder="Enter your account number" required>
        </div>
        <div class="form-group">
            <label for="pin">PIN</label>
            <input type="password" id="pin" name="pin" maxlength="4" placeholder="Enter your 4-digit PIN" required>
        </div>
        <button type="submit" name="login" class="btn">Login</button>
    </form>

    <div class="signup-link">
        <p>Don't have an account? <a href="signup.php">Create one now</a></p>
    </div>
</div>

</body>
</html>
