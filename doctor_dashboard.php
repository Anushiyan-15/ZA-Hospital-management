<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Ensure the doctor is authenticated
if (!isset($_SESSION['user_id']) && !isset($_SESSION['doctor_id'])) {
    header("Location: doctor_login.php");
    exit();
}

// KILL BROWSER CACHE SO BACK BUTTON FAILS AFTER LOGOUT
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");


include 'db.php';
include 'toaster.php';

if (!function_exists('check_auth')) {
    function check_auth()
    {
        if (!isset($_SESSION['doctor_id']) && !isset($_GET['user_id'])) {
            header("Location: doctor_login.php");
            exit();
        }
    }
}

check_auth();

// 1. GATE CONTROL CHECK: Ensure the user is authenticated as a doctor
if (isset($_GET['user_id'])) {
    $user_id = mysqli_real_escape_string($conn, trim($_GET['user_id']));
} else if (isset($_SESSION['doctor_id'])) {
    $user_id = $_SESSION['doctor_id'];
} else {
    header("Location: doctor_login.php");
    exit();
}

// 2. FETCH SYSTEM USER INFRASTRUCTURE DATA DIRECTLY FROM USERS TABLE
$doctor_query = $conn->query("SELECT id, name, email FROM users WHERE id = '$user_id' LIMIT 1");

if ($doctor_query && $doctor_query->num_rows > 0) {
    $doctor_profile = $doctor_query->fetch_assoc();

    $_SESSION['doctor_id'] = intval($user_id);
    $_SESSION['doctor_name'] = $doctor_profile['name'];

    $doctor_profile['doctor_name'] = $doctor_profile['name'];
    $doctor_profile['specialisation'] = "General Medical Officer";
} else {
    header("Location: doctor_login.php");
    exit();
}

// Initialize workspace engine operational states
$verified_patient = null;
$verified_appointment = null;
$verification_message = "";
$patient_history_records = [];

// Maintain active selection across postbacks if session cache data exists
// 3. ACTION: Process QR Token or OTP Verification Form Submission
if (isset($_POST['verify_clearance_pass'])) {
    $search_token = mysqli_real_escape_string($conn, trim($_POST['clearance_token']));
    $_SESSION['last_verified_token'] = $search_token;

    $verify_query = $conn->query("SELECT a.*, p.fullname AS patient_name, p.id AS patient_db_ref 
                                  FROM appointments a 
                                  INNER JOIN patients p ON a.patient_id = p.id 
                                  WHERE (a.qr_token = '$search_token' OR a.otp_code = '$search_token')
                                  ORDER BY a.id DESC LIMIT 1");

    if ($verify_query && $verify_query->num_rows > 0) {
        $temp_appointment = $verify_query->fetch_assoc();
        $appt_id_update = $temp_appointment['id'];
        $current_status = strtolower($temp_appointment['status']); // Safely standardized to lowercase

        // 1. Check if the booking is explicitly 'accepted'
        if ($current_status === 'accepted') {
            // Update status to completed now that the OTP is successfully checked
            $conn->query("UPDATE appointments SET status = 'completed' WHERE id = '$appt_id_update'");
            $temp_appointment['status'] = 'completed';

            $verified_appointment = $temp_appointment;
            $verified_patient = [
                'id' => $verified_appointment['patient_db_ref'],
                'name' => $verified_appointment['patient_name']
            ];

            if (!isset($_POST['submit_medical_report'])) {
                $_SESSION['success_message'] = "Pass Verified successfully! Patient medical dossier decrypted.";
            }

            // Fetch Complete Medical History Records for the active workspace
            $p_id_history = intval($verified_patient['id']);
            $history_query = $conn->query("SELECT mr.*, u.name AS doc_written_name 
                                           FROM medical_reports mr
                                           LEFT JOIN users u ON mr.doctor_id = u.id
                                           WHERE mr.patient_id = '$p_id_history' 
                                           ORDER BY mr.id DESC");
            if ($history_query) {
                while ($row = $history_query->fetch_assoc()) {
                    $patient_history_records[] = $row;
                }
            }

        // 2. If it is already completed
        } elseif ($current_status === 'completed') {
            $verified_appointment = null;
            $verified_patient = null;
            unset($_SESSION['last_verified_token']);

            if (!isset($_POST['submit_medical_report'])) {
                $_SESSION['success_error'] = "Access Denied: This OTP/Pass has already been completed.";
            }

        // 3. If it is cancelled or rejected
        } elseif ($current_status === 'Cancelled' || $current_status === 'rejected') {
            $verified_appointment = null;
            $verified_patient = null;
            unset($_SESSION['last_verified_token']);

            if (!isset($_POST['submit_medical_report'])) {
                $_SESSION['success_error'] = "Access Denied: This booking slot has been Cancelled or Rejected.";
            }

        // 4. Any other status (like 'pending' where it hasn't been accepted yet by the system)
        } else {
            $verified_appointment = null;
            $verified_patient = null;
            unset($_SESSION['last_verified_token']);

            if (!isset($_POST['submit_medical_report'])) {
                $_SESSION['success_error'] = "Access Denied: Booking is current set to '" . ucfirst($current_status) . "'. It must be 'Accepted' before verification.";
            }
        }

    } else {
        $verified_appointment = null;
        $verified_patient = null;
        $_SESSION['success_error'] = "Invalid Clearance Pass. No matches or token expired.";
        unset($_SESSION['last_verified_token']);
    }
}

// 4. ACTION: Process New Medical Report Submission
if (isset($_POST['submit_medical_report'])) {
    $form_appointment_id = intval($_POST['db_appointment_id']);
    $form_patient_id     = intval($_POST['db_patient_id']);
    $form_doctor_id      = intval($_SESSION['doctor_id']);
    $diagnosis           = mysqli_real_escape_string($conn, $_POST['diagnosis']);
    $prescription        = mysqli_real_escape_string($conn, $_POST['prescription']);

    if (!empty($diagnosis) && !empty($prescription)) {
        $insert_sql = "INSERT INTO medical_reports (appointment_id, patient_id, doctor_id, diagnosis, prescription) 
                       VALUES ('$form_appointment_id', '$form_patient_id', '$form_doctor_id', '$diagnosis', '$prescription')";

        if ($conn->query($insert_sql)) {
            $verification_message = "<div class='bg-emerald-600 text-white p-4 rounded-xl text-xs font-bold flex items-center gap-2 shadow-lg'><i class='fa-solid fa-cloud-arrow-up text-base'></i> Success! Clinical Medical Report has been saved to the database.</div>";

            $patient_history_records = [];
            $history_query = $conn->query("SELECT mr.*, u.name AS doc_written_name 
                                           FROM medical_reports mr
                                           LEFT JOIN users u ON mr.doctor_id = u.id
                                           WHERE mr.patient_id = '$form_patient_id' 
                                           ORDER BY mr.id DESC");
            if ($history_query) {
                while ($row = $history_query->fetch_assoc()) {
                    $patient_history_records[] = $row;
                }
            }
        } else {
            $verification_message = "<div class='bg-rose-600 text-white p-4 rounded-xl text-xs font-bold flex items-center gap-2 shadow-lg'><i class='fa-solid fa-triangle-exclamation'></i> Database Engine Exception: " . htmlspecialchars($conn->error) . "</div>";
        }
    }
}

// 5. FETCH ALL PATIENTS WITH ALL THEIR MEDICAL HISTORY ENTRIES EMBEDDED AS JSON ATRIBUTES
$directory_query = $conn->query("SELECT p.id, p.fullname FROM patients p ORDER BY p.fullname ASC");
$patient_directory = [];
if ($directory_query) {
    while ($patient = $directory_query->fetch_assoc()) {
        $p_id = intval($patient['id']);
        $reports_dump = [];

        $history_sub_query = $conn->query("SELECT mr.*, u.name AS doc_written_name 
                                           FROM medical_reports mr
                                           LEFT JOIN users u ON mr.doctor_id = u.id
                                           WHERE mr.patient_id = '$p_id' 
                                           ORDER BY mr.id DESC");
        if ($history_sub_query) {
            while ($report_row = $history_sub_query->fetch_assoc()) {
                $reports_dump[] = $report_row;
            }
        }
        $patient['history_records'] = $reports_dump;
        $patient_directory[] = $patient;
    }
}

// Clear active verification token if "Back" is requested
if (isset($_GET['clear_session'])) {
    unset($_SESSION['last_verified_token']);
    header("Location: doctor_dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Clinical Operations Hub</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://unpkg.com/html5-qrcode"></script>
</head>

<body class="bg-slate-50 text-slate-800 font-sans antialiased flex min-h-screen">


    <aside class="w-64 bg-slate-900 text-slate-300 flex flex-col shrink-0 border-r border-slate-800">
        <div class="p-5 bg-gradient-to-r from-slate-950 to-slate-900 border-b border-slate-800 flex items-center space-x-3">
            <div class="bg-emerald-500/20 text-emerald-400 p-2 rounded-xl border border-emerald-500/30">
                <i class="fa-solid fa-user-doctor text-sm"></i>
            </div>
            <div>
                <h2 class="font-bold text-sm tracking-tight text-white">Clinical Hub</h2>
                <p class="text-[10px] text-emerald-400 font-bold uppercase tracking-wider">Medical Officer</p>
            </div>
        </div>

        <div class="p-4 bg-slate-950/40 border-b border-slate-800/60 m-3 rounded-xl">
            <p class="text-xs text-slate-400 font-medium">Welcome back,</p>
            <p class="text-sm font-bold text-white truncate">Dr. <?php echo htmlspecialchars($doctor_profile['doctor_name']); ?></p>
            <p class="text-[10px] text-slate-500 font-mono mt-0.5 truncate"><?php echo htmlspecialchars($doctor_profile['specialisation']); ?></p>
        </div>

        <nav class="flex-1 p-3 space-y-1.5">
            <a href="doctor_dashboard.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-lg bg-indigo-600 text-white font-semibold shadow-sm transition">
                <i class="fa-solid fa-qrcode w-5 text-indigo-200"></i>
                <span>Verification Desk</span>
            </a>
        </nav>

        <div class="p-4 border-t border-slate-800 bg-slate-950/20">
            <a href="logout.php" class="flex items-center space-x-3 px-4 py-2.5 rounded-lg text-rose-400 hover:bg-rose-950/30 hover:text-rose-300 font-semibold transition w-full text-left">
                <i class="fa-solid fa-right-from-bracket w-5"></i>
                <span>Exit Session</span>
            </a>
        </div>
    </aside>

    <main class="flex-1 flex flex-col overflow-y-auto max-h-screen">
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex items-center justify-between shadow-sm shrink-0">
            <h1 class="text-base font-bold text-slate-900 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-indigo-600"></i> Active Diagnostics Verification Console
            </h1>
            <div class="flex items-center space-x-3 text-xs font-semibold text-slate-600 font-mono bg-slate-100 px-3 py-1.5 rounded-lg border">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-ping"></span>
                <span>System Secure Line Active</span>
            </div>
        </header>

        <div class="p-8 max-w-5xl w-full mx-auto space-y-6">
            <?php if (!empty($verification_message)) echo $verification_message; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">

                <div class="md:col-span-1 space-y-6">
                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 h-fit">
                        <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                            <i class="fa-solid fa-scanner-touchscreen text-indigo-600 text-lg"></i>
                            <h2 class="text-sm font-bold text-slate-900">Pass Scanner Node</h2>
                        </div>

                        <div class="bg-slate-950 rounded-xl overflow-hidden relative border border-slate-800 shadow-inner">
                            <div id="camera-preview-canvas" class="w-full bg-black aspect-square"></div>
                            <button type="button" id="camera-activation-trigger" onclick="bootLiveCameraScanner()" class="absolute inset-0 bg-slate-950/90 text-white font-bold text-xs flex flex-col items-center justify-center p-4 gap-2 text-center transition hover:bg-slate-900">
                                <i class="fa-solid fa-camera text-2xl text-indigo-400 animate-bounce"></i>
                                <span>Activate Live Video QR Engine</span>
                            </button>
                        </div>

                        <form id="verification-master-form" action="doctor_dashboard.php" method="POST" class="space-y-3.5">
                            <div>
                                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">QR Hash Token / OTP Code</label>
                                <input type="text" name="clearance_token" id="clearance_token_form_field" placeholder="e.g. OTP-482910" required
                                    value="<?php echo isset($_SESSION['last_verified_token']) ? htmlspecialchars($_SESSION['last_verified_token']) : ''; ?>"
                                    class="w-full bg-slate-50 border border-slate-200 text-slate-800 font-mono rounded-xl p-3 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-600/30 focus:border-indigo-600 transition font-bold tracking-wide placeholder:font-sans placeholder:font-normal">
                            </div>
                            <button type="submit" name="verify_clearance_pass" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs p-3 rounded-xl transition shadow-sm tracking-wide flex items-center justify-center gap-1.5">
                                <i class="fa-solid fa-shield-check text-[11px]"></i> Fetch Patient Dossier
                            </button>
                        </form>
                    </div>

                    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                        <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                            <i class="fa-solid fa-address-book text-indigo-600 text-base"></i>
                            <h2 class="text-sm font-bold text-slate-900">Patient Directory Index</h2>
                        </div>
                        <div>
                            <div class="relative">
                                <input type="text" id="directorySearchInput" onkeyup="filterPatientDirectory()" placeholder="Search names..."
                                    class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl pl-9 pr-3 py-2.5 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-indigo-600/30 focus:border-indigo-600 transition">
                                <i class="fa-solid fa-magnifying-glass absolute left-3 top-3 text-slate-400 text-xs"></i>
                            </div>
                        </div>
                        <div class="space-y-2 max-h-60 overflow-y-auto pr-1" id="directoryListContainer">
                            <?php if (!empty($patient_directory)): ?>
                                <?php foreach ($patient_directory as $entry): ?>
                                    <div class="patient-directory-item p-2.5 bg-slate-50 hover:bg-slate-100 border border-slate-200/60 rounded-xl transition flex items-center justify-between gap-2"
                                        data-fullname="<?php echo htmlspecialchars(strtolower($entry['fullname'])); ?>">
                                        <div class="truncate">
                                            <p class="text-xs font-bold text-slate-800 truncate"><?php echo htmlspecialchars($entry['fullname']); ?></p>
                                            <p class="text-[10px] font-mono text-slate-400">ID: #PAT-<?php echo $entry['id']; ?></p>
                                        </div>
                                        <button type="button"
                                            onclick='openHistoryModal("<?php echo htmlspecialchars($entry['fullname'], ENT_QUOTES); ?>", <?php echo json_encode($entry['history_records']); ?>)'
                                            class="shrink-0 bg-indigo-50 hover:bg-indigo-100 text-indigo-600 px-2.5 py-1.5 rounded-lg border border-indigo-100 transition text-[10px] font-bold flex items-center gap-1">
                                            <i class="fa-solid fa-clock-history"></i> History
                                        </button>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="text-[11px] text-slate-400 italic text-center py-4">No patients indexed.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="md:col-span-2 space-y-6">
                    <?php if ($verified_patient && $verified_appointment): ?>
                        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden transform transition duration-300">
                            <div class="bg-slate-900 p-4 text-white flex items-center justify-between border-b border-slate-800">
                                <div class="flex items-center space-x-3">
                                    <a href="doctor_dashboard.php?clear_session=1" class="bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 p-2 rounded-xl transition text-xs font-bold flex items-center gap-1.5 mr-2">
                                        <a href="doctor_dashboard.php?clear_session=1"
                                            onclick="closeHistoryModal();"
                                            class="bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 p-2 rounded-xl transition text-xs font-bold flex items-center gap-1.5 mr-2">
                                            <i class="fa-solid fa-arrow-left"></i> Back
                                        </a>
                                        <div class="bg-indigo-500/20 text-indigo-400 p-2 rounded-xl border border-indigo-500/30 text-xs"><i class="fa-solid fa-id-card"></i></div>
                                        <h3 class="font-bold text-xs tracking-wide uppercase text-slate-100">Decrypted Active Profile Record</h3>
                                </div>
                                <span class="bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 text-[9px] font-bold tracking-widest uppercase px-2 py-0.5 rounded-md"><i class="fa-solid fa-lock-open mr-1"></i> decrypted</span>
                            </div>
                            <div class="p-5 grid grid-cols-2 gap-4 text-xs font-semibold">
                                <div class="bg-slate-50/70 p-3 rounded-xl border">
                                    <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Patient Full Name</span>
                                    <span class="text-sm font-bold text-slate-900"><?php echo htmlspecialchars($verified_patient['name']); ?></span>
                                </div>
                                <div class="bg-slate-50/70 p-3 rounded-xl border">
                                    <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Internal Registry Database Reference ID</span>
                                    <span class="text-sm font-mono font-bold text-slate-700">#PAT-<?php echo htmlspecialchars($verified_patient['id']); ?></span>
                                </div>
                                <div class="bg-slate-50/70 p-3 rounded-xl border">
                                    <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Target Booking Appointment Windows</span>
                                    <span class="text-slate-800"><?php echo htmlspecialchars($verified_appointment['appointment_date']); ?></span>
                                    <span class="text-slate-300 mx-1">|</span>
                                    <span class="font-mono text-slate-500"><?php echo htmlspecialchars($verified_appointment['appointment_time']); ?></span>
                                </div>
                                <div class="bg-slate-50/70 p-3 rounded-xl border">
                                    <span class="block text-[9px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Pass Session Status Parameters</span>
                                    <span class="inline-flex items-center text-[10px] font-bold mt-1 text-emerald-700"><i class="fa-solid fa-circle-check mr-1"></i> Checked In / Approved</span>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                                <i class="fa-solid fa-clock-rotate-left text-indigo-600 text-lg"></i>
                                <h2 class="text-sm font-bold text-slate-900">Patient Longitudinal History Records Dashboard</h2>
                            </div>
                            <?php if (!empty($patient_history_records)): ?>
                                <div class="space-y-3.5 max-h-72 overflow-y-auto pr-1">
                                    <?php foreach ($patient_history_records as $report): ?>
                                        <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl text-xs space-y-2">
                                            <div class="flex justify-between items-center text-[11px] font-bold text-slate-500">
                                                <span><i class="fa-regular fa-calendar-days mr-1"></i> <?php echo htmlspecialchars($report['created_at']); ?></span>
                                                <span class="text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md">Attending Specialist: <?php echo htmlspecialchars(!empty($report['doc_written_name']) ? $report['doc_written_name'] : 'Hospital Staff'); ?></span>
                                            </div>
                                            <div>
                                                <h4 class="font-bold text-slate-900 mb-0.5">Diagnoses / Observation Parameters:</h4>
                                                <p class="text-slate-600 font-medium"><?php echo htmlspecialchars($report['diagnosis']); ?></p>
                                            </div>
                                            <div class="bg-white p-2.5 rounded-lg border border-slate-200/60">
                                                <h4 class="font-bold text-slate-900 mb-1">Prescribed Pharmacological Strategy:</h4>
                                                <p class="font-mono text-slate-600 whitespace-pre-line leading-relaxed"><?php echo htmlspecialchars($report['prescription']); ?></p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-xs text-slate-400 font-medium italic text-center py-6 bg-slate-50 border rounded-xl border-dashed">No historic medical profile treatments mapped for this target identity parameter inside database.</p>
                            <?php endif; ?>
                        </div>

                        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
                            <div class="flex items-center space-x-2 border-b border-slate-100 pb-3">
                                <i class="fa-solid fa-file-medical text-emerald-600 text-lg"></i>
                                <h2 class="text-sm font-bold text-slate-900">Compile New Clinical Report Record Entry</h2>
                            </div>

                            <form action="doctor_dashboard.php" method="POST" class="space-y-4">
                                <input type="hidden" name="db_appointment_id" value="<?php echo htmlspecialchars($verified_appointment['id']); ?>">
                                <input type="hidden" name="db_patient_id" value="<?php echo htmlspecialchars($verified_patient['id']); ?>">

                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Clinical Diagnoses / Observations</label>
                                    <input type="text" name="diagnosis" required placeholder="e.g. Acute Upper Respiratory Tract Infection (J06.9)"
                                        class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl p-3 text-xs font-medium focus:outline-none focus:ring-2 focus:ring-indigo-600/30 focus:border-indigo-600 transition">
                                </div>

                                <div>
                                    <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">Prescription Mapping Details & Therapeutic Instructions</label>
                                    <textarea name="prescription" rows="4" required placeholder="Treatments guidelines..."
                                        class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl p-3 text-xs font-mono leading-relaxed focus:outline-none focus:ring-2 focus:ring-indigo-600/30 focus:border-indigo-600 transition"></textarea>
                                </div>

                                <div class="flex justify-end pt-2">
                                    <button type="submit" name="submit_medical_report" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs px-6 py-3 rounded-xl transition shadow-sm tracking-wide flex items-center gap-1.5">
                                        <i class="fa-solid fa-file-arrow-up text-[11px]"></i> Authorize & Cryptographically Save Record
                                    </button>
                                </div>
                            </form>
                        </div>

                    <?php else: ?>
                        <div class="text-center py-24 px-4 border border-dashed border-slate-200 rounded-2xl bg-white space-y-4 flex flex-col items-center justify-center shadow-sm">
                            <div class="w-16 h-16 rounded-2xl bg-indigo-50 border border-indigo-100 flex items-center justify-center text-indigo-500 text-xl shadow-inner animate-pulse">
                                <i class="fa-solid fa-fingerprint"></i>
                            </div>
                            <div class="max-w-xs">
                                <p class="font-bold text-slate-800 text-sm mb-1">Terminal Desk Idle</p>
                                <p class="text-[11px] text-slate-400 leading-relaxed font-medium">Please enter an authorized clearance token pass code inside the scanner tool to begin diagnostic reporting operations.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>

    <div id="historyRecordsViewModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl max-w-2xl w-full flex flex-col max-h-[85vh] shadow-2xl border border-slate-200 overflow-hidden transform scale-95 transition-all duration-300">
            <div class="bg-slate-900 px-6 py-4 flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center space-x-3">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-400 text-base"></i>
                    <h3 class="text-sm font-bold text-white tracking-wide">
                        Clinical History: <span id="modalPatientTitleName" class="text-indigo-300"></span>
                    </h3>
                </div>
                <button type="button" onclick="closeHistoryModal()" class="text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>
            <div id="modalHistoryContentArea" class="p-6 overflow-y-auto space-y-4 bg-slate-50 flex-1">
            </div>
            <div class="bg-white border-t border-slate-100 p-4 flex justify-end">
                <button type="button" onclick="closeHistoryModal()" class="bg-slate-900 hover:bg-slate-800 text-white font-bold text-xs px-5 py-2.5 rounded-xl transition shadow-sm">
                    Close Sheet
                </button>
            </div>
        </div>
    </div>
    <!-- FLOATING NOTIFICATION LAYER -->
    <div class="fixed top-5 right-5 z-50 flex flex-col gap-3 max-w-sm w-full pointer-events-none">

        <!-- Success Message Toast -->
        <?php if (isset($_SESSION['success_message'])): ?>
            <div id="toast-success" class="pointer-events-auto bg-white border-l-4 border-emerald-500 text-slate-800 p-4 rounded-xl shadow-2xl flex items-start gap-3 animate-slide-in border border-slate-100">
                <div class="bg-emerald-50 text-emerald-600 p-1.5 rounded-lg">
                    <i class="fa-solid fa-circle-check text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs font-bold text-slate-900">System Notification</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5"><?php echo $_SESSION['success_message']; ?></p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
            <?php unset($_SESSION['success_message']); ?>
        <?php endif; ?>

        <!-- Error/Warning Message Toast -->
        <?php if (isset($_SESSION['success_error'])): ?>
            <div id="toast-error" class="pointer-events-auto bg-white border-l-4 border-rose-500 text-slate-800 p-4 rounded-xl shadow-2xl flex items-start gap-3 animate-slide-in border border-slate-100">
                <div class="bg-rose-50 text-rose-600 p-1.5 rounded-lg">
                    <i class="fa-solid fa-circle-xmark text-sm"></i>
                </div>
                <div class="flex-1">
                    <p class="text-xs font-bold text-slate-900">System Warning</p>
                    <p class="text-[11px] text-slate-500 font-medium mt-0.5"><?php echo $_SESSION['success_error']; ?></p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-slate-600 transition">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            </div>
            <?php unset($_SESSION['success_error']); ?>
        <?php endif; ?>

    </div>

    <!-- Auto-Dismiss script (Optional: closes the toast automatically after 5 seconds) -->
    <script>
        setTimeout(() => {
            const successToast = document.getElementById('toast-success');
            const errorToast = document.getElementById('toast-error');
            if (successToast) successToast.style.display = 'none';
            if (errorToast) errorToast.style.display = 'none';
        }, 5000); // 5000ms = 5 seconds
    </script>

    <script>
        let scannerThreadInstance = null;

        function bootLiveCameraScanner() {
            document.getElementById('camera-activation-trigger').style.display = 'none';
            scannerThreadInstance = new Html5Qrcode("camera-preview-canvas");

            scannerThreadInstance.start({
                    facingMode: "environment"
                }, {
                    fps: 12,
                    qrbox: {
                        width: 220,
                        height: 220
                    }
                },
                (tokenResultText) => {
                    document.getElementById('clearance_token_form_field').value = tokenResultText;
                    scannerThreadInstance.stop().then(() => {
                        document.getElementById('verification-master-form').submit();
                    });
                },
                (errorLogs) => {}
            ).catch(exception => {
                alert("Exception encountered opening native system capture devices.");
                document.getElementById('camera-activation-trigger').style.display = 'flex';
            });


        }


        function closeHistoryModal() {
            document.getElementById('historyRecordsViewModal').classList.add('hidden');
        }

        // Modal Handling Engine
        function openHistoryModal(patientName, records) {
            document.getElementById('modalPatientTitleName').textContent = patientName;
            const container = document.getElementById('modalHistoryContentArea');
            container.innerHTML = ''; // Reset container frame

            if (records && records.length > 0) {
                records.forEach(report => {
                    const docName = report.doc_written_name ? report.doc_written_name : 'Hospital Staff';
                    const card = document.createElement('div');
                    card.className = "p-4 bg-white border border-slate-200 rounded-xl text-xs space-y-2 shadow-sm animate-fade-in";
                    card.innerHTML = `
                    <div class="flex justify-between items-center text-[11px] font-bold text-slate-500">
                        <span><i class="fa-regular fa-calendar-days mr-1"></i> ${report.created_at}</span>
                        <span class="text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md">Attending Specialist: ${docName}</span>
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-900 mb-0.5">Diagnoses / Observation Parameters:</h4>
                        <p class="text-slate-600 font-medium">${report.diagnosis}</p>
                    </div>
                    <div class="bg-slate-50 p-2.5 rounded-lg border border-slate-200/60">
                        <h4 class="font-bold text-slate-900 mb-1">Prescribed Pharmacological Strategy:</h4>
                        <p class="font-mono text-slate-600 whitespace-pre-line leading-relaxed">${report.prescription}</p>
                    </div>
                `;
                    container.appendChild(card);
                });
            } else {
                container.innerHTML = `
                <div class="text-center py-12 text-slate-400 font-medium italic">
                    No historic medical profile records found inside the registry database for this specific patient profile.
                </div>`;
            }

            document.getElementById('historyRecordsViewModal').classList.remove('hidden');
        }

        function closeHistoryModal() {
            document.getElementById('historyRecordsViewModal').classList.add('hidden');
        }

        function filterPatientDirectory() {
            let textMatchQuery = document.getElementById('directorySearchInput').value.toLowerCase();
            let rosterItems = document.getElementsByClassName('patient-directory-item');

            for (let i = 0; i < rosterItems.length; i++) {
                let itemSearchSpace = rosterItems[i].getAttribute('data-fullname');
                if (itemSearchSpace.includes(textMatchQuery)) {
                    rosterItems[i].style.display = "flex";
                } else {
                    rosterItems[i].style.display = "none";
                }
            }
        }
    </script>
</body>

</html>