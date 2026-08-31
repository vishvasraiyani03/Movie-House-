<?php
session_start();
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . "/../config/database.php";

$message = "";

if(isset($_POST['register'])){

    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Check if email already exists
    $check = mysqli_query($conn, "SELECT * FROM users WHERE email='$email'");
    if(mysqli_num_rows($check) > 0){
        $message = "<div class='alert alert-warning'>Email already registered.</div>";
    } else {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users(name, email, password) VALUES('$name', '$email', '$password')";
        
        if(mysqli_query($conn, $sql)){
            $message = "<div class='alert alert-success'>Registration successful! <a href='login.php'>Login here</a></div>";
        }else{
            $message = "<div class='alert alert-danger'>Error: " . mysqli_error($conn) . "</div>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register | Movie House</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?php echo BASE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 auth-card text-center">
            <h2 class="mb-4 text-light">🎬 Create Account</h2>
            
            <?php echo $message; ?>

            <form method="POST">
                <div class="mb-3 text-start">
                    <label class="form-label text-light">Full Name</label>
                    <input type="text" name="name" class="form-control" placeholder="John Doe" required>
                </div>
                <div class="mb-3 text-start">
                    <label class="form-label text-light">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="john@example.com" required>
                </div>
                <div class="mb-4 text-start">
                    <label class="form-label text-light">Password</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" name="register" class="btn btn-primary w-100 py-2">Register</button>
            </form>
            
            <p class="mt-4 text-muted">Already have an account? <a href="login.php" class="text-accent text-decoration-none" style="color: var(--accent-color);">Sign in</a></p>
        </div>
    </div>
</div>

</body>
</html>
