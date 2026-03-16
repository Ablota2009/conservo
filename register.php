<?php
session_start();

// Database connection (add your credentials)
$conn = new mysqli("localhost", "root", "", "registration0");

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Initialize variables to prevent undefined warnings
$username = "";
$email = "";
$error = "";

// Form Processing Logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = isset($_POST['username']) ? trim($_POST['username']) : "";
    $email = isset($_POST['email']) ? trim($_POST['email']) : "";
    $password = isset($_POST['password']) ? $_POST['password'] : "";
    
    if (empty($username) || empty($email) || empty($password)) {
        $error = "All grid coordinates are required.";
    } else {
        // Check if user or email already exists in 'registrasion0'
        $stmt = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Operator ID or Email already exists in the grid.";
        } else {
            // Securely hash password
            $hashed_pass = password_hash($password, PASSWORD_DEFAULT);
            
            // INSERT without id - MySQL auto-increment handles it
            $insert = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $insert->bind_param("sss", $username, $email, $hashed_pass);

            if ($insert->execute()) {
                // Get the auto-generated id
                $_SESSION['user_id'] = $conn->insert_id;
                $_SESSION['username'] = $username;
                header("Location: index.html");
                exit();
            } else {
                $error = "Synchronization failed. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conservo | Grid Registration</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --energy-orange: #f19243;
            --energy-cyan: #0dfcfc;
            --energy-darker: #020617;
            --glass-bg: rgba(15, 23, 42, 0.7);
            --glass-border: rgba(255, 255, 255, 0.1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--energy-darker);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            color: #fff;
        }

        /* Energy Background Effects */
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

        .login-card {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px;
            padding: 40px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
            text-align: center;
            position: relative;
        }

        /* Logo Ring Animation */
        .logo-wrapper { position: relative; display: inline-block; margin-bottom: 25px; }
        .logo-ring {
            position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 140px; height: 140px; border: 2px solid transparent;
            border-top-color: var(--energy-orange); border-radius: 50%;
            animation: spin 3s linear infinite;
        }
        .logo-ring:nth-child(2) {
            width: 160px; height: 160px; border-top-color: var(--energy-cyan);
            animation-duration: 4s;
            animation-direction: reverse;
        }

        @keyframes spin { to { transform: translate(-50%, -50%) rotate(360deg); } }

        .logo {
            width: 120px; height: 120px; border-radius: 50%;
            background: linear-gradient(135deg, rgba(241, 146, 67, 0.2), rgba(13, 252, 252, 0.1));
            border: 2px solid rgba(255, 255, 255, 0.1);
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 0 40px rgba(241, 146, 67, 0.3), inset 0 0 20px rgba(255, 255, 255, 0.05);
        }
        .logo img { width: 85%; height: 85%; object-fit: contain; filter: drop-shadow(0 4px 6px rgba(0,0,0,0.3)); }

        .brand-title {
            font-family: 'Space Grotesk', sans-serif; font-size: 32px;
            font-weight: 700;
            background: linear-gradient(135deg, #fff 0%, var(--energy-orange) 50%, var(--energy-cyan) 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 30px;
            letter-spacing: -0.5px;
        }

        /* Input Styling */
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-label { display: block; margin-bottom: 8px; font-size: 11px; font-weight: 700; color: rgba(255,255,255,0.5); text-transform: uppercase; }
        
        .input-wrapper { position: relative; }
        .form-input {
            width: 100%; padding: 16px; background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px;
            color: #fff; font-size: 15px; outline: none; transition: 0.3s;
        }
        .form-input:focus { border-color: var(--energy-orange); background: rgba(255, 255, 255, 0.05); }

        /* Toggle Password Button */
        .toggle-password {
            position: absolute; right: 15px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: rgba(255,255,255,0.3); cursor: pointer;
        }

        .energy-btn {
            width: 100%; padding: 18px; background: linear-gradient(135deg, var(--energy-orange), #ff6b35);
            border: none; border-radius: 12px; color: #fff; font-weight: 700;
            text-transform: uppercase; cursor: pointer; transition: 0.3s; margin-top: 10px;
        }
        .energy-btn:hover { transform: translateY(-2px); box-shadow: 0 10px 30px rgba(241, 146, 67, 0.4); }

        .error-message {
            background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3);
            color: #fca5a5; padding: 12px; border-radius: 10px; margin-bottom: 20px; font-size: 14px;
        }

        .links { margin-top: 25px; font-size: 14px; color: rgba(255,255,255,0.4); }
        .links a { color: var(--energy-cyan); text-decoration: none; font-weight: 600; }

        /* Particle Container */
        .energy-particles {
            position: absolute; width: 100%; height: 100%; top: 0; left: 0;
            pointer-events: none; overflow: hidden; border-radius: 24px;
        }
        .particle {
            position: absolute; width: 3px; height: 3px; background: var(--energy-cyan);
            border-radius: 50%; opacity: 0; animation: pFloat 3s infinite;
        }
        @keyframes pFloat {
            0% { transform: translateY(100%) scale(0); opacity: 0; }
            50% { opacity: 0.8; }
            100% { transform: translateY(-100%) scale(1); opacity: 0; }
        }
    </style>
</head>
<body>

    <div class="energy-bg"></div>
    <div class="energy-grid"></div>
    <div class="electric-flow"></div>

    <div class="login-card">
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
            <div class="error-message">⚠️ <?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label class="form-label">Operator ID</label>
                <div class="input-wrapper">
                    <input type="text" name="username" class="form-input" placeholder="Username" required value="<?php echo htmlspecialchars($username); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Grid Email</label>
                <div class="input-wrapper">
                    <input type="email" name="email" class="form-input" placeholder="Email Address" required value="<?php echo htmlspecialchars($email); ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Access Code</label>
                <div class="input-wrapper">
                    <input type="password" id="pass" name="password" class="form-input" placeholder="Password" required minlength="6">
                    <button type="button" class="toggle-password" onclick="togglePass()">👁️</button>
                </div>
            </div>

            <button type="submit" class="energy-btn">Initialize Portal</button>
        </form>

        <div class="links">
            Authorized operator? <a href="login.php">Login here</a>
        </div>
    </div>

    <script>
        // Password Visibility Toggle
        function togglePass() {
            const p = document.getElementById('pass');
            p.type = p.type === 'password' ? 'text' : 'password';
        }

        // Generate Energy Particles
        const container = document.getElementById('particles');
        for (let i = 0; i < 15; i++) {
            const p = document.createElement('div');
            p.className = 'particle';
            p.style.left = Math.random() * 100 + '%';
            p.style.animationDelay = Math.random() * 3 + 's';
            p.style.animationDuration = (Math.random() * 2 + 2) + 's';
            container.appendChild(p);
        }
    </script>
</body>
</html>