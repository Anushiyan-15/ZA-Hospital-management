<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include 'db.php';

$error_message = "";

if (isset($_POST['submit_doctor_login'])) {
    $email = isset($_POST['email']) ? $conn->real_escape_string(trim($_POST['email'])) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';

    if (!empty($email) && !empty($password)) {
        // Query users table for matching doctor role
        $sql = "SELECT * FROM users WHERE email = '$email' AND role = 'doctor' LIMIT 1";
        $result = $conn->query($sql);

        if ($result && $result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
            $authenticated = false;
            
            if (password_verify($password, $user_data['password'])) {
                $authenticated = true;
            } else if ($password === $user_data['password']) {
                $authenticated = true;
            }
                
            if ($authenticated) {
                // Set sessions
                $_SESSION['doctor_id']   = intval($user_data['id']);
                $_SESSION['doctor_name'] = $user_data['name'];
                
                unset($_SESSION['error_message']);
                
                // Redirect to doctor dashboard
                $_SESSION['success_message'] = "✅ Login successful! Welcome back, " . $user_data['name'];
                header("Location: doctor_dashboard.php?user_id=" . intval($user_data['id']));
                exit();
            } else {
                $error_message = "❌ Invalid email address or security key combination.";
            }
        } else {
            $error_message = "❌ No registered Doctor account found with this email identifier.";
        }
    } else {
        $error_message = "⚠️ Please fill out both fields to authenticate.";
    }
    
    if (!empty($error_message)) {
        $_SESSION['error_message'] = $error_message;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ZA Hospital - Medical Officer Access Gate</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-slate-950 flex items-center justify-center min-h-screen p-4 font-sans antialiased">

    <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,_var(--tw-gradient-stops))] from-teal-950/40 via-slate-950 to-slate-950 pointer-events-none"></div>

    <div class="max-w-md w-full bg-slate-900/80 backdrop-blur-md rounded-2xl border border-slate-800/80 shadow-2xl overflow-hidden z-10">
        
        <div class="bg-gradient-to-r from-teal-700 to-cyan-800 p-6 text-center border-b border-slate-800">
            <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center mx-auto mb-3 shadow-inner border border-white/10">
                <i class="fa-solid fa-user-doctor text-2xl text-teal-200"></i>
            </div>
            <h1 class="text-xl font-extrabold text-white tracking-tight">ZA Hospital Portal</h1>
            <p class="text-xs text-teal-100 mt-1 uppercase tracking-wider font-bold">Medical Officer Terminal</p>
        </div>

        <div class="p-6 sm:p-8 space-y-6">
            
            <?php if (!empty($_SESSION['error_message'])): ?>
                <div class="p-3.5 bg-rose-950/50 border border-rose-800/60 text-rose-300 rounded-xl flex items-start space-x-2.5 text-xs font-semibold animate-shake">
                    <i class="fa-solid fa-circle-exclamation text-rose-500 text-sm mt-0.5"></i>
                    <span><?php echo $_SESSION['error_message']; ?></span>
                </div>
                <?php unset($_SESSION['error_message']); ?>
            <?php endif; ?>

            <form method="POST" action="doctor_login.php" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold uppercase text-slate-400 tracking-wide mb-1.5">Clinical Email Identifier</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <i class="fa-solid fa-envelope-medical"></i>
                        </span>
                        <input type="email" name="email" required placeholder="dr.name@zahospital.com" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent transition font-medium">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase text-slate-400 tracking-wide mb-1.5">Secure Passkey</label>
                    <div class="relative">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500">
                            <i class="fa-solid fa-key"></i>
                        </span>
                        <input type="password" name="password" required placeholder="••••••••••••" 
                               class="w-full bg-slate-950 border border-slate-800 rounded-xl pl-10 pr-4 py-3 text-sm text-slate-100 placeholder-slate-600 focus:outline-none focus:ring-2 focus:ring-teal-500 focus:border-transparent transition font-medium">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs font-semibold text-slate-500 pt-1">
                    <label class="flex items-center space-x-2 cursor-pointer select-none hover:text-slate-400 transition">
                        <input type="checkbox" class="w-4 h-4 rounded bg-slate-950 border-slate-800 text-teal-600 focus:ring-0 focus:ring-offset-0 ring-offset-slate-950">
                        <span>Remember session</span>
                    </label>
                    <span class="text-teal-500 hover:text-teal-400 transition cursor-pointer">Terminal Reset</span>
                </div>

                <button type="submit" name="submit_doctor_login" 
                        class="w-full bg-gradient-to-r from-teal-600 to-cyan-600 hover:from-teal-500 hover:to-cyan-500 text-white font-bold py-3.5 rounded-xl transition shadow-lg text-sm tracking-wide mt-2 flex items-center justify-center gap-2">
                    <i class="fa-solid fa-right-to-bracket text-xs"></i> Initialize Secure Session
                </button>
            </form>
            
            <div class="border-t border-slate-800/80 pt-4 flex items-center justify-between text-xs font-bold text-slate-500">
                <a href="login.php" class="hover:text-slate-300 transition flex items-center space-x-1">
                    <i class="fa-solid fa-arrow-left"></i> <span>Patient Portal</span>
                </a>
                <span class="text-slate-700">|</span>
                <a href="staff_login.php" class="text-indigo-400 hover:text-indigo-300 transition flex items-center space-x-1">
                    <span>Administrative Access</span> <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</body>
</html>