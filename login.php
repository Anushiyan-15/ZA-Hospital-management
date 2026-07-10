<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>ZA Hospital - Login</title>
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg, #e0f0ff, #f0f4f8);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    .container {
      width: 100%;
      max-width: 440px;
      padding: 20px;
    }

    .header {
      text-align: center;
      margin-bottom: 24px;
    }

    .header .logo {
      font-size: 48px;
    }

    .header h1 {
      font-size: 24px;
      color: #1a73e8;
      font-weight: bold;
      margin: 8px 0 4px;
    }

    .header p {
      font-size: 14px;
      color: #666;
    }

    .login-box {
      background: white;
      padding: 36px;
      border-radius: 16px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
    }

    .login-box h2 {
      font-size: 20px;
      color: #333;
      margin-bottom: 6px;
    }

    .login-box .subtitle {
      font-size: 13px;
      color: #888;
      margin-bottom: 24px;
    }

    .form-group {
      margin-bottom: 18px;
    }

    label {
      display: block;
      font-size: 13px;
      font-weight: bold;
      color: #444;
      margin-bottom: 6px;
    }

    .input-wrapper {
      position: relative;
    }

    .input-wrapper span {
      position: absolute;
      left: 12px;
      top: 50%;
      transform: translateY(-50%);
      font-size: 16px;
    }

    input[type="email"],
    input[type="password"],
    input[type="text"] {
      width: 100%;
      padding: 11px 14px 11px 38px;
      border: 1.5px solid #ddd;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.3s;
    }

    input:focus {
      border-color: #1a73e8;
    }

    .show-password {
      position: absolute;
      right: 12px;
      top: 50%;
      transform: translateY(-50%);
      cursor: pointer;
      font-size: 16px;
      user-select: none;
    }

    .options-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 22px;
      font-size: 13px;
    }

    .options-row label {
      font-weight: normal;
      color: #555;
      display: flex;
      align-items: center;
      gap: 6px;
      cursor: pointer;
      margin: 0;
    }

    .options-row a {
      color: #1a73e8;
      text-decoration: none;
    }

    .options-row a:hover {
      text-decoration: underline;
    }

    .btn-login {
      width: 100%;
      padding: 13px;
      background-color: #1a73e8;
      color: white;
      font-size: 16px;
      font-weight: bold;
      border: none;
      border-radius: 8px;
      cursor: pointer;
      transition: background-color 0.3s;
    }

    .btn-login:hover {
      background-color: #1558b0;
    }

    .divider {
      text-align: center;
      margin: 18px 0;
      color: #aaa;
      font-size: 13px;
      position: relative;
    }

    .divider::before,
    .divider::after {
      content: '';
      position: absolute;
      top: 50%;
      width: 42%;
      height: 1px;
      background: #ddd;
    }

    .divider::before { left: 0; }
    .divider::after { right: 0; }

    .register-link {
      text-align: center;
      font-size: 13px;
      color: #666;
    }

    .register-link a {
      color: #1a73e8;
      text-decoration: none;
      font-weight: bold;
    }

    .register-link a:hover {
      text-decoration: underline;
    }

    .error-msg {
      display: none;
      background: #fdecea;
      color: #c0392b;
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 16px;
      border: 1px solid #f5c6cb;
    }

    .success-msg {
      display: none;
      background: #e6f4ea;
      color: #2e7d32;
      padding: 10px 14px;
      border-radius: 8px;
      font-size: 13px;
      margin-bottom: 16px;
      border: 1px solid #c3e6cb;
    }

    .footer-note {
      text-align: center;
      margin-top: 20px;
      font-size: 12px;
      color: #aaa;
    }
  </style>
</head>
<body>

  <div class="container">

    <!-- Hospital Header -->
    <div class="header">
      <div class="logo">🏥</div>
      <h1>ZA Hospital</h1>
      <p>Appointment Management System</p>
    </div>

    <!-- Login Box turned into a Form Element -->
    <form action="log.php" method="POST" class="login-box">
      <h2>Welcome Back 👋</h2>
      <p class="subtitle">Please sign in to continue</p>

      <!-- Error Message -->
      <div class="error-msg" id="errorMsg">⚠️ Please fill in all fields correctly.</div>

      <!-- Email Field -->
      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-wrapper">
          <span>📧</span>
          <input type="email" id="email" name="email" placeholder="you@example.com" autocomplete="email" required />
        </div>
      </div>

      <!-- Password Field -->
      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrapper">
          <span>🔒</span>
          <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" required />
          <span class="show-password" onclick="togglePassword()" id="eyeIcon">👁️</span>
        </div>
      </div>

      <!-- Remember Me & Forgot Password -->
      <div class="options-row">
        <label>
          <input type="checkbox" id="remember" name="remember" /> Remember me
        </label>
        <a href="forgot-password.html">Forgot password?</a>
      </div>

      <!-- Login Button -->
      <button type="submit" class="btn-login">Sign In</button>

      <div class="divider">or</div>

      <!-- Register Link -->
      <div class="register-link">
        Don't have an account? <a href="reg.php">Register here</a>
      </div>
    </form>

    <div class="footer-note"></div>

  </div>

  <?php include 'toaster.php'; ?>

  <div class="container">
       <!-- Rest of your registration layout form code -->
  </div>

  <script>
  function togglePassword() {
    const inp = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
      inp.type = 'text';
      icon.textContent = '🙈';
    } else {
      inp.type = 'password';
      icon.textContent = '👁️';
    }
  }
</script>

</body>
</html>