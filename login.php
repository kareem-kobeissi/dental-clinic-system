<?php
session_start();

$error = "";

// Hardcoded doctor credentials
$doctor_email = "mhmd@gmail.com";
$doctor_password = "123";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($email === $doctor_email && $password === $doctor_password) {
        $_SESSION['logged_in'] = true;
        header("Location: index.php");
        exit;
    } else {
        $error = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Dr. Kobeissi</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}
body {
    font-family: 'Jost', sans-serif;
    background: url('uploads/t.jpg') no-repeat center center fixed;
    background-size: cover; /* Show whole logo without cropping */
    background-color: #f5f5f5; /* fallback color around the logo */
    height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    position: relative;
}

/* Optional light overlay for readability */
body::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(255, 255, 255, 0.3); /* adjust opacity as needed */
    backdrop-filter: blur(3px);
}


@keyframes gradientMove {
    0% { background-position: 0% 50%; }
    100% { background-position: 100% 50%; }
}
/* Glassy login box */
.container {
    position: relative;
    background: rgba(255,255,255,0.15);
    backdrop-filter: blur(12px);
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    width: 100%;
    max-width: 360px;
    text-align: center;
    animation: fadeInUp 0.8s ease forwards;
}
@keyframes fadeInUp {
    from { opacity: 0; transform: translateY(30px); }
    to { opacity: 1; transform: translateY(0); }
}
h2 {
    margin-bottom: 25px;
    font-weight: 700;
    color: black;
    text-shadow: none; /* optional, removes the white glow */
}

input[type="email"],
input[type="password"] {
    width: 100%;
    padding: 14px 15px;
    margin: 12px 0 20px;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    outline: none;
    background: rgba(255,255,255,0.8);
    transition: box-shadow 0.3s;
}
input:focus {
    box-shadow: 0 0 8px rgba(30,144,255,0.6);
}
button {
    width: 100%;
    padding: 15px;
    background: linear-gradient(135deg, #43cea2, #185a9d);
    border: none;
    border-radius: 30px;
    color: white;
    font-size: 18px;
    font-weight: 700;
    cursor: pointer;
    transition: transform 0.3s ease;
}
button:hover {
    transform: scale(1.05);
}
.error {
    background-color: rgba(255, 77, 77, 0.85);
    padding: 12px 15px;
    margin-bottom: 20px;
    font-weight: 600;
    color: white;
    border-radius: 6px;
}
/* Mobile adjustments */
@media (max-width: 480px) {
    .container {
        padding: 30px 20px;
        max-width: 90%;
    }
    h2 { font-size: 20px; }
}
</style>
</head>
<body>

<div class="container">
    <form method="POST" action="">
        <h2>Login - Dr. Kobeissi</h2>
        <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <input type="email" name="email" placeholder="Email" required autofocus>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Log In</button>
    </form>
</div>

</body>
</html>
