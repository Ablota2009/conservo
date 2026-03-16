<?php
session_start();
// Hide all PHP errors from the browser
error_reporting(0);
ini_set('display_errors', 0);

// Initialize variables so they always exist
$username = "";
$password = "";
$error = "";

// Static demo login credentials
$users = [
    [ 'username' => 'conservo', 'email' => 'user@conservo.com', 'password' => '$2y$10$e0NRf7g5h/s015eu7IK7m.nGol7pO89j6RvCIPkZ2YYCLLWHa3l7m' ], // Portal@123
    [ 'username' => 'admin', 'email' => 'admin@conservo.com', 'password' => '$2y$10$P0Z3ATW9o9x3NVBvF59VWeiKjH1BSj8CMVHd0EoXffXmdDZ2vpfDu' ]  // Admin@123
];

// Only process if form is submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = isset($_POST['user']) ? trim($_POST['user']) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";

    if (empty($username)) {
        $error = "Username or email is required";
    } elseif (empty($password)) {
        $error = "Password is required";
    } else {
        $matchedUser = null;
        foreach ($users as $userEntry) {
            if (strcasecmp($userEntry['username'], $username) === 0 || strcasecmp($userEntry['email'], $username) === 0) {
                $matchedUser = $userEntry;
                break;
            }
        }

        if (!$matchedUser || !password_verify($password, $matchedUser['password'])) {
            $error = "Invalid username/email or password";
        } else {
            $_SESSION['username'] = $matchedUser['username'];
            header("Location: control.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conservo Energy Portal</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --energy-orange: #f19243;
            --energy-cyan: #0dfcfc;
            --energy-blue: #3b82f6;
            --energy-dark: #0f172a;
            --energy-darker: #020617;
            --energy-glow: rgba(241, 146, 67, 0.5);
            --energy-glow-cyan: rgba(13, 252, 252, 0.4);
            --glass-bg: rgba(15, 23, 42, 0.7);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--energy-darker);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: #fff;
        }

        /* Energy Background Effects from register.php */
        .energy-bg {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;
            background: radial-gradient(circle at 20% 30%, rgba(241, 146, 67, 0.15) 0%, transparent 40%),
                        radial-gradient(circle at 80% 70%, rgba(13, 252, 252, 0.1) 0%, transparent 40%);
        }

        .energy-grid {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;
            background-image: linear-gradient(rgba(0, 255, 255, 0.06) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(0, 255, 255, 0.06) 1px, transparent 1px),
                              linear-gradient(rgba(255, 255, 255, 0.08) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(255, 255, 255, 0.08) 1px, transparent 1px);
            background-size: 52px 52px, 52px 52px, 130px 130px, 130px 130px;
            animation: gridPulse 6s ease-in-out infinite;
        }

        .electric-flow {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%; z-index: -1;
            pointer-events: none;
            background: radial-gradient(circle at 25% 25%, rgba(13, 252, 252, 0.2), transparent 35%),
                        radial-gradient(circle at 75% 15%, rgba(59, 130, 246, 0.18), transparent 30%),
                        radial-gradient(circle at 60% 80%, rgba(241, 146, 67, 0.16), transparent 40%);
            opacity: 0.85;
            mix-blend-mode: screen;
            animation: pulseGlow 10s ease-in-out infinite;
        }

        @keyframes pulseGlow {
            0%, 100% { opacity: 0.8; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.02); }
        }

        @keyframes gridPulse {
            0%, 100% { opacity: 0.5; }
            50% { opacity: 1; }
        }

        /* Main Container */
        .portal-container {
            width: 100%;
            max-width: 420px;
            padding: 20px;
            position: relative;
            z-index: 10;
        }

        /* Glass Card */
        .login-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 48px 40px;
            box-shadow: 
                0 25px 50px -12px rgba(0, 0, 0, 0.5),
                0 0 0 1px rgba(255, 255, 255, 0.05) inset,
                0 0 100px rgba(241, 146, 67, 0.1);
            position: relative;
            overflow: hidden;
        }

        /* Energy Border Animation */
        .login-card::before {
            content: '';
            position: absolute;
            top: -2px;
            left: -2px;
            right: -2px;
            bottom: -2px;
            background: linear-gradient(45deg, var(--energy-orange), var(--energy-cyan), var(--energy-blue), var(--energy-orange));
            background-size: 400% 400%;
            z-index: -1;
            border-radius: 26px;
            animation: energyFlow 6s ease infinite;
            opacity: 0;
            transition: opacity 0.3s;
        }

        .login-card:hover::before {
            opacity: 0.5;
        }

        @keyframes energyFlow {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* Logo Section */
        .brand-section {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo-wrapper {
            position: relative;
            display: inline-block;
            margin-bottom: 24px;
        }

        .logo-ring {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 140px;
            height: 140px;
            border: 2px solid transparent;
            border-top-color: var(--energy-orange);
            border-radius: 50%;
            animation: spin 3s linear infinite;
        }

        .logo-ring:nth-child(2) {
            width: 160px;
            height: 160px;
            border-top-color: var(--energy-cyan);
            animation-duration: 4s;
            animation-direction: reverse;
        }

        @keyframes spin {
            to { transform: translate(-50%, -50%) rotate(360deg); }
        }

        .logo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            overflow: hidden;
            position: relative;
            background: linear-gradient(135deg, rgba(241, 146, 67, 0.2), rgba(13, 252, 252, 0.1));
            border: 2px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 
                0 0 40px rgba(241, 146, 67, 0.3),
                inset 0 0 20px rgba(255, 255, 255, 0.05);
        }

        .logo img {
            width: 85%;
            height: 85%;
            object-fit: contain;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3));
        }

        .brand-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #fff 0%, var(--energy-orange) 50%, var(--energy-cyan) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
            letter-spacing: -0.5px;
        }

        .brand-subtitle {
            color: rgba(255, 255, 255, 0.5);
            font-size: 14px;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 3px;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 24px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: rgba(255, 255, 255, 0.8);
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .input-wrapper {
            position: relative;
        }

        .form-input {
            width: 100%;
            padding: 16px 20px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            color: #fff;
            font-size: 15px;
            font-family: inherit;
            transition: all 0.3s ease;
            outline: none;
        }

        .form-input:focus {
            background: rgba(255, 255, 255, 0.05);
            border-color: var(--energy-orange);
            box-shadow: 0 0 0 3px rgba(241, 146, 67, 0.1), 0 0 20px rgba(241, 146, 67, 0.2);
        }

        .form-input::placeholder {
            color: rgba(255, 255, 255, 0.3);
        }

        /* Password Field */
        .password-wrapper {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: rgba(255, 255, 255, 0.4);
            cursor: pointer;
            padding: 8px;
            font-size: 18px;
            transition: all 0.3s;
            border-radius: 8px;
        }

        .toggle-password:hover {
            color: var(--energy-cyan);
            background: rgba(13, 252, 252, 0.1);
        }

        /* Energy Button */
        .energy-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--energy-orange) 0%, #ff6b35 100%);
            border: none;
            border-radius: 12px;
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
            text-transform: uppercase;
            letter-spacing: 2px;
            box-shadow: 
                0 4px 20px rgba(241, 146, 67, 0.4),
                0 0 0 1px rgba(255, 255, 255, 0.1) inset;
        }

        .energy-btn:hover {
            transform: translateY(-2px);
            box-shadow: 
                0 8px 30px rgba(241, 146, 67, 0.6),
                0 0 0 1px rgba(255, 255, 255, 0.2) inset;
        }

        .energy-btn:active {
            transform: translateY(0);
        }

        .energy-btn::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.5s;
        }

        .energy-btn:hover::before {
            left: 100%;
        }

        /* Error Message (optional display) */
        .error-message {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 24px;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: shake 0.5s;
        }

        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }

        /* Energy Particles */
        .energy-particles {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
            overflow: hidden;
            border-radius: 24px;
        }

        .particle {
            position: absolute;
            width: 4px;
            height: 4px;
            background: var(--energy-cyan);
            border-radius: 50%;
            opacity: 0;
            animation: particleFloat 3s infinite;
        }

        @keyframes particleFloat {
            0% { transform: translateY(100%) scale(0); opacity: 0; }
            50% { opacity: 1; }
            100% { transform: translateY(-100%) scale(1); opacity: 0; }
        }

        /* Loading Animation */
        .loading-ring {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s linear infinite;
            margin-left: 10px;
            vertical-align: middle;
        }

        /* Responsive */
        @media (max-width: 480px) {
            .login-card {
                padding: 36px 24px;
            }
            
            .brand-title {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <!-- Background Elements from register.php -->
    <div class="energy-bg"></div>
    <div class="energy-grid"></div>
    <div class="electric-flow"></div>

    <div class="portal-container">
        <div class="login-card">
            <!-- Particles -->
            <div class="energy-particles" id="particles"></div>

            <div class="brand-section">
                <div class="logo-wrapper">
                    <div class="logo-ring"></div>
                    <div class="logo-ring"></div>
                    <div class="logo">
                        <img src="logo2.png" alt="Conservo Logo">
                    </div>
                </div>
                <h1 class="brand-title">Conservo</h1>
            </div>

            <?php if (!empty($error)): ?>
                <div class="error-message">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="loginForm">
                <div class="form-group">
                    <label class="form-label">Username or Email</label>
                    <div class="input-wrapper">
                        <input type="text" name="user" class="form-input" placeholder="Username or Email" required autocomplete="username" value="<?php echo htmlspecialchars($username); ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Password</label>
                    <div class="password-wrapper">
                        <input type="password" id="passwordInput" name="password" class="form-input" placeholder="Password" required autocomplete="current-password">
                        <button type="button" class="toggle-password" onclick="togglePassword()" title="Toggle visibility">
                            👁️
                        </button>
                    </div>
                </div>

                <button type="submit" class="energy-btn" id="submitBtn">
                    Log In
                </button>

                <p style="margin-top: 16px; text-align: center; color: rgba(255,255,255,0.75); font-size: 14px;">
                    Don't have an account? <a href="register.php" style="color: var(--energy-cyan); text-decoration: none; font-weight: 600;">Register</a>
                </p>
            </form>
        </div>
    </div>

    <script>
        // Generate floating particles
        function createParticles() {
            const container = document.getElementById('particles');
            for (let i = 0; i < 20; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 3 + 's';
                particle.style.animationDuration = (Math.random() * 3 + 2) + 's';
                container.appendChild(particle);
            }
        }
        createParticles();

        // Password toggle
        function togglePassword() {
            const input = document.getElementById('passwordInput');
            const btn = document.querySelector('.toggle-password');
            
            if (input.type === 'password') {
                input.type = 'text';
                btn.style.color = 'var(--energy-cyan)';
            } else {
                input.type = 'password';
                btn.style.color = 'rgba(255, 255, 255, 0.4)';
            }
        }

        // Input focus effects
        document.querySelectorAll('.form-input').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.style.transform = 'scale(1.02)';
            });
            
            input.addEventListener('blur', function() {
                this.parentElement.style.transform = 'scale(1)';
            });
        });

        // Form submission with loading state
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const btn = document.getElementById('submitBtn');
            btn.innerHTML = 'Connecting<span class="loading-ring"></span>';
            btn.style.opacity = '0.8';
        });
    </script>
</body>
</html>