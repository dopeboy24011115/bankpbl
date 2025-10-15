<?php
session_start();

// Database config
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "bankpbl";

$error_message = '';

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

// --- Ensure default admin exists ---
$default_user = 'mohit';
$default_pass = '1234';

$stmt = $conn->prepare("SELECT * FROM admins WHERE username = :user");
$stmt->execute(['user' => $default_user]);
$admin_exists = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$admin_exists){
    $hashed = password_hash($default_pass, PASSWORD_DEFAULT);
    $conn->prepare("INSERT INTO admins (username, password, created_at) VALUES (:user, :pass, NOW())")
        ->execute(['user' => $default_user, 'pass' => $hashed]);
}

// --- Login Logic ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user = $_POST['username'];
    $pass = $_POST['password'];

    if(empty($user) || empty($pass)){
        $error_message = "Username and Password required.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM admins WHERE username=:user");
        $stmt->execute(['user'=>$user]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if($admin && password_verify($pass, $admin['password'])){
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_user'] = $admin['username'];
            header("Location: admin_dashboard.php");
            exit();
        } else {
            $error_message = "Invalid Username or Password.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login - Gemini Bank</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<style>
/* Reset */
* { margin:0; padding:0; box-sizing:border-box; font-family: 'Segoe UI', Arial, sans-serif; }

/* Animated Gradient Background */
body { height:100vh; display:flex; justify-content:center; align-items:center; background: linear-gradient(-45deg,#6a11cb,#2575fc,#ff416c,#ff4b2b); background-size: 400% 400%; animation: gradientBG 15s ease infinite; }
@keyframes gradientBG {
    0%{background-position:0% 50%}
    50%{background-position:100% 50%}
    100%{background-position:0% 50%}
}

/* Card */
.login-container { background: rgba(255,255,255,0.95); padding: 50px 35px; border-radius: 25px; width: 380px; box-shadow: 0 20px 40px rgba(0,0,0,0.3); position: relative; transform: scale(0.9); animation: popIn 0.6s forwards; }
@keyframes popIn { to { transform: scale(1); } }
h2 { text-align:center; margin-bottom: 40px; font-size: 32px; color: #6a11cb; }

/* Floating Labels */
.input-group { position: relative; margin-bottom: 25px; }
.input-group input { width: 100%; padding: 14px 12px; border: 1px solid #dfe6e9; border-radius: 12px; font-size: 16px; transition: border-color 0.3s; background: transparent; }
.input-group label { position: absolute; top: 50%; left: 12px; transform: translateY(-50%); color: #636e72; font-size: 16px; pointer-events: none; transition: 0.3s; background: rgba(255,255,255,0.95); padding: 0 5px; }
.input-group input:focus { border-color: #6a11cb; outline: none; }
.input-group input:focus + label,
.input-group input:not(:placeholder-shown) + label { top: -10px; left:10px; font-size: 13px; color: #6a11cb; }

/* Show/Hide password */
.input-group .toggle-pass { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); cursor: pointer; font-size: 18px; color: #636e72; transition: color 0.3s; }
.input-group .toggle-pass:hover { color: #6a11cb; }

/* Button */
button { width: 100%; padding: 14px; border:none; border-radius: 12px; background: linear-gradient(45deg,#6a11cb,#2575fc); color:#fff; font-size: 16px; cursor:pointer; box-shadow:0 6px 15px rgba(0,0,0,0.3); transition: 0.4s; }
button:hover { transform: translateY(-3px); box-shadow:0 10px 20px rgba(0,0,0,0.4); background: linear-gradient(45deg,#2575fc,#6a11cb); }

/* Error */
.error { background: #fab1a0; color: #d63031; padding: 12px; border-radius: 8px; text-align:center; margin-bottom: 15px; }

/* Remember Me */
.options { display:flex; justify-content:flex-start; font-size: 14px; color: #636e72; margin-bottom: 20px; }
.options label { cursor: pointer; }
.options input { margin-right: 6px; }

/* Responsive */
@media(max-width: 400px){ .login-container { width: 90%; padding: 40px 25px; } }
</style>
</head>
<body>

<div class="login-container">
    <h2>Admin Login</h2>
    <?php if($error_message): ?><div class="error"><?php echo $error_message;?></div><?php endif; ?>
    <form method="post">
        <div class="input-group">
            <input type="text" name="username" placeholder=" " required>
            <label>Username</label>
        </div>
        <div class="input-group">
            <input type="password" name="password" placeholder=" " id="password" required>
            <label>Password</label>
            <span class="toggle-pass" onclick="togglePassword()">👁️</span>
        </div>
        <div class="options">
            <label><input type="checkbox" name="remember"> Remember Me</label>
        </div>
        <button type="submit">Login</button>
    </form>
</div>

<script>
function togglePassword(){
    var pass = document.getElementById("password");
    pass.type = pass.type === "password" ? "text" : "password";
}
</script>

</body>
</html>
