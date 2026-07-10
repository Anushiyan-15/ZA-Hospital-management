<?php
// 1. SESSION INITIALIZATION: Must be at the absolute top of the file
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure the patient is authenticated
if (!isset($_SESSION['patient_id'])) {
    header("Location: login.php");
    exit();
}

// KILL BROWSER CACHE SO BACK BUTTON FAILS AFTER LOGOUT
header("Cache-Control: no-cache, no-store, must-revalidate"); 
header("Pragma: no-cache"); 
header("Expires: 0");

// Include the database connection layer
include 'db.php';
include 'toaster.php';

// 2. PARAMETER CATCH: Ensure the target ID parameter is active inside the URL
if (!isset($_GET['id'])) {
    header("Location: patient_dashboard.php?id=" . $_SESSION['patient_id']);
    exit();
}

$url_id = intval($_GET['id']);

// 3. SECURITY GUARDRAIL: Prevent cross-account data leaking if a patient manually alters the URL ID
if ($url_id !== intval($_SESSION['patient_id'])) {
    die("<div style='padding:3rem; font-family:sans-serif; text-align:center; color:#e53e3e;'>🛑 Auth Exception: Unauthorized request parameter validation failure.</div>");
}

$profile_query = "SELECT * FROM patients WHERE id = $url_id";
$profile_result = $conn->query($profile_query);
$patient_data = null;
if ($profile_result) {
    $patient_data = $profile_result->fetch_assoc();
}

if (!$patient_data) {
    die("Patient account profile mapping does not exist in our systems.");
}

// Assign database variables dynamically
$patient_db_id   = $patient_data['id'];
$patient_fullname = $patient_data['fullname'];
$patient_email    = $patient_data['email'];
$patient_phone    = $patient_data['phone'];
$patient_dob      = isset($patient_data['dob']) ? $patient_data['dob'] : "Not Provided";

// AJAX: Mark as Read
if (isset($_POST['mark_message_read'])) {
    $msg_id = intval($_POST['msg_id']);
    $conn->query("UPDATE messages SET is_read = 1 WHERE id = $msg_id AND patient_id = $patient_db_id");
    exit();
}

// AJAX: Delete Message
if (isset($_POST['delete_message'])) {
    $msg_id = intval($_POST['msg_id']);
    $conn->query("DELETE FROM messages WHERE id = $msg_id AND patient_id = $patient_db_id");
    exit();
}

// Handle flash session alerts for the redirect form-clearing pattern
$success_alert = isset($_SESSION['success_alert']) ? $_SESSION['success_alert'] : "";
$error_alert = isset($_SESSION['error_alert']) ? $_SESSION['error_alert'] : "";
unset($_SESSION['success_alert'], $_SESSION['error_alert']);

// --- FUNCTION: HANDLE NEW APPOINTMENT BOOKING ---
if (isset($_POST['submit_booking'])) {
    $doctor_id = intval($_POST['doctor_id']);
    $date      = $conn->real_escape_string($_POST['date']);
    $time      = $conn->real_escape_string($_POST['time']);

    $random_otp   = rand(1024, 9876);
    $generated_qr = "MEDPASS-" . $random_otp . "-" . time();

    if (!empty($doctor_id) && !empty($date) && !empty($time)) {
        $query = "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, status, qr_token, otp_code) 
                  VALUES ('$patient_db_id', '$doctor_id', '$date', '$time', 'Pending', '$generated_qr', '$random_otp')";

        if ($conn->query($query)) {
            $_SESSION['success_alert'] = "🏥 Appointment booked successfully! Your pass keys are pending doctor confirmation.";
        } else {
            $_SESSION['error_alert'] = "Database Error: " . $conn->error;
        }
    } else {
        $_SESSION['error_alert'] = "Please complete all fields before submitting.";
    }

    header("Location: patient_dashboard.php?id=" . $url_id);
    exit();
}

// Count unread notifications
$count_unread = 0;
$unread_res = $conn->query("SELECT COUNT(*) as total FROM messages WHERE patient_id = $patient_db_id AND is_read = 0");
if ($unread_res) {
    $unread_data = $unread_res->fetch_assoc();
    $count_unread = $unread_data['total'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Patient Management Hub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    <style>
        #messageDetailModal:target {
            display: flex !important;
        }
    </style>
</head>

<body class="bg-slate-50 text-slate-800 font-sans min-h-screen flex flex-col md:flex-row">

    <aside class="w-full md:w-64 bg-slate-900 text-slate-300 p-6 flex flex-col justify-between shadow-xl">
        <div class="space-y-6">
            <div class="flex items-center space-x-3 pb-4 border-b border-slate-800">
                <div class="bg-blue-600 text-white p-2.5 rounded-xl shadow-md">
                    <i class="fa-solid fa-house-medical text-lg"></i>
                </div>
                <div>
                    <h2 class="text-white font-bold text-lg tracking-tight">MedCore</h2>
                    <span class="text-xs text-blue-400 font-medium font-mono">Patient Portal</span>
                </div>
            </div>

            <nav class="space-y-1.5">
                <a href="" class="flex items-center space-x-3 px-4 py-2.5 rounded-lg bg-blue-600 text-white font-medium transition shadow-sm"><i class="fa-solid fa-chart-line w-5"></i> <span>Dashboard Main</span></a>
                <a href="#bookingFormCard" class="flex items-center space-x-3 px-4 py-2.5 rounded-lg hover:bg-slate-800 hover:text-white transition"><i class="fa-solid fa-calendar-plus w-5"></i> <span>Book Appointment</span></a>

                <button onclick="openMessageModal()"
                    class="relative flex items-center space-x-3 px-4 py-2.5 rounded-lg hover:bg-slate-800 transition w-full text-left">
                    <i class="fa-solid fa-envelope w-5"></i>
                    <span>Inbox Messages</span>
                    <span id="globalUnreadBadge"
                        class="absolute right-4 top-2 bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full <?php echo ($count_unread == 0) ? 'hidden' : ''; ?>">
                        <?php echo $count_unread; ?>
                    </span>
                </button>

                <button onclick="openHistoryModal()"
                    class="relative flex items-center space-x-3 px-4 py-2.5 rounded-lg hover:bg-slate-800 transition w-full text-left text-slate-300">
                    <i class="fa-solid fa-clock-rotate-left w-5 text-indigo-400"></i>
                    <span>Booking History</span>
                </button>

                <button onclick="openReportsModal()"
                    class="relative flex items-center space-x-3 px-4 py-2.5 rounded-lg text-slate-300 hover:bg-slate-800 hover:text-white transition w-full text-left font-medium">
                    <i class="fa-solid fa-notes-medical w-5"></i>
                    <span>Clinical Reports</span>
                </button>
            </nav>
        </div>

        <div class="pt-6 border-t border-slate-800 mt-6">
            <a href="logout.php" onclick="alert('Logging session out...');" class="w-full flex items-center space-x-3 px-4 py-2.5 rounded-lg text-red-400 hover:bg-red-950/40 hover:text-red-300 font-medium transition text-left">
                <i class="fa-solid fa-right-from-bracket w-5"></i>
                <span>Logout Portal</span>
            </a>
        </div>
    </aside>

    <main id="overviewSection" class="flex-1 p-6 md:p-10 space-y-8 overflow-y-auto">

        <?php if (!empty($success_alert)): ?>
            <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center space-x-3 shadow-sm"><i class="fa-solid fa-circle-check text-emerald-500 text-lg"></i> <span class="text-sm font-semibold"><?php echo $success_alert; ?></span></div>
        <?php endif; ?>
        <?php if (!empty($error_alert)): ?>
            <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center space-x-3 shadow-sm"><i class="fa-solid fa-circle-xmark text-rose-500 text-lg"></i> <span class="text-sm font-semibold"><?php echo $error_alert; ?></span></div>
        <?php endif; ?>

        <div class="flex flex-col md:flex-row md:items-center md:justify-between border-b pb-5 gap-4">
            <div>
                <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Patient Management Console</h1>
                <p class="text-sm text-slate-500 mt-1">Review validation security clearance passes, check active treatment charts, and schedule care.</p>
            </div>
            <div class="bg-white border rounded-xl px-4 py-2.5 shadow-sm text-right self-start md:self-auto">
                <span class="text-xs uppercase font-bold text-slate-400 tracking-wider block">System Timestamp</span>
                <span class="text-sm font-bold text-slate-700"><i class="fa-regular fa-clock text-blue-500 mr-1"></i> <?php echo date("F d, Y"); ?></span>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="bg-gradient-to-r from-blue-700 to-indigo-800 px-6 py-4 flex justify-between items-center">
                <h2 class="text-white font-bold flex items-center"><i class="fa-solid fa-id-card mr-2 text-blue-200"></i> Personal Identification Profile</h2>
                <span class="bg-blue-500/30 text-blue-100 border border-blue-400/20 px-2.5 py-0.5 rounded-full text-xs font-mono">ID: <?php echo md5($patient_db_id); ?></span>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 bg-slate-50/50">
                <div class="space-y-1">
                    <span class="text-xs uppercase tracking-wider font-bold text-slate-400">Full Name</span>
                    <p class="text-base font-bold text-slate-800"><?php echo $patient_fullname; ?></p>
                </div>
                <div class="space-y-1">
                    <span class="text-xs uppercase tracking-wider font-bold text-slate-400">Email Address</span>
                    <p class="text-base font-medium text-slate-700"><?php echo $patient_email; ?></p>
                </div>
                <div class="space-y-1">
                    <span class="text-xs uppercase tracking-wider font-bold text-slate-400">Mobile Phone</span>
                    <p class="text-base font-medium text-slate-700"><?php echo $patient_phone; ?></p>
                </div>
                <div class="space-y-1">
                    <span class="text-xs uppercase tracking-wider font-bold text-slate-400">Date of Birth</span>
                    <p class="text-base font-medium text-slate-700"><?php echo $patient_dob; ?></p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">

            <div id="bookingFormCard" class="lg:col-span-2 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-5">
                <div class="border-b pb-2 flex items-center justify-between">
                    <h2 class="text-xl font-bold text-slate-900 flex items-center"><i class="fa-solid fa-calendar-check text-blue-600 mr-2"></i> Book Medical Appointment</h2>
                    <span class="text-xs text-slate-400 font-semibold">Realtime Provider Check</span>
                </div>

                <form method="POST" class="space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Required Specialization</label>
                            <select name="specialization" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
                                <option value="">-- Choose Specialization Category --</option>
                                <option value="Neurologist">Neurologist (Brain & Nervous System)</option>
                                <option value="Eye Specialist">Eye Specialist (Ophthalmology)</option>
                                <option value="Cardiologist">Cardiologist (Heart Health)</option>
                                <option value="General Physician">General Physician (Routine Checkup)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Select Physician & Specialization Unit</label>
                            <select name="doctor_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
                                <option value="">-- Select Specialist Profile --</option>
                                <?php
                                $sql = "SELECT d.id AS doctor_table_id, u.name, d.specialization 
                                        FROM doctors d 
                                        INNER JOIN users u ON d.user_id = u.id 
                                        WHERE u.role = 'doctor' 
                                        ORDER BY u.name ASC";
                                $doctor_query = $conn->query($sql);

                                if ($doctor_query && $doctor_query->num_rows > 0) {
                                    while ($doc = $doctor_query->fetch_assoc()) {
                                        echo "<option value='{$doc['doctor_table_id']}'>Dr. {$doc['name']} ({$doc['specialization']})</option>";
                                    }
                                } else {
                                    echo "<option value=''>No doctors found in system</option>";
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Preferred Date</label>
                            <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Target Hours Window</label>
                            <select name="time" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
                                <option value="09:00:00">09:00 AM - 10:00 AM</option>
                                <option value="11:00:00">11:00 AM - 12:00 PM</option>
                                <option value="14:30:00">02:30 PM - 03:30 PM</option>
                                <option value="16:00:00">04:00 PM - 05:00 PM</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" name="submit_booking" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl transition shadow-md text-sm tracking-wide">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> File Appointment Booking Request
                    </button>
                </form>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                <h2 class="text-lg font-bold text-slate-900 flex items-center"><i class="fa-solid fa-qrcode text-emerald-600 mr-2"></i> Active Clearance Pass</h2>

                <?php
                $escaped_name = mysqli_real_escape_string($conn, $patient_db_id);
                $latest_pass = $conn->query("SELECT * FROM appointments 
                                         WHERE patient_id='$escaped_name' AND status != 'Cancelled' 
                                         ORDER BY id DESC 
                                         LIMIT 1");

                if ($latest_pass && $pass_row = $latest_pass->fetch_assoc()) {
                ?>
                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-3 rounded-xl text-center text-xs font-bold uppercase tracking-wider flex items-center justify-center space-x-2">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i> <span>Authorized by Doctor</span>
                    </div>
                    <div class="flex justify-center p-4 bg-slate-50 border border-dashed border-slate-300 rounded-2xl shadow-inner">
                        <div id="activeQrTarget"></div>
                        <script>
                            document.getElementById("activeQrTarget").innerHTML = "";
                            new QRCode(document.getElementById("activeQrTarget"), {
                                text: "<?php echo $pass_row['qr_token']; ?>",
                                width: 135,
                                height: 135,
                                colorDark: "#0f172a",
                                colorLight: "#f8fafc"
                            });
                        </script>
                    </div>
                    <div class="text-center bg-slate-50 rounded-xl p-3 border">
                        <span class="text-xs text-slate-400 font-bold uppercase tracking-widest block mb-0.5">Verification OTP</span>
                        <span class="text-3xl font-black text-slate-800 tracking-widest font-mono"><?php echo $pass_row['otp_code']; ?></span>
                    </div>
                <?php } else { ?>
                    <div class="text-center py-12 px-4 border-2 border-dashed border-slate-200 rounded-2xl bg-slate-50 space-y-3">
                        <div class="w-12 h-12 rounded-full bg-amber-50 border border-amber-200 flex items-center justify-center mx-auto text-amber-500">
                            <i class="fa-solid fa-spinner animate-spin"></i>
                        </div>
                        <p class="font-bold text-slate-800 text-sm">No Active Approved Passes</p>
                        <p class="text-[11px] text-slate-400 font-medium">Your passes will appear here automatically as soon as the administrator or doctor confirms your scheduled window.</p>
                    </div>
                <?php } ?>
            </div>
        </div>

        <div id="bookingHistoryModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden items-center justify-center p-4 z-50 transition-all duration-350">
            <div class="bg-white rounded-2xl max-w-3xl w-full shadow-2xl border border-slate-200/60 overflow-hidden flex flex-col max-h-[85vh]">

                <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-5 text-white flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="bg-indigo-500/20 text-indigo-400 p-2 rounded-xl border border-indigo-500/30">
                            <i class="fa-solid fa-history text-base"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm tracking-tight text-slate-100">Comprehensive Booking History</h3>
                            <p class="text-[10px] text-slate-400 font-medium">Live Database Sync Status Panel</p>
                        </div>
                    </div>
                    <button onclick="closeHistoryModal()" class="text-slate-400 hover:text-white transition-colors text-2xl font-light leading-none">&times;</button>
                </div>

                <div class="flex-1 overflow-x-auto p-5 bg-slate-50/50">
                    <table class="w-full text-left text-xs text-slate-600 border-collapse bg-white rounded-xl overflow-hidden shadow-sm ring-1 ring-slate-200/50">
                        <thead class="bg-slate-900 text-slate-100 font-semibold uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="p-4">Appointment ID</th>
                                <th class="p-4">Physician Name</th>
                                <th class="p-4">Consultant Unit ID</th>
                                <th class="p-4">Target Calendar Window</th>
                                <th class="p-4 text-center">Status Parameters</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            <?php
                            $sql_history = "SELECT a.*, u.name AS doctor_name 
                                    FROM appointments a 
                                    INNER JOIN doctors d ON a.doctor_id = d.id 
                                    INNER JOIN users u ON d.user_id = u.id 
                                    WHERE a.patient_id = '$patient_db_id' ORDER BY a.id DESC";

                            $bookings_history = $conn->query($sql_history);

                            if ($bookings_history && $bookings_history->num_rows > 0) {
                                while ($hist_row = $bookings_history->fetch_assoc()) {
                                    $current_status = strtolower(trim($hist_row['status']));

                                    $isDone = ($current_status == 'accepted' || $current_status == 'confirmed' || $current_status == 'completed');

                                    if ($current_status == 'completed') {
                                        $badge_color = "bg-emerald-100 text-emerald-800 border-emerald-300";
                                        $status_text = "<i class='fa-solid fa-circle-check mr-1 text-emerald-600'></i> Completed";
                                    } else if ($current_status == 'cancelled') {
                                        // Red badge explicitly handled for cancelled records
                                        $badge_color = "bg-rose-50 text-rose-700 border-rose-200";
                                        $status_text = "<i class='fa-solid fa-circle-xmark mr-1 text-rose-500'></i> Cancelled";
                                    } else if ($isDone) {
                                        $badge_color = "bg-emerald-50 text-emerald-700 border-emerald-200";
                                        $status_text = "<i class='fa-solid fa-circle-check mr-1 text-emerald-600'></i> Confirmed";
                                    } else {
                                        $badge_color = "bg-amber-50 text-amber-700 border-amber-200";
                                        $status_text = "<i class='fa-solid fa-clock mr-1 text-amber-500 animate-pulse'></i> Pending";
                                    }

                                    echo "<tr class='hover:bg-slate-50/80 transition-colors'>
                                <td class='p-4 font-mono font-bold text-indigo-600'>#APT-{$hist_row['id']}</td>
                                <td class='p-4 font-bold text-slate-900'><i class='fa-solid fa-user-doctor text-indigo-500 mr-1.5 opacity-70'></i>Dr. {$hist_row['doctor_name']}</td>
                                <td class='p-4 font-mono text-slate-500'>ID: #{$hist_row['doctor_id']}</td>
                                <td class='p-4 text-slate-600'>{$hist_row['appointment_date']} <span class='text-slate-300 mx-1'>|</span> <span class='font-mono text-[11px]'>{$hist_row['appointment_time']}</span></td>
                                <td class='p-4 text-center'><span class='inline-flex items-center px-2.5 py-1 rounded-full border text-[10px] font-bold shadow-sm $badge_color'>$status_text</span></td>
                            </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='5' class='p-12 text-center text-slate-400 text-xs font-semibold'><i class='fa-regular fa-folder-open block text-2xl mb-2 opacity-40'></i>No previous historical bookings processed for this profile.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="bg-slate-50 p-4 flex justify-end border-t border-slate-200/60 shadow-inner">
                    <button onclick="closeHistoryModal()" class="bg-slate-900 hover:bg-slate-800 text-slate-100 font-semibold px-5 py-2.5 rounded-xl text-xs transition shadow-sm tracking-wide">
                        Back
                    </button>
                </div>

            </div>
        </div>

        <div id="clinicalReportsModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden items-center justify-center p-4 z-50 transition-all duration-350">
            <div class="bg-white rounded-2xl max-w-4xl w-full shadow-2xl border border-slate-200/60 overflow-hidden flex flex-col max-h-[85vh]">

                <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-5 text-white flex items-center justify-between border-b border-slate-800">
                    <div class="flex items-center space-x-3">
                        <div class="bg-indigo-500/20 text-indigo-400 p-2 rounded-xl border border-indigo-500/30">
                            <i class="fa-solid fa-file-invoice-paragraph text-base text-indigo-400"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-sm tracking-tight text-slate-100">Clinical History & Medical Reports</h3>
                            <p class="text-[10px] text-slate-400 font-medium">Secure Encryption Block</p>
                        </div>
                    </div>
                    <button onclick="closeReportsModal()" class="text-slate-400 hover:text-white transition-colors text-2xl font-light leading-none">&times;</button>
                </div>

                <div class="flex-1 overflow-x-auto p-5 bg-slate-50/50">
                    <table class="w-full text-left text-sm text-slate-600 border-collapse bg-white rounded-xl overflow-hidden shadow-sm ring-1 ring-slate-200/50">
                        <thead class="bg-slate-900 text-slate-100 font-semibold uppercase tracking-wider text-[10px]">
                            <tr>
                                <th class="p-4">Date Documented</th>
                                <th class="p-4">Diagnosing Physician</th>
                                <th class="p-4">Clinical Diagnosis</th>
                                <th class="p-4">Prescription Mapping Details</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php
                            $reports_history = $conn->query("SELECT mr.*, u.name AS attending_doctor 
                                                             FROM medical_reports mr
                                                             LEFT JOIN users u ON mr.doctor_id = u.id 
                                                             WHERE mr.patient_id='$patient_db_id' 
                                                             ORDER BY mr.id DESC");
                            if ($reports_history && $reports_history->num_rows > 0) {
                                while ($rep_row = $reports_history->fetch_assoc()) {
                                    $report_date = isset($rep_row['created_at']) ? $rep_row['created_at'] : (isset($rep_row['date_created']) ? $rep_row['date_created'] : 'N/A');

                                    $doctor_display_name = isset($rep_row['attending_doctor']) ? $rep_row['attending_doctor'] : 'Hospital Specialist';

                                    echo "<tr class='hover:bg-slate-50/50 transition-colors'>
                                <td class='p-4 text-xs font-semibold text-slate-900'><i class='fa-regular fa-calendar text-slate-400 mr-1.5'></i>{$report_date}</td>
                                <td class='p-4 text-xs font-bold text-slate-700'><i class='fa-solid fa-user-md text-indigo-500 mr-1.5 opacity-70'></i>Dr. " . htmlspecialchars($doctor_display_name) . "</td>
                                <td class='p-4 text-xs'><span class='bg-indigo-50 border border-indigo-100 text-indigo-800 px-2.5 py-1 rounded-lg font-medium'>" . htmlspecialchars($rep_row['diagnosis']) . "</span></td>
                                <td class='p-4 text-xs text-slate-500 max-w-xs leading-relaxed font-mono whitespace-pre-line'>" . htmlspecialchars($rep_row['prescription']) . "</td>
                            </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4' class='p-12 text-center text-slate-400 text-xs font-medium'><i class='fa-solid fa-folder-open block text-2xl mb-2 opacity-40'></i>No medical validation updates cataloged.</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>

                <div class="bg-slate-50 p-4 flex justify-end border-t border-slate-200/60 shadow-inner">
                    <button onclick="closeReportsModal()" class="bg-slate-900 hover:bg-slate-800 text-slate-100 font-semibold px-5 py-2.5 rounded-xl text-xs transition shadow-sm tracking-wide">
                        Back
                    </button>
                </div>

            </div>
        </div>

    </main>

    <div id="messagePopupModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden items-center justify-center p-4 z-50 transition-all duration-350">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200/60 overflow-hidden flex flex-col max-h-[85vh] transform scale-100">
            <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 p-5 text-white flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <div class="bg-indigo-500/20 text-indigo-400 p-2 rounded-xl border border-indigo-500/30"><i class="fa-solid fa-inbox text-base"></i></div>
                    <div>
                        <h3 class="font-bold text-sm tracking-tight text-slate-100">Patient Care Inbox</h3>
                        <p class="text-[10px] text-slate-400 font-medium">Click a message to view details</p>
                    </div>
                </div>
                <button onclick="closeMessageModal()" class="text-slate-400 hover:text-white transition-colors text-2xl font-light leading-none">&times;</button>
            </div>
            <div class="flex-1 overflow-y-auto p-5 space-y-3.5 bg-slate-50/50">
                <?php
                $msg_list = $conn->query("SELECT id, patient_id, appointment_id, message_text, is_read, created_at 
                                      FROM messages WHERE patient_id = $patient_db_id");
                if ($msg_list && $msg_list->num_rows > 0) {
                    while ($m = $msg_list->fetch_assoc()) {
                        $isUnread = ($m['is_read'] == 0);
                        $bg_border_color = $isUnread ? 'bg-white border-l-4 border-indigo-600 shadow-sm ring-1 ring-slate-100 text-slate-800' : 'bg-slate-100/40 border border-slate-200/60 text-slate-500 opacity-80';
                ?>
                        <div id="msg-card-<?php echo $m['id']; ?>" data-json="<?php echo htmlspecialchars(json_encode($m), ENT_QUOTES, 'UTF-8'); ?>" onclick="openDetailModal(this)" class="p-4 rounded-xl flex flex-col gap-2 cursor-pointer hover:bg-slate-50 hover:border-slate-300 transition-all duration-200 <?php echo $bg_border_color; ?>">
                            <div class="flex justify-between items-center w-full text-[10px] font-bold uppercase tracking-wider opacity-75 border-b border-slate-100 pb-1.5">
                                <span class="flex items-center gap-1.5"><i class="fa-solid <?php echo $isUnread ? 'fa-envelope text-indigo-600' : 'fa-envelope-open text-slate-400'; ?>"></i>Message ID: #<?php echo $m['id']; ?></span>
                                <?php if (!empty($m['appointment_id'])): ?><span class="bg-indigo-50 border border-indigo-100 text-indigo-700 font-mono px-1.5 py-0.5 rounded text-[9px]">Ref: <?php echo $m['appointment_id']; ?></span><?php endif; ?>
                            </div>
                            <p class="text-xs font-medium leading-relaxed truncate"><?php echo htmlspecialchars($m['message_text']); ?></p>
                            <?php if (!empty($m['created_at'])): ?><span class="text-[9px] text-right font-mono opacity-60 mt-0.5 block"><i class="fa-regular fa-clock mr-1 text-[8px]"></i><?php echo $m['created_at']; ?></span><?php endif; ?>
                        </div>
                <?php
                    }
                } else {
                    echo "<div class='text-slate-400 text-center py-20 flex flex-col items-center justify-center gap-3'>
                        <div class='w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center border border-slate-200 text-slate-400'><i class='fa-regular fa-envelope text-xl'></i></div>
                        <p class='font-semibold text-xs tracking-wide'>Your notification feed is completely clear.</p>
                      </div>";
                }
                ?>
            </div>
            <div class="bg-slate-50 p-4 flex justify-end border-t border-slate-200/60 shadow-inner">
                <button onclick="closeMessageModal()" class="bg-slate-900 hover:bg-slate-800 text-slate-100 font-semibold px-5 py-2.5 rounded-xl text-xs transition shadow-sm tracking-wide">Back</button>
            </div>
        </div>
    </div>

    <div id="messageDetailModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-md hidden items-center justify-center p-4 z-[60] transition-all duration-350">
        <div class="bg-white rounded-2xl max-w-md w-full shadow-2xl border border-slate-200/60 overflow-hidden flex flex-col transform scale-100">
            <div class="bg-slate-900 p-5 text-white flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <div class="bg-emerald-500/20 text-emerald-400 p-2 rounded-xl border border-emerald-500/30"><i class="fa-solid fa-file-waveform text-base"></i></div>
                    <h3 class="font-bold text-sm tracking-tight text-slate-100">Verification Inspection</h3>
                </div>
                <button onclick="closeDetailModal()" class="text-slate-400 hover:text-white transition-colors text-2xl font-light leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-5 bg-white">
                <div class="flex justify-between items-center text-[10px] uppercase font-bold tracking-wider text-slate-400 border-b border-slate-100 pb-3">
                    <span id="detailRecordId" class="font-mono text-slate-500">Record ID: #0</span>
                    <span id="detailApptRef" class="bg-indigo-50 border border-indigo-100 text-indigo-700 px-2 py-0.5 rounded font-mono text-[9px] hidden"></span>
                </div>
                <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 shadow-inner">
                    <p id="detailMessageText" class="text-xs text-slate-700 leading-relaxed whitespace-pre-wrap font-medium"></p>
                </div>
                <div class="flex justify-end items-center opacity-60"><span id="detailTimestamp" class="text-[9px] font-mono tracking-tight"></span></div>
            </div>
            <div class="bg-slate-50 p-4 flex justify-between items-center border-t border-slate-200/60 gap-3">
                <button onclick="backToMessageList()" class="bg-white hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold px-4 py-2.5 rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-left text-slate-400 text-[10px]"></i> Back to List
                </button>
                <div class="flex items-center gap-2">
                    <button id="modalMarkReadBtn" onclick="handleMarkRead()" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-4 py-2.5 rounded-xl text-xs transition shadow-sm flex items-center gap-1.5">
                        <i class="fa-solid fa-check text-[10px]"></i> Mark Read
                    </button>
                    <button id="modalDeleteBtn" onclick="handleDeleteMessage()" class="bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-100 font-semibold px-4 py-2.5 rounded-xl text-xs transition flex items-center gap-1.5">
                        <i class="fa-solid fa-trash text-[10px]"></i> Delete
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        let activeMessageData = null;

        function openMessageModal() {
            const listModal = document.getElementById('messagePopupModal');
            listModal.classList.remove('hidden');
            listModal.classList.add('flex');
            window.location.hash = 'messagePopupModal';
        }

        function closeMessageModal() {
            const listModal = document.getElementById('messagePopupModal');
            listModal.classList.remove('flex');
            listModal.classList.add('hidden');
            history.replaceState("", document.title, window.location.pathname + window.location.search);
        }

        function openDetailModal(element) {
            const messageObject = JSON.parse(element.getAttribute('data-json'));
            activeMessageData = messageObject;

            document.getElementById('detailRecordId').innerText = `Record ID: #${messageObject.id}`;
            document.getElementById('detailMessageText').innerText = messageObject.message_text;
            document.getElementById('detailTimestamp').innerText = messageObject.created_at || '';

            const apptBadge = document.getElementById('detailApptRef');
            if (messageObject.appointment_id) {
                apptBadge.innerText = `Appt Ref: ${messageObject.appointment_id}`;
                apptBadge.classList.remove('hidden');
            } else {
                apptBadge.classList.add('hidden');
            }

            const readBtn = document.getElementById('modalMarkReadBtn');
            if (parseInt(messageObject.is_read) === 1) {
                readBtn.classList.add('hidden');
            } else {
                readBtn.classList.remove('hidden');
            }

            document.getElementById('messagePopupModal').classList.add('hidden');
            document.getElementById('messagePopupModal').classList.remove('flex');
            document.getElementById('messageDetailModal').classList.remove('hidden');
            document.getElementById('messageDetailModal').classList.add('flex');
            window.location.hash = 'messageDetailModal';
        }

        function closeDetailModal() {
            activeMessageData = null;
            document.getElementById('messageDetailModal').classList.add('hidden');
            document.getElementById('messageDetailModal').classList.remove('flex');
            history.replaceState("", document.title, window.location.pathname + window.location.search);
        }

        function backToMessageList() {
            document.getElementById('messageDetailModal').classList.add('hidden');
            document.getElementById('messageDetailModal').classList.remove('flex');
            document.getElementById('messagePopupModal').classList.remove('hidden');
            document.getElementById('messagePopupModal').classList.add('flex');
            window.location.hash = 'messagePopupModal';
        }

        function handleMarkRead() {
            if (!activeMessageData) return;
            const formData = new FormData();
            formData.append('mark_message_read', '1');
            formData.append('msg_id', activeMessageData.id);

            fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(() => {
                    const card = document.getElementById(`msg-card-${activeMessageData.id}`);
                    if (card) {
                        card.className = "p-3 rounded-xl flex flex-col gap-1.5 cursor-pointer hover:scale-[1.01] transition-transform bg-slate-100/70 border border-slate-200 text-slate-500";
                        const icon = card.querySelector('.fa-envelope');
                        if (icon) icon.className = "fa-solid fa-envelope-open text-slate-400";
                    }
                    const counter = document.getElementById('globalUnreadBadge');
                    if (counter) {
                        let currentCount = parseInt(counter.innerText) || 0;
                        if (currentCount > 1) {
                            counter.innerText = currentCount - 1;
                        } else {
                            counter.classList.add('hidden');
                        }
                    }
                    backToMessageList();
                }).catch(err => console.error(err));
        }

        function handleDeleteMessage() {
            if (!activeMessageData || !confirm("Are you sure?")) return;
            const formData = new FormData();
            formData.append('delete_message', '1');
            formData.append('msg_id', activeMessageData.id);

            fetch(window.location.href, {
                    method: 'POST',
                    body: formData
                })
                .then(() => {
                    const card = document.getElementById(`msg-card-${activeMessageData.id}`);
                    if (card) card.remove();
                    backToMessageList();
                }).catch(err => console.error(err));
        }

        function openHistoryModal() {
            document.getElementById('bookingHistoryModal').classList.remove('hidden');
            document.getElementById('bookingHistoryModal').classList.add('flex');
            window.location.hash = 'bookingHistoryModal';
        }

        document.onkeydown = function(evt) {
            evt = evt || window.event;
            if (evt.keyCode == 27) {
                closeHistoryModal();
                closeReportsModal();
                closeMessageModal();
                closeDetailModal();
            }
        };

        function closeHistoryModal() {
            document.getElementById('bookingHistoryModal').classList.add('hidden');
            document.getElementById('bookingHistoryModal').classList.remove('flex');
            history.replaceState("", document.title, window.location.pathname + window.location.search);
        }

        function openReportsModal() {
            document.getElementById('clinicalReportsModal').classList.remove('hidden');
            document.getElementById('clinicalReportsModal').classList.add('flex');
            window.location.hash = 'clinicalReportsModal';
        }

        function closeReportsModal() {
            document.getElementById('clinicalReportsModal').classList.add('hidden');
            document.getElementById('clinicalReportsModal').classList.remove('flex');
            history.replaceState("", document.title, window.location.pathname + window.location.search);
        }

        window.addEventListener('click', function(e) {
            if (e.target === document.getElementById('messagePopupModal')) closeMessageModal();
            if (e.target === document.getElementById('messageDetailModal')) closeDetailModal();
            if (e.target === document.getElementById('bookingHistoryModal')) closeHistoryModal();
            if (e.target === document.getElementById('clinicalReportsModal')) closeReportsModal();
        });
    </script>
</body>

</html>