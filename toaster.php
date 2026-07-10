<?php
// Start session only if it hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!-- 1. The Custom Toast CSS Styles -->
<style>
  .php-toast {
    position: fixed;
    top: 20px;
    left: 20px; /* Positions it in the left corner */
    padding: 14px 24px;
    border-radius: 8px;
    font-family: Arial, sans-serif;
    font-size: 14px;
    font-weight: bold;
    color: white;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
    z-index: 9999;
    animation: slideAndFadeLeft 4s ease-in-out forwards;
  }

  /* Red/Orange Error Gradient */
  .toast-error {
    background: linear-gradient(to left, #ff5f6d, #ffc371);
  }

  /* Fresh Green Success Gradient */
  .toast-success {
    background: linear-gradient(to left, #11998e, #38ef7d);
  }

  /* Updated animation to handle left-side entry and exit */
  @keyframes slideAndFadeLeft {
    0% { transform: translateX(-120%); opacity: 0; }
    10% { transform: translateX(0); opacity: 1; }
    85% { transform: translateX(0); opacity: 1; }
    100% { transform: translateX(-120%); opacity: 0; pointer-events: none; visibility: hidden; }
  }
</style>

<!-- 2. The Conditional HTML Rendering -->
<?php if (isset($_SESSION['error_message'])): ?>
    <div class="php-toast toast-error">
        ⚠️ <?php echo $_SESSION['error_message']; ?>
    </div>
<?php 
    unset($_SESSION['error_message']); 
endif; 
?>

<?php if (isset($_SESSION['success_message'])): ?>
    <div class="php-toast toast-success">
        ✅ <?php echo $_SESSION['success_message']; ?>
    </div>
<?php 
    unset($_SESSION['success_message']); 
endif; 
?>