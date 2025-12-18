<?php
/*
File: login.php
Tujuan: Halaman login untuk user
*/
session_start();
include 'db.php';

$error = '';

// Cek jika sudah login, lempar ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username dan password tidak boleh kosong.';
    } else {
        try {
            // (SANGAT TIDAK AMAN - HANYA UNTUK TES)
            $stmt = $pdo->prepare("SELECT * FROM user WHERE username = ? AND password = ?");
            $stmt->execute([$username, $password]);
            $user = $stmt->fetch();

            if ($user) {
                // Jika user ditemukan (password cocok)
                session_regenerate_id(true); // Keamanan session
                $_SESSION['user_id'] = $user['iduser'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role_id'] = $user['idrole'];
                
                header("Location: index.php");
                exit();
            } else {
                $error = "Username atau password salah!";
            }

        } catch (PDOException $e) {
            $error = "Error database: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Proyek PBD</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body.login-body {
            background: linear-gradient(135deg, #ffb6b9 0%, #fae3d9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-container {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
            padding: 2.5rem 2.5rem 2rem 2.5rem;
            max-width: 350px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .login-container h1 {
            color: #e57373;
            margin-bottom: 1.5rem;
            font-size: 2.1rem;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .login-container form {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }
        .login-container label {
            font-weight: 500;
            color: #444;
            margin-bottom: 0.2rem;
        }
        .login-container input[type="text"],
        .login-container input[type="password"] {
            padding: 0.7rem 1rem;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            background: #fafafa;
            transition: border 0.2s;
        }
        .login-container input[type="text"]:focus,
        .login-container input[type="password"]:focus {
            border: 1.5px solid #e57373;
            outline: none;
            background: #fff0f0;
        }
        .login-container button[type="submit"] {
            background: linear-gradient(90deg, #e57373 0%, #ffb6b9 100%);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 0.8rem 0;
            font-size: 1.1rem;
            font-weight: 600;
            margin-top: 0.5rem;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(229,115,115,0.08);
            transition: background 0.2s, transform 0.1s;
        }
        .login-container button[type="submit"]:hover {
            background: linear-gradient(90deg, #ff8a65 0%, #ffb6b9 100%);
            transform: translateY(-2px) scale(1.03);
        }
        .message-error {
            color: #fff;
            background: #e57373;
            border-radius: 6px;
            padding: 0.7rem 1rem;
            margin-bottom: 1rem;
            width: 100%;
            text-align: center;
            font-size: 1rem;
        }
        @media (max-width: 500px) {
            .login-container {
                padding: 1.2rem 0.5rem 1rem 0.5rem;
            }
        }
    </style>
</head>
<body class="login-body">
    <div class="login-container">
        <h1>Login</h1>
        <?php if ($error): ?>
            <p class="message-error"><?php echo $error; ?></p>
        <?php endif; ?>
        <form method="POST" action="login.php" autocomplete="off">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" required autofocus>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>