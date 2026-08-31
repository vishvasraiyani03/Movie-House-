<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . "/../config/database.php";

// If already logged in, redirect to respective dashboard
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header("Location: " . BASE_URL . "/admin/pages/index.php");
    } else {
        header("Location: " . BASE_URL . "/user/pages/index.php");
    }
    exit();
}

$error = "";

if(isset($_POST['login']))
{
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email='$email'";
    $result = mysqli_query($conn, $sql);

    if(mysqli_num_rows($result) > 0)
    {
        $user = mysqli_fetch_assoc($result);
        if(password_verify($password, $user['password']))
        {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = $user['role'];
            
            // Check subscription expiration using new dynamic system
            require_once __DIR__ . "/../services/subscription_helper.php";
            $active_sub = getUserActiveSubscription($conn, $user['id']);
            $_SESSION['is_subscribed'] = $active_sub ? 1 : 0;
            if ($active_sub) {
                $_SESSION['subscription_expires_at'] = $active_sub['end_date'];
            }
            
            if ($user['role'] === 'admin') {
                header("Location: " . BASE_URL . "/admin/pages/index.php");
            } else {
                header("Location: " . BASE_URL . "/user/pages/index.php");
            }
            exit();
        }
        else
        {
            $error = "Invalid password.";
        }
    }
    else
    {
        $error = "No user found with this email.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | Movie House</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 auth-card text-center">
            <h2 class="mb-4 text-light">🎬 Welcome Back</h2>
            
            <?php if($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3 text-start">
                    <label class="form-label text-light">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="admin@example.com" required>
                </div>
                <div class="mb-4 text-start">
                    <label class="form-label text-light">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" name="login" class="btn btn-primary w-100 py-2">Sign In</button>
            </form>
            
            <p class="mt-4 text-muted">Don't have an account? <a href="register.php" class="text-accent text-decoration-none" style="color: var(--accent-color);">Register here</a></p>
        </div>
    </div>
</div>

</body>
</html>
