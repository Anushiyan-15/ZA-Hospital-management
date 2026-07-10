<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ZA Hospital - Register</title>
  <style>
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: Arial, sans-serif;
      background: linear-gradient(135deg, #e0f0ff, #f0f4f8);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px 0;
    }

    .container {
      width: 100%;
      max-width: 480px;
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

    .register-box {
      background: white;
      padding: 36px;
      border-radius: 16px;
      box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12);
    }

    .register-box h2 {
      font-size: 20px;
      color: #333;
      margin-bottom: 6px;
    }

    .register-box .subtitle {
      font-size: 13px;
      color: #888;
      margin-bottom: 24px;
    }

    .form-group {
      margin-bottom: 16px;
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

    input[type="text"],
    input[type="email"],
    input[type="password"],
    input[type="date"],
    input[type="tel"],
    select {
      width: 100%;
      padding: 11px 14px 11px 38px;
      border: 1.5px solid #ddd;
      border-radius: 8px;
      font-size: 14px;
      outline: none;
      transition: border-color 0.3s;
      background: white;
    }

    input:focus,
    select:focus {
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

    .two-column {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }

    .btn-register {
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
      margin-top: 8px;
    }

    .btn-register:hover {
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

    .divider::before {
      left: 0;
    }

    .divider::after {
      right: 0;
    }

    .login-link {
      text-align: center;
      font-size: 13px;
      color: #666;
    }

    .login-link a {
      color: #1a73e8;
      text-decoration: none;
      font-weight: bold;
    }


    .login-link a:hover {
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

    /* Floating Toast Layout (Top-Right Corner) */
    .php-toast {
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 14px 20px;
      border-radius: 8px;
      font-family: Arial, sans-serif;
      font-size: 14px;
      font-weight: bold;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      z-index: 9999;

      /* Pure CSS Animation: Slides in, stays for 3 seconds, then fades away completely */
      animation: slideAndFade 4s ease-in-out forwards;
    }

    .toast-success {
      background: #e6f4ea;
      color: #2e7d32;
      border: 1px solid #c3e6cb;
    }

    .toast-error {
      background: #fdecea;
      color: #c0392b;
      border: 1px solid #f5c6cb;
    }

    @keyframes slideAndFade {
      0% {
        transform: translateX(120%);
        opacity: 0;
      }

      10% {
        transform: translateX(0);
        opacity: 1;
      }

      85% {
        transform: translateX(0);
        opacity: 1;
      }

      100% {
        transform: translateX(0);
        opacity: 0;
        pointer-events: none;
        visibility: hidden;
      }
    }

    @keyframes slideIn {
      from {
        transform: translateX(120%);
        opacity: 0;
      }

      to {
        transform: translateX(0);
        opacity: 1;
      }
    }
  </style>
</head>

<body>

  <div class="container">

    <div class="header">
      <div class="logo">🏥</div>
      <h1>ZA Hospital</h1>
      <p>Appointment Management System</p>
    </div>

    <!-- Changed wrapper div into a standard HTML form element -->
    <form class="register-box" id="registerForm" action="register.php" method="POST">
      <h2>Create Account 📋</h2>
      <p class="subtitle">Fill in the details below to register</p>

      <div class="form-group">
        <label for="fullname">Full Name</label>
        <div class="input-wrapper">
          <span>👤</span>
          <input type="text" id="fullname" name="fullname" placeholder="Enter your full name" />
        </div>
      </div>

      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-wrapper">
          <span>📧</span>
          <input type="email" id="email" name="email" placeholder="you@example.com" autocomplete="email" />
        </div>
      </div>

      <div class="form-group">
        <label for="phone">Phone Number</label>
        <div class="input-wrapper">
          <span>📱</span>
          <input type="tel" id="phone" name="phone" placeholder="Enter your phone number" />
        </div>
      </div>

      <div class="two-column">
        <div class="form-group">
          <label for="dob">Date of Birth</label>
          <div class="input-wrapper">
            <span>📅</span>
            <input type="date" id="dob" name="dob" />
          </div>
        </div>

        <div class="form-group">
          <label for="gender">Gender</label>
          <div class="input-wrapper">
            <span>⚧</span>
            <select id="gender" name="gender">
              <option value="">Select</option>
              <option value="male">Male</option>
              <option value="female">Female</option>
              <option value="other">Other</option>
            </select>
          </div>
        </div>
      </div>

      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrapper">
          <span>🔒</span>
          <input type="password" id="password" name="password" placeholder="Minimum 6 characters" autocomplete="new-password" />
          <span class="show-password" onclick="togglePassword('password', 'eye1')" , id="eye1">👁️</span>
        </div>
      </div>

      <div class="form-group">
        <label for="confirmPassword">Confirm Password</label>
        <div class="input-wrapper">
          <span>🔒</span>
          <input type="password" id="confirmPassword" placeholder="Re-enter your password" />
          <span class="show-password" onclick="togglePassword('confirmPassword', 'eye2')" , id="eye2">👁️</span>
        </div>
      </div>

      <!-- Button changed to type="submit" -->
      <button type="submit" class="btn-register">Create Account</button>

      <div class="divider">or</div>

      <div class="login-link">
        Already have an account? <a href="login.php">Sign in here</a>
      </div>

    </form>

    <div class="footer-note">© 2023 ZA Hospital. All rights reserved.</div>

  </div>
  <?php include 'toaster.php'; ?>

  <div class="container">
     <!-- Rest of your registration layout form code -->
  </div>
  <script>
    function togglePassword(fieldId, iconId) {
      const input = document.getElementById(fieldId);
      const icon = document.getElementById(iconId);
      if (input.type === 'password') {
        input.type = 'text';
        icon.textContent = '🙈';
      } else {
        input.type = 'password';
        icon.textContent = '👁️';
      }
    }
  </script>
</body>

</html>