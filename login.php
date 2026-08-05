<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    $stmt = $conn->prepare("SELECT * FROM users WHERE username = :username AND status = 'active'");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        
        if ($user['role'] === 'admin') {
            header('Location: index.php');
        } else {
            header('Location: instruktur_dashboard.php');
        }
        exit();
    } else {
        $error = "Username atau password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Sistem Manajemen Kegiatan Panti Sosial</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="website icon" type="png" href="icon.png">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --color-cream: #fbfada;
            --color-sage-light: #adbc9f;
            --color-sage-medium: #436850;
            --color-sage-dark: #12372a;
            --color-white: #ffffff;
            --color-error-bg: rgba(197, 48, 48, 0.08);
            --color-error-border: rgba(197, 48, 48, 0.25);
            --color-error-text: #C53030;
            
            --shadow-sm: 0 2px 8px rgba(0, 0, 0, 0.04);
            --shadow-md: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.02);
            --shadow-lg: 0 20px 40px -12px rgba(0, 0, 0, 0.15);
            --shadow-xl: 0 30px 60px -15px rgba(0, 0, 0, 0.2);
            --shadow-2xl: 0 40px 80px -20px rgba(0, 0, 0, 0.25);
            --shadow-inner: inset 0 2px 4px rgba(0, 0, 0, 0.02);
            --shadow-focus: 0 0 0 4px rgba(67, 104, 80, 0.15);
            --shadow-hover: 0 20px 35px -10px rgba(18, 55, 42, 0.3);
            --shadow-button: 0 12px 24px -8px rgba(18, 55, 42, 0.35);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }

        body {
            background-color: var(--color-sage-dark);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-x: hidden;
        }

        .glass-container {
            display: flex;
            background: var(--color-cream);
            width: 100%;
            max-width: 1040px;
            height: 640px;
            border-radius: 32px;
            overflow: hidden;
            position: relative;
            box-shadow: var(--shadow-2xl);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .glass-container:hover {
            transform: translateY(-4px);
            box-shadow: 0 50px 90px -25px rgba(0, 0, 0, 0.35);
        }

        .art-panel {
            flex: 1.1;
            background: linear-gradient(145deg, var(--color-sage-dark) 0%, #0e2e22 100%);
            padding: 60px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            color: var(--color-cream);
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.05);
        }

        .art-panel::before {
            content: '';
            position: absolute;
            width: 350px;
            height: 350px;
            background: radial-gradient(circle, var(--color-sage-light) 0%, transparent 70%);
            top: -100px;
            right: -100px;
            opacity: 0.2;
            filter: blur(50px);
        }

        .art-panel::after {
            content: '';
            position: absolute;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, var(--color-sage-medium) 0%, transparent 70%);
            bottom: -80px;
            left: -80px;
            opacity: 0.25;
            filter: blur(50px);
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 14px;
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            z-index: 2;
        }

        .brand-logo-icon {
            width: 42px;
            height: 42px;
            background: linear-gradient(135deg, var(--color-sage-light) 0%, var(--color-cream) 100%);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            box-shadow: 0 10px 20px -5px rgba(0, 0, 0, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.2);
        }

        .brand-logo span {
            color: var(--color-cream);
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
        }

        .art-content {
            z-index: 2;
            max-width: 420px;
        }

        .art-content h2 {
            font-size: 2.6rem;
            font-weight: 800;
            line-height: 1.25;
            letter-spacing: -1px;
            margin-bottom: 20px;
            color: var(--color-cream);
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .art-content p {
            color: rgba(251, 250, 218, 0.8);
            font-size: 1rem;
            line-height: 1.6;
            font-weight: 400;
        }

        .form-panel {
            width: 460px;
            padding: 60px 54px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: var(--color-cream);
            z-index: 2;
            position: relative;
        }

        .form-panel::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: radial-gradient(circle at 30% 40%, rgba(255, 255, 255, 0.4) 0%, transparent 80%);
            pointer-events: none;
        }

        .form-header {
            margin-bottom: 40px;
        }

        .form-header h3 {
            color: var(--color-sage-dark);
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            margin-bottom: 8px;
        }

        .form-header p {
            color: var(--color-sage-medium);
            font-size: 0.95rem;
            font-weight: 500;
        }

        .form-group {
            margin-bottom: 24px;
        }

        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 700;
            color: var(--color-sage-dark);
            margin-bottom: 10px;
            letter-spacing: 0.3px;
        }

        /* INPUT GROUP YANG DIPERBAIKI */
        .input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-group input {
            width: 100%;
            padding: 16px 50px 16px 48px;
            border: 1.5px solid var(--color-sage-light);
            border-radius: 16px;
            font-size: 0.95rem;
            font-weight: 500;
            color: var(--color-sage-dark);
            background: var(--color-white);
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--shadow-sm), var(--shadow-inner);
        }

        .input-group input::placeholder {
            color: #B0B5A8;
        }

        .input-group .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--color-sage-light);
            font-size: 1.1rem;
            transition: color 0.3s;
            pointer-events: none;
            z-index: 1;
        }

        /* Tombol toggle password - DIPERBAIKI */
        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--color-sage-light);
            font-size: 1.1rem;
            padding: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            z-index: 10;
            border-radius: 50%;
        }

        .toggle-password:hover {
            color: var(--color-sage-medium);
            background: rgba(67, 104, 80, 0.1);
        }

        .toggle-password:active {
            transform: translateY(-50%) scale(0.95);
        }

        .input-group input:focus {
            outline: none;
            border-color: var(--color-sage-medium);
            background: var(--color-white);
            box-shadow: var(--shadow-focus), var(--shadow-md);
        }

        .input-group input:focus ~ .input-icon {
            color: var(--color-sage-medium);
        }

        .btn-login {
            width: 100%;
            padding: 16px;
            background: var(--color-sage-dark);
            color: var(--color-cream);
            border: none;
            border-radius: 16px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            margin-top: 12px;
            box-shadow: var(--shadow-button);
            position: relative;
            overflow: hidden;
        }

        .btn-login::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.5s ease;
        }

        .btn-login:hover::before {
            left: 100%;
        }

        .btn-login:hover {
            background: var(--color-sage-medium);
            transform: translateY(-3px);
            box-shadow: var(--shadow-hover);
        }

        .btn-login:active {
            transform: translateY(0);
            box-shadow: var(--shadow-md);
        }

        .error-toast {
            background: var(--color-error-bg);
            border: 1px solid var(--color-error-border);
            color: var(--color-error-text);
            padding: 14px 18px;
            border-radius: 16px;
            margin-bottom: 28px;
            font-size: 0.9rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 12px;
            animation: slideIn 0.3s ease-out;
            box-shadow: var(--shadow-sm);
        }

        @keyframes slideIn {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }

        .footer-text {
            font-size: 0.85rem;
            color: var(--color-sage-light);
            font-weight: 500;
            margin-top: 20px;
        }

        @media (max-width: 900px) {
            .art-panel { display: none; }
            .glass-container { max-width: 460px; height: auto; }
            .form-panel { width: 100%; padding: 48px 32px; }
        }

        @media (max-width: 480px) {
            .form-panel { padding: 32px 24px; }
            .form-header h3 { font-size: 1.6rem; }
            .btn-login { padding: 14px; }
        }
    </style>
</head>
<body>

    <div class="glass-container">
        <div class="art-panel">
            <div class="brand-logo">
                <div class="brand-logo-icon">
                    <i class="fas fa-hand-holding-heart"></i>
                </div>
                <span>Sistem Sosial</span>
            </div>
            
            <div class="art-content">
                <h2>Efisiensi Kerja dalam Satu Genggaman.</h2>
                <p>Aplikasi berbasis website untuk memudahkan pekerjaan dalam melakukan pencatatan kegiatan di UPTD Panti Sosial Perlindungan Anak Dharma.</p>
            </div>
            
        </div>

        <div class="form-panel">
            <div class="form-header">
                <h3>Selamat Datang</h3>
                <p>Silakan masuk menggunakan akun Anda.</p>
            </div>

            <?php if (isset($error)): ?>
                <div class="error-toast">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.1rem;"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <div class="input-group">
                        <input type="text" name="username" placeholder="Nama pengguna" required autocomplete="off">
                        <i class="fa-regular fa-user input-icon"></i>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="password" placeholder="••••••••" required>
                        <i class="fa-solid fa-lock input-icon"></i>
                        <button type="button" class="toggle-password" id="togglePassword">
                            <i class="fa-regular fa-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-login">Masuk ke Sistem</button>
            </form>
        </div>
    </div>

    <script>
        // Toggle Password Visibility
        const togglePassword = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');

        if (togglePassword && passwordInput) {
            togglePassword.addEventListener('click', function(e) {
                e.preventDefault();
                
                // Toggle type attribute
                const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
                passwordInput.setAttribute('type', type);
                
                // Toggle icon
                const eyeIcon = this.querySelector('i');
                if (type === 'text') {
                    eyeIcon.classList.remove('fa-eye-slash');
                    eyeIcon.classList.add('fa-eye');
                } else {
                    eyeIcon.classList.remove('fa-eye');
                    eyeIcon.classList.add('fa-eye-slash');
                }
            });
        }
    </script>

</body>
</html>