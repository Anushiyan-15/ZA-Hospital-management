<?php
// 1. INITIALIZE SESSION CORE
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php'; // Make sure this connects to your database instance

$error_message = "";

if (isset($_POST['submit_login'])) {
    // Collect and secure string parameters from the credentials form fields
    $email = isset($_POST['email']) ? $conn->real_escape_string(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($email) && !empty($password)) {
        // Query users table matching your schema specifically looking for administrators
        $sql = "SELECT * FROM users WHERE email = '$email' AND role = 'admin' LIMIT 1";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            $user_data = $result->fetch_assoc();

            // Support both encrypted passwords or native raw string matching for development fallbacks
            $authenticated = false;
            if (password_verify($password, $user_data['password'])) {
                $authenticated = true;
            } else if ($password === $user_data['password']) {
                $authenticated = true; 
            }

            if ($authenticated) {
                $_SESSION['admin_logged'] = true;
                $_SESSION['admin_id']     = intval($user_data['id']);
                $_SESSION['patient_name'] = $user_data['name'];
                unset($_SESSION['welcome_displayed']);
                
                header("Location: Admin_Dashboad.php?admin_id=" . intval($user_data['id']));
                exit();
            } else {
                $error_message = "❌ Invalid administrative email address or password credentials combination.";
            }
        } else {
            $error_message = "❌ System account profile record mapping not found for this administrative email identifier.";
        }
    } else {
        $error_message = "⚠️ Please fill out all required fields before attempting login authentication.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZA Hospital - Admin Security Gate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-900 flex items-center justify-center min-h-screen p-4 font-sans antialiased">

    <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,_var(--tw-gradient-stops))] from-indigo-900/40 via-slate-900 to-slate-900 pointer-events-none"></div>

    <div class="max-w-md w-full bg-slate-800/80 backdrop-blur-md rounded-2xl border border-slate-700/60 shadow-2xl overflow-hidden z-10">
        
        <div class="bg-gradient-to-r from-blue-700 to-indigo-800 p-6 text-center border-b border-slate-700/50">
            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center mx-auto mb-3 shadow-inner">
                <i class="fa-solid fa-user-shield text-2xl text-blue-200"></i>
            </div>
            <h1 class="text-xl font-extrabold text-white tracking-tight">ZA Hospital Hub</h1>
            <p class="text-xs text-blue-200 mt-1 uppercase tracking-wider font-bold">Internal Admin Security Gate</p>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            
            <?php if (!empty($error_message)): ?>
                <div class="p-3.5 bg-rose-950/40 border border-rose-800 text-rose-300 rounded-xl flex items-start space-x-2.5 text-xs font-semibold">
                    <i class="fa-solid fa-triangle-exclamation text-rose-500 text-sm mt-0.5"></i>
                    <span><?php echo $error_message; ?></span>
                </div>
            <?php endif; ?>

            <form method="POST" action="staff_login.php" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-400 tracking-wide mb-1.5">Admin Email Identifier</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <input type="email" name="email" required placeholder="admin@txt.zahospital.com" 
                               class="w-full bg-slate-900/60 border border-slate-700 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition font-medium">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-400 tracking-wide mb-1.5">Secure Authentication Key</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <i class="fa-solid fa-lock"></i>
                        </span>
                        <input type="password" name="password" required placeholder="••••••••••••" 
                               class="w-full bg-slate-900/60 border border-slate-700 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-100 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition font-medium">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs font-semibold text-slate-400 pt-1">
                    <label class="flex items-center space-x-2 cursor-pointer select-none">
                        <input type="checkbox" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-blue-600 focus:ring-0 focus:ring-offset-0">
                        <span>Remember credentials</span>
                    </label>
                    <span class="text-blue-400 hover:underline cursor-pointer">Terminal Help</span>
                </div>

                <button type="submit" name="submit_login" 
                        class="w-full bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-sm tracking-wide mt-2">
                    <i class="fa-solid fa-shield-halved mr-1.5"></i> Authorize Secure Sign In
                </button>
            </form>
            
            <div class="border-t border-slate-700/50 pt-4 text-center">
                <a href="login.php" class="text-xs font-bold text-slate-400 hover:text-white transition flex items-center justify-center space-x-1.5">
                    <i class="fa-solid fa-arrow-left"></i> <span>Return to Public Patient Portal Login</span>
                </a>
            </div>
        </div>
    </div>
</body>
</html>