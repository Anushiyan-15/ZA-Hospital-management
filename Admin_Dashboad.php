<?php
// 1. START SYSTEM SESSION STATE PARSING
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// 2. SECURE ACCESS CONTROL RIGID GATE
if (!isset($_SESSION['admin_logged']) || $_SESSION['admin_logged'] !== true) {
  header("Location: staff_login.php");
  exit();
}
// --- ADD THIS CODE RIGHT HERE TO STOP BACK BUTTON RE-ENTRY ---
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

include 'db.php';


// 3. URL PARAMETER SYNC & SECURITY VALIDATION
if (!isset($_GET['admin_id'])) {
  if (isset($_SESSION['admin_id'])) {
    header("Location: Admin_Dashboad.php?admin_id=" . intval($_SESSION['admin_id']));
    exit();
  } else {
    header("Location: staff_login.php");
    exit();
  }
}

$url_admin_id = intval($_GET['admin_id']);

if (isset($_SESSION['admin_id']) && $url_admin_id !== intval($_SESSION['admin_id'])) {
  die("<div style='padding:3rem; font-family:sans-serif; text-align:center; color:#e53e3e; background:#fff5f5; border:1px solid #fed7d7; border-radius:12px; max-w:500px; margin:4rem auto;'>🛑 Security Alert: Unauthorized URL parameter identifier mapping mismatch. Access denied.</div>");
}

// 4. GENERATE PROFILE METRICS FETCHING REALTIME STRINGS
$admin_profile_query = "SELECT * FROM users WHERE id = $url_admin_id AND role = 'admin' LIMIT 1";
$admin_profile_result = $conn->query($admin_profile_query);

if ($admin_profile_result && $admin_profile_result->num_rows > 0) {
  $admin_data = $admin_profile_result->fetch_assoc();
  $display_name = htmlspecialchars($admin_data['name']);
} else {
  $display_name = isset($_SESSION['patient_name']) ? htmlspecialchars($_SESSION['patient_name']) : "Administrator";
}

$feedback_msg = "";
$feedback_error = "";

if (!isset($_SESSION['welcome_displayed'])) {
  $feedback_msg = "👋 Welcome Back, " . $display_name . "! Administrative credential terminal synchronization verified successfully.";
  $_SESSION['welcome_displayed'] = true;
}

// --- CONTROLLER PROCESSOR: ACCEPT / VERIFY BOOKING SETTING ---
if (isset($_POST['accept_appointment'])) {
  $appointment_id = intval($_POST['appointment_id']);
  $patient_id     = intval($_POST['patient_id']);

  // Fetch the OTP and QR token for the selected appointment
  $fetch_data = $conn->query("SELECT otp_code, qr_token FROM appointments WHERE id = $appointment_id");
  $data = $fetch_data->fetch_assoc();
  $otp = $data['otp_code'];
  $qr = $data['qr_token'];

  $update_query = "UPDATE appointments SET status = 'Accepted' WHERE id = $appointment_id";

  if ($conn->query($update_query)) {
    // Updated message text to include the OTP and QR details
    $msg_text = "Your appointment has been confirmed! Please use this information for your visit: OTP: $otp | QR Reference: $qr";
    $msg_text = $conn->real_escape_string($msg_text);

    $msg_query = "INSERT INTO messages (patient_id, appointment_id, message_text, is_read) VALUES ($patient_id, $appointment_id, '$msg_text', 0)";
    $conn->query($msg_query);

    $feedback_msg = "Success: Appointment request #$appointment_id confirmed.";
  } else {
    $feedback_error = "Action Exception Error: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: CANCEL BOOKING SETTING ---
if (isset($_POST['cancel_appointment'])) {
  $appointment_id = intval($_POST['appointment_id']);
  $patient_id     = intval($_POST['patient_id']);

  // Ensure 'Cancelled' maps appropriately within your database column constraints
  $update_query = "UPDATE appointments SET status = 'Cancelled' WHERE id = $appointment_id";

  if ($conn->query($update_query)) {
    $msg_text = "Notice: Your appointment request #$appointment_id has been cancelled by administration.";
    $msg_text = $conn->real_escape_string($msg_text);

    $msg_query = "INSERT INTO messages (patient_id, appointment_id, message_text, is_read) VALUES ($patient_id, $appointment_id, '$msg_text', 0)";
    $conn->query($msg_query);

    $feedback_msg = "⚠️ Notice: Appointment request #$appointment_id has been successfully marked as Cancelled.";
  } else {
    $feedback_error = "Action Exception Error: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: UPDATE EXISTING PATIENT ---
if (isset($_POST['admin_update_patient'])) {
  $id       = intval($_POST['patient_id']);
  $fullname = mysqli_real_escape_string($conn, $_POST['patient_fullname']);
  $email    = mysqli_real_escape_string($conn, $_POST['patient_email']);
  $phone    = mysqli_real_escape_string($conn, $_POST['patient_phone']);
  $dob      = mysqli_real_escape_string($conn, $_POST['patient_dob']);
  $gender   = mysqli_real_escape_string($conn, $_POST['patient_gender']);

  $sql = "UPDATE patients SET fullname='$fullname', email='$email', phone='$phone', dob='$dob', gender='$gender' WHERE id=$id";
  if (mysqli_query($conn, $sql)) {
    $feedback_msg = "✅ Patient Profile updated successfully.";
  } else {
    $feedback_error = "Update Error: " . mysqli_error($conn);
  }
}

// --- CONTROLLER PROCESSOR: DELETE PATIENT ENTRY ---
if (isset($_POST['admin_delete_patient'])) {
  $id = intval($_POST['patient_id']);
  $conn->query("DELETE FROM appointments WHERE p_id = $id");
  if ($conn->query("DELETE FROM patients WHERE id = $id")) {
    $feedback_msg = "🗑️ Patient profile index row purged successfully.";
  } else {
    $feedback_error = "Deletion Exception: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: UPDATE WARD ADMISSION ---
if (isset($_POST['admin_update_admission'])) {
  $id      = intval($_POST['admission_id']);
  $p_name  = $conn->real_escape_string($_POST['admission_patient']);
  $ward_no = $conn->real_escape_string($_POST['ward_no']);
  $bed_no  = $conn->real_escape_string($_POST['bed_no']);
  $reason  = $conn->real_escape_string($_POST['reason']);
  $status  = $conn->real_escape_string($_POST['status']);

  $sql = "UPDATE ward_admissions SET patient_name='$p_name', ward_no='$ward_no', bed_no='$bed_no', admission_reason='$reason', status='$status' WHERE id=$id";
  if ($conn->query($sql)) {
    $feedback_msg = "✅ Clinical ward parameters adjusted successfully.";
  } else {
    $feedback_error = "Update Exception: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: DISCHARGE PATIENT FROM WARD ---
if (isset($_POST['admin_discharge_admission'])) {
  $id = intval($_POST['admission_id']);
  if ($conn->query("UPDATE ward_admissions SET status='Discharged' WHERE id=$id")) {
    $feedback_msg = "🏥 Patient marked Discharged from Ward wing configuration layout.";
  } else {
    $feedback_error = "Discharge Process Error: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: PROVISION / ADD NEW DOCTOR ---
if (isset($_POST['admin_add_doctor'])) {
  $fullname = mysqli_real_escape_string($conn, $_POST['doc_name']);
  $email    = mysqli_real_escape_string($conn, $_POST['doc_email']);
  $spec     = mysqli_real_escape_string($conn, $_POST['doc_spec']);
  $dept_id  = intval($_POST['doc_dept_id']);
  $password = password_hash($_POST['doc_password'], PASSWORD_DEFAULT);

  $check_dup = $conn->query("SELECT id FROM users WHERE email='$email'");
  if ($check_dup && $check_dup->num_rows > 0) {
    $feedback_error = "Creation Failure: Email target selection already exists in core user table matrix.";
  } else {
    $user_sql = "INSERT INTO users (name, email, password, role) VALUES ('$fullname', '$email', '$password', 'doctor')";
    if ($conn->query($user_sql)) {
      $inserted_user_id = $conn->insert_id;

      $doc_sql = "INSERT INTO doctors (user_id, specialization, department_id) VALUES ($inserted_user_id, '$spec', $dept_id)";
      if ($conn->query($doc_sql)) {
        $feedback_msg = "✅ Practitioner profile setup complete. Dr. $fullname successfully allocated into selected department tracks.";
      } else {
        $feedback_error = "Partial DB Failure: Failed to build child row links inside doctor indexing structure. " . $conn->error;
      }
    } else {
      $feedback_error = "Core Error: Failed to provisions basic parent authorization rows. " . $conn->error;
    }
  }
}

// --- CONTROLLER PROCESSOR: UPDATE DOCTOR DETAILS ---
if (isset($_POST['admin_update_doctor'])) {
  $user_id  = intval($_POST['doc_user_id']);
  $doc_id   = intval($_POST['doc_table_id']);
  $fullname = mysqli_real_escape_string($conn, $_POST['doc_name']);
  $email    = mysqli_real_escape_string($conn, $_POST['doc_email']);
  $spec     = mysqli_real_escape_string($conn, $_POST['doc_spec']);
  $dept_id  = intval($_POST['doc_dept_id']);

  $update_user = "UPDATE users SET name='$fullname', email='$email' WHERE id=$user_id";
  $update_doc  = "UPDATE doctors SET specialization='$spec', department_id=$dept_id WHERE id=$doc_id";

  if ($conn->query($update_user) && $conn->query($update_doc)) {
    $feedback_msg = "✅ Medical Professional parameter lines updated and saved successfully.";
  } else {
    $feedback_error = "Operational Adjustment Failure: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: DELETE DOCTOR DATA ENTRY ---
if (isset($_POST['admin_delete_doctor'])) {
  $user_id = intval($_POST['doc_user_id']);
  $doc_id  = intval($_POST['doc_table_id']);

  $conn->query("DELETE FROM appointments WHERE doctor_id = $doc_id");
  $conn->query("DELETE FROM doctors WHERE id = $doc_id");

  if ($conn->query("DELETE FROM users WHERE id = $user_id")) {
    $feedback_msg = "🗑️ Doctor registry row and relational parameters fully removed.";
  } else {
    $feedback_error = "Destruction Constraint Error: " . $conn->error;
  }
}

// --- CONTROLLER PROCESSOR: ADMIN DIRECT PATIENT APPOINTMENT BOOKING ---
if (isset($_POST['admin_submit_booking'])) {
  $patient_id = intval($_POST['patient_id']);
  $doctor_id  = intval($_POST['doctor_id']);
  $date       = $conn->real_escape_string($_POST['date']);
  $time       = $conn->real_escape_string($_POST['time']);

  $random_otp   = rand(1024, 9876);
  $generated_qr = "MEDPASS-" . $random_otp . "-" . time();

  if ($patient_id > 0 && $doctor_id > 0 && !empty($date) && !empty($time)) {
    $query = "INSERT INTO appointments (p_id, doctor_id, appointment_date, appointment_time, status, qr_token, otp_code) 
                  VALUES ('$patient_id', '$doctor_id', '$date', '$time', 'Pending', '$generated_qr', '$random_otp')";

    if ($conn->query($query)) {
      $feedback_msg = "🏥 Appointment successfully registered and queued for verification.";
    } else {
      $feedback_error = "Database Exception: " . $conn->error;
    }
  }
}

// --- CONTROLLER PROCESSOR: ADMIN POPUP MODAL PATIENT CREATION ---
if (isset($_POST['admin_add_patient'])) {
  $fullname = mysqli_real_escape_string($conn, $_POST['patient_fullname']);
  $email    = mysqli_real_escape_string($conn, $_POST['patient_email']);
  $phone    = mysqli_real_escape_string($conn, $_POST['patient_phone']);
  $dob      = mysqli_real_escape_string($conn, $_POST['patient_dob']);
  $gender   = mysqli_real_escape_string($conn, $_POST['patient_gender']);
  $password = password_hash($_POST['patient_password'], PASSWORD_DEFAULT);

  $check = mysqli_query($conn, "SELECT * FROM patients WHERE email='$email'");

  if (mysqli_num_rows($check) > 0) {
    $feedback_error = "⚠️ Profile Creation Failed: Email address is already registered!";
  } else {
    $sql = "INSERT INTO patients (fullname, email, phone, dob, gender, password) VALUES ('$fullname', '$email', '$phone', '$dob', '$gender', '$password')";
    if (mysqli_query($conn, $sql)) {
      $feedback_msg = "✅ Patient Profile Account for '$fullname' has been built and saved successfully!";
    }
  }
}

// --- CONTROLLER PROCESSOR: LOG WARD ADMISSIONS DATA ENTRY LINE ---
if (isset($_POST['submit_admission'])) {
  $patient_name = $conn->real_escape_string($_POST['admission_patient']);
  $ward_no      = $conn->real_escape_string($_POST['ward_no']);
  $bed_no       = $conn->real_escape_string($_POST['bed_no']);
  $reason       = $conn->real_escape_string($_POST['reason']);

  $query = "INSERT INTO ward_admissions (patient_name, ward_no, bed_no, admission_reason) VALUES ('$patient_name', '$ward_no', '$bed_no', '$reason')";
  if ($conn->query($query)) {
    $feedback_msg = "Success: Patient successfully logged as Admitted within Unit Ward $ward_no.";
  }
}

// --- REPORT ANALYTICS CALCULATOR METRICS BLOCK ---
$count_patients = 0;
$count_doctors = 0;
$count_total_bookings = 0;
$count_pending = 0;
$count_accepted = 0;
$count_completed = 0;
$count_cancelled = 0;
$count_admissions = 0;

if ($res = $conn->query("SELECT COUNT(*) as cnt FROM patients")) {
  $count_patients = $res->fetch_assoc()['cnt'];
}
if ($res = $conn->query("SELECT COUNT(*) as cnt FROM doctors")) {
  $count_doctors = $res->fetch_assoc()['cnt'];
}
if ($res = $conn->query("SELECT COUNT(*) as cnt FROM appointments")) {
  $count_total_bookings = $res->fetch_assoc()['cnt'];
}
if ($res = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE LOWER(status)='pending'")) {
  $count_pending = $res->fetch_assoc()['cnt'];
}
if ($res = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='Accepted'")) {
  $count_accepted = $res->fetch_assoc()['cnt'];
}
if ($res = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='Completed'")) {
  $count_completed = $res->fetch_assoc()['cnt'];
}
if ($res = $conn->query("SELECT COUNT(*) as cnt FROM appointments WHERE status='Cancelled'")) {
  $count_cancelled = $res->fetch_assoc()['cnt'];
}

if ($cnt_res = $conn->query("SELECT COUNT(*) as cnt FROM ward_admissions WHERE status='Admitted'")) {
  $count_admissions = $cnt_res->fetch_assoc()['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>ZA Hospital - Management System Console Panel</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* Force hide administrative dashboard elements from printer buffer streams */
    @media print {
      body * {
        display: none !important;
      }

      #hospitalPrintReportBlock,
      #hospitalPrintReportBlock * {
        display: block !important;
      }

      /* Grid styling fallback mapping for classic browser print previewers */
      .grid {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 1rem !important;
      }

      .grid-cols-4>div {
        flex: 1 1 20% !important;
      }
    }
  </style>
</head>

<body class="bg-slate-50 text-slate-800 font-sans min-h-screen">

  <header class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
      <div class="flex items-center space-x-3">
        <div class="bg-blue-600 text-white p-2 rounded-lg">
          <i class="fa-solid fa-hospital-user text-xl"></i>
        </div>
        <span class="text-xl font-extrabold text-slate-900 tracking-tight">🏥 ZA Hospital <span class="text-blue-600 text-xs font-mono px-2 py-0.5 bg-blue-50 border rounded ml-1">Admin Mode</span></span>
      </div>
      <div class="flex items-center space-x-4">
        <span class="text-sm font-medium text-slate-600"><i class="fa-solid fa-user-shield text-blue-500 mr-1.5"></i> Active Admin: <strong class="text-slate-900"><?php echo $display_name; ?></strong></span>
        <button onclick="printHospitalReport()" class="inline-flex items-center space-x-2 bg-gradient-to-r from-red-600 to-rose-600 hover:from-red-700 hover:to-rose-700 text-white font-bold px-4 py-2.5 rounded-xl text-xs transition shadow-md tracking-wide">
          <i class="fa-solid fa-file-pdf text-sm"></i>
          <span>Generate PDF Report</span>
        </button>
        <a href="logout.php" class="inline-flex items-center bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs px-4 py-2 rounded-xl transition shadow-sm target-popup-fix">
          <i class="fa-solid fa-right-from-bracket mr-1"></i> Exit Console
        </a>
      </div>
    </div>
  </header>

  <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">

    <?php if (!empty($feedback_msg)): ?>
      <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl flex items-center space-x-3 shadow-sm">
        <i class="fa-solid fa-square-check text-emerald-500 text-xl"></i>
        <span class="text-sm font-semibold"><?php echo $feedback_msg; ?></span>
      </div>
    <?php endif; ?>
    <?php if (!empty($feedback_error)): ?>
      <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl flex items-center space-x-3 shadow-sm">
        <i class="fa-solid fa-triangle-exclamation text-rose-500 text-xl"></i>
        <span class="text-sm font-semibold"><?php echo $feedback_error; ?></span>
      </div>
    <?php endif; ?>

    <!-- STATS COUNTER BAR INDEX GRID WITH CANCEL METRICS ADAPTED -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-4">
      <div class="bg-white p-4 rounded-2xl border shadow-sm text-center">
        <div class="w-8 h-8 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-users"></i></div>
        <span class="text-2xl font-black text-slate-900 block"><?php echo $count_patients; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Total Patients</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border shadow-sm text-center">
        <div class="w-8 h-8 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-user-doctor"></i></div>
        <span class="text-2xl font-black text-slate-900 block"><?php echo $count_doctors; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Active Doctors</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border shadow-sm text-center">
        <div class="w-8 h-8 bg-slate-100 text-slate-700 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-book-medical"></i></div>
        <span class="text-2xl font-black text-slate-900 block"><?php echo $count_total_bookings; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Total Bookings</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border shadow-sm text-center">
        <div class="w-8 h-8 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-hourglass-half"></i></div>
        <span class="text-2xl font-black text-amber-600 block"><?php echo $count_pending; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Pending Line</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border shadow-sm text-center">
        <div class="w-8 h-8 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-circle-check"></i></div>
        <span class="text-2xl font-black text-emerald-600 block"><?php echo $count_accepted; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Accepted</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border shadow-sm text-center">
        <div class="w-8 h-8 bg-sky-50 text-sky-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-circle-check"></i></div>
        <span class="text-2xl font-black text-sky-600 block"><?php echo $count_completed; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Completed</span>
      </div>
      <!-- NEW REPORT METRIC FOR CANCELLED BOOKINGS -->
      <div class="bg-white p-4 rounded-2xl border border-rose-100 bg-rose-50/10 shadow-sm text-center">
        <div class="w-8 h-8 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-rectangle-xmark"></i></div>
        <span class="text-2xl font-black text-rose-600 block"><?php echo $count_cancelled; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Cancelled</span>
      </div>
      <div class="bg-white p-4 rounded-2xl border border-indigo-100 bg-indigo-50/20 shadow-sm text-center">
        <div class="w-8 h-8 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center mx-auto mb-2 text-sm"><i class="fa-solid fa-bed-pulse"></i></div>
        <span class="text-2xl font-black text-indigo-600 block"><?php echo $count_admissions; ?></span>
        <span class="text-[10px] text-slate-400 font-bold tracking-wide uppercase">Total Ward No</span>
      </div>
    </div>

    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h2 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-clock-rotate-left text-amber-500 mr-2"></i> Pending Patient Booking Request Lines</h2>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600">
          <thead class="bg-slate-100/50 border-b text-xs uppercase font-bold text-slate-500">
            <tr>
              <th class="p-4">Appointment ID</th>
              <th class="p-4">Patient Profile Name</th>
              <th class="p-4">Schedule Window Requested</th>
              <th class="p-4">Current Parameter Flag</th>
              <th class="p-4 text-center">Operational Actions Setting</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php
            $query_pending = "SELECT a.*, p.fullname FROM appointments a INNER JOIN patients p ON a.patient_id = p.id WHERE LOWER(a.status) = 'pending' ";
            $res_pending = $conn->query($query_pending);
            if ($res_pending && $res_pending->num_rows > 0) {
              while ($row = $res_pending->fetch_assoc()) { ?>
                <tr class="hover:bg-slate-50/50 transition">
                  <td class="p-4 font-mono font-bold text-slate-500">#<?php echo $row['id']; ?></td>
                  <td class="p-4 font-bold text-slate-900"><?php echo htmlspecialchars($row['fullname']); ?></td>
                  <td class="p-4 text-xs font-semibold text-slate-600"><i class="fa-solid fa-calendar mr-1 text-blue-500"></i> <?php echo $row['appointment_date']; ?> <span class="mx-1 text-slate-300">|</span> <i class="fa-solid fa-clock mr-1 text-indigo-500"></i> <?php echo $row['appointment_time']; ?></td>
                  <td class="p-4"><span class="bg-amber-100 text-amber-800 text-xs font-bold px-2.5 py-0.5 rounded border border-amber-200">Pending Verification</span></td>
                  <td class="p-4 text-center space-x-2">
                    <!-- ACCEPT BOOKING FORM CONSOLE BUTTON -->
                    <form method="POST" action="" class="inline-block">
                      <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                      <input type="hidden" name="patient_id" value="<?php echo $row['patient_id']; ?>">
                      <button type="submit" name="accept_appointment" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3.5 py-1.5 rounded-lg transition shadow-sm">
                        Accept Booking
                      </button>
                    </form>
                    <!-- NEW CANCEL BOOKING FORM CONSOLE BUTTON -->
                    <form method="POST" action="" class="inline-block" onsubmit="return confirm('Are you sure you want to cancel this booking?');">
                      <input type="hidden" name="appointment_id" value="<?php echo $row['id']; ?>">
                      <input type="hidden" name="patient_id" value="<?php echo $row['patient_id']; ?>">
                      <button type="submit" name="cancel_appointment" class="bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs px-3.5 py-1.5 rounded-lg transition shadow-sm">
                        Cancel Booking
                      </button>
                    </form>
                  </td>
                </tr>
            <?php }
            } else {
              echo "<tr><td colspan='5' class='p-8 text-center text-slate-400 font-medium text-xs'>No pending appointment requests queued within memory.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="flex flex-wrap items-center justify-start gap-3 bg-slate-100 p-2.5 rounded-2xl border">
      <button type="button" onclick="switchMainView('patient')" id="tabBtn-patient" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-sm bg-blue-600 text-white">
        <i class="fa-solid fa-address-book mr-1.5"></i> Patients Directory
      </button>
      <button type="button" onclick="switchMainView('ward')" id="tabBtn-ward" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-sm bg-white text-slate-600 hover:bg-slate-50">
        <i class="fa-solid fa-bed-pulse mr-1.5"></i> Ward Admissions
      </button>
      <button type="button" onclick="switchMainView('doctor')" id="tabBtn-doctor" class="px-5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-sm bg-white text-slate-600 hover:bg-slate-50">
        <i class="fa-solid fa-user-doctor mr-1.5"></i> Doctors Registry
      </button>
    </div>

    <div id="sectionContainer-patient" class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden block">
      <div class="p-6 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
        <h2 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-address-book text-blue-600 mr-2"></i> Patient Directory Registry</h2>
        <div class="relative w-full sm:w-72">
          <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i class="fa-solid fa-magnifying-glass text-sm"></i></span>
          <input type="text" id="patientSearchInput" onkeyup="filterPatientTable()" placeholder="Search patient profile metrics..." class="w-full bg-white border border-slate-300 rounded-xl pl-9 pr-4 py-2 text-xs focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600" id="patientMasterTable">
          <thead class="bg-slate-100/50 border-b text-xs uppercase font-bold text-slate-500">
            <tr>
              <th class="p-4">ID</th>
              <th class="p-4">Full Name</th>
              <th class="p-4">Email Terminal</th>
              <th class="p-4">Phone Line</th>
              <th class="p-4">Birth Date</th>
              <th class="p-4">Gender</th>
              <th class="p-4 text-right">Operational Flags</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php
            $p_all = $conn->query("SELECT * FROM patients ORDER BY id DESC");
            if ($p_all && $p_all->num_rows > 0) {
              while ($p_row = $p_all->fetch_assoc()) { ?>
                <tr class="hover:bg-slate-50/40 transition text-slate-700">
                  <td class="p-4 font-mono font-bold text-slate-400">#<?php echo $p_row['id']; ?></td>
                  <td class="p-4 font-bold text-slate-900 search-target-name"><?php echo htmlspecialchars($p_row['fullname']); ?></td>
                  <td class="p-4 text-xs font-medium search-target-email"><?php echo htmlspecialchars($p_row['email']); ?></td>
                  <td class="p-4 text-xs font-mono"><?php echo htmlspecialchars($p_row['phone']); ?></td>
                  <td class="p-4 text-xs"><?php echo $p_row['dob']; ?></td>
                  <td class="p-4"><span class="text-xs font-bold px-2 py-0.5 rounded bg-slate-100 border text-slate-600"><?php echo $p_row['gender']; ?></span></td>
                  <td class="p-4 text-right space-x-1.5">
                    <button type="button" onclick='openEditPatientModal(<?php echo json_encode($p_row); ?>)' class="bg-blue-50 text-blue-600 hover:bg-blue-100 font-bold text-xs px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-pen-to-square"></i> Update</button>
                    <form method="POST" class="inline-block" onsubmit="return confirm('Are you sure you want to permanently delete this patient record?');">
                      <input type="hidden" name="patient_id" value="<?php echo $p_row['id']; ?>">
                      <button type="submit" name="admin_delete_patient" class="bg-rose-50 text-rose-600 hover:bg-rose-100 font-bold text-xs px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-trash"></i> Delete</button>
                    </form>
                  </td>
                </tr>
            <?php }
            } else {
              echo "<tr><td colspan='7' class='p-6 text-center text-slate-400 text-xs font-medium'>No patient entries located.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>

    <div id="sectionContainer-ward" class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden hidden">
      <div class="p-6 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
        <h2 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-bed-pulse text-indigo-600 mr-2"></i> Clinical Ward Admissions Management Grid</h2>
        <div class="relative w-full sm:w-72">
          <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i class="fa-solid fa-magnifying-glass text-sm"></i></span>
          <input type="text" id="admissionSearchInput" onkeyup="filterAdmissionTable()" placeholder="Search active bed slots..." class="w-full bg-white border border-slate-300 rounded-xl pl-9 pr-4 py-2 text-xs focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600" id="admissionMasterTable">
          <thead class="bg-slate-100/50 border-b text-xs uppercase font-bold text-slate-500">
            <tr>
              <th class="p-4">Registry ID</th>
              <th class="p-4">Patient Name</th>
              <th class="p-4">Ward Wing Allocation</th>
              <th class="p-4">Bed Slot Position</th>
              <th class="p-4">Diagnostic Criteria Note</th>
              <th class="p-4">Status Flag</th>
              <th class="p-4 text-right">Operational Handlers</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php
            $w_all = $conn->query("SELECT * FROM ward_admissions ORDER BY id DESC");
            if ($w_all && $w_all->num_rows > 0) {
              while ($w_row = $w_all->fetch_assoc()) {
                $isAdmitted = strtolower($w_row['status']) === 'admitted';
            ?>
                <tr class="hover:bg-slate-50/40 transition text-slate-700">
                  <td class="p-4 font-mono font-bold text-slate-400">#<?php echo $w_row['id']; ?></td>
                  <td class="p-4 font-bold text-slate-900 search-target-pname"><?php echo htmlspecialchars($w_row['patient_name']); ?></td>
                  <td class="p-4 text-xs font-semibold text-indigo-600 search-target-ward"><i class="fa-solid fa-hospital-user mr-1"></i> <?php echo htmlspecialchars($w_row['ward_no']); ?></td>
                  <td class="p-4 text-xs font-mono"><?php echo htmlspecialchars($w_row['bed_no']); ?></td>
                  <td class="p-4 text-xs max-w-xs truncate"><?php echo htmlspecialchars($w_row['admission_reason']); ?></td>
                  <td class="p-4">
                    <span class="text-xs font-bold px-2.5 py-0.5 rounded-full border <?php echo $isAdmitted ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-500 border-slate-200'; ?>">
                      <?php echo $w_row['status']; ?>
                    </span>
                  </td>
                  <td class="p-4 text-right space-x-1.5">
                    <button type="button" onclick='openEditAdmissionModal(<?php echo json_encode($w_row); ?>)' class="bg-slate-100 text-slate-700 hover:bg-slate-200 font-bold text-xs px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-sliders"></i> Adjust</button>
                    <?php if ($isAdmitted): ?>
                      <form method="POST" class="inline-block" onsubmit="return confirm('Confirm patient clinical condition allows formal ward discharge setting updates?');">
                        <input type="hidden" name="admission_id" value="<?php echo $w_row['id']; ?>">
                        <button type="submit" name="admin_discharge_admission" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs px-3 py-1.5 rounded-lg transition shadow-sm"><i class="fa-solid fa-door-open"></i> Discharge</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
            <?php }
            } else {
              echo "<tr><td colspan='7' class='p-6 text-center text-slate-400 text-xs font-medium'>No ward admission profiles tracked.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>

    <div id="sectionContainer-doctor" class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden hidden">
      <div class="p-6 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
        <h2 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-user-doctor text-purple-600 mr-2"></i> Authorized Medical Practitioner Registry</h2>
        <div class="flex items-center space-x-3 w-full sm:w-auto">
          <div class="relative w-full sm:w-64">
            <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400"><i class="fa-solid fa-magnifying-glass text-sm"></i></span>
            <input type="text" id="doctorSearchInput" onkeyup="filterDoctorTable()" placeholder="Search active physicians..." class="w-full bg-white border border-slate-300 rounded-xl pl-9 pr-4 py-2 text-xs focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
          </div>
          <button type="button" onclick="openAddDoctorModal()" class="bg-purple-600 hover:bg-purple-700 text-white font-bold text-xs px-4 py-2.5 rounded-xl transition whitespace-nowrap shadow-sm">
            <i class="fa-solid fa-plus mr-1"></i> Add Doctor
          </button>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600" id="doctorMasterTable">
          <thead class="bg-slate-100/50 border-b text-xs uppercase font-bold text-slate-500">
            <tr>
              <th class="p-4">Doc ID</th>
              <th class="p-4">Practitioner Name</th>
              <th class="p-4">System Contact Email</th>
              <th class="p-4">Clinical Specialization</th>
              <th class="p-4">Allocated Department</th>
              <th class="p-4 text-right">Administrative Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php
            $doc_query = "SELECT d.id AS doc_table_id, d.user_id, d.specialization, d.department_id, u.name, u.email, dept.name AS dept_name 
                          FROM doctors d 
                          INNER JOIN users u ON d.user_id = u.id 
                          LEFT JOIN departments dept ON d.department_id = dept.id
                          ORDER BY d.id DESC";
            $doc_res = $conn->query($doc_query);
            if ($doc_res && $doc_res->num_rows > 0) {
              while ($d_row = $doc_res->fetch_assoc()) { ?>
                <tr class="hover:bg-slate-50/40 transition text-slate-700">
                  <td class="p-4 font-mono font-bold text-slate-400">#<?php echo $d_row['doc_table_id']; ?></td>
                  <td class="p-4 font-bold text-slate-900 search-doc-name">Dr. <?php echo htmlspecialchars($d_row['name']); ?></td>
                  <td class="p-4 text-xs font-medium search-doc-email"><?php echo htmlspecialchars($d_row['email']); ?></td>
                  <td class="p-4 text-xs font-semibold search-doc-spec text-purple-600"><?php echo htmlspecialchars($d_row['specialization']); ?></td>
                  <td class="p-4"><span class="text-xs bg-purple-50 text-purple-800 border font-bold px-2 py-0.5 rounded"><?php echo $d_row['dept_name'] ? htmlspecialchars($d_row['dept_name']) : 'Unassigned'; ?></span></td>
                  <td class="p-4 text-right space-x-1.5">
                    <button type="button" onclick='openEditDoctorModal(<?php echo json_encode($d_row); ?>)' class="bg-purple-50 text-purple-600 hover:bg-purple-100 font-bold text-xs px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-user-gear"></i> Update</button>
                    <form method="POST" class="inline-block" onsubmit="return confirm('Permanently remove this doctor and wipe linked appointment sessions?');">
                      <input type="hidden" name="doc_user_id" value="<?php echo $d_row['user_id']; ?>">
                      <input type="hidden" name="doc_table_id" value="<?php echo $d_row['doc_table_id']; ?>">
                      <button type="submit" name="admin_delete_doctor" class="bg-rose-50 text-rose-600 hover:bg-rose-100 font-bold text-xs px-3 py-1.5 rounded-lg transition"><i class="fa-solid fa-user-xmark"></i> Delete</button>
                    </form>
                  </td>
                </tr>
            <?php }
            } else {
              echo "<tr><td colspan='6' class='p-6 text-center text-slate-400 text-xs font-medium'>No doctor records initialized in system structures.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h2 class="text-lg font-bold text-slate-900 border-b pb-2 flex items-center"><i class="fa-solid fa-calendar-plus text-blue-600 mr-2"></i> Book Appointment for Patient</h2>
        <form method="POST" class="space-y-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Target Registered Patient</label>
            <select name="patient_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition">
              <option value="">-- Choose Patient Profile Line --</option>
              <?php
              $p_list = $conn->query("SELECT id, fullname FROM patients ORDER BY fullname ASC");
              while ($p_row = $p_list->fetch_assoc()) {
                echo "<option value='{$p_row['id']}'>{$p_row['fullname']} (Patient Record ID: #{$p_row['id']})</option>";
              }
              ?>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Assign Consultant Physician</label>
            <select name="doctor_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition">
              <option value="">-- Select Specialist Unit --</option>
              <?php
              $d_list = $conn->query("SELECT d.id, u.name, d.specialization FROM doctors d INNER JOIN users u ON d.user_id=u.id WHERE u.role='doctor' ORDER BY u.name ASC");
              while ($d_row = $d_list->fetch_assoc()) {
                echo "<option value='{$d_row['id']}'>Dr. {$d_row['name']} ({$d_row['specialization']})</option>";
              }
              ?>
            </select>
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Appointment Date</label>
              <input type="date" name="date" min="<?php echo date('Y-m-d'); ?>" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
            </div>
            <div>
              <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Target Hour Allocation</label>
              <select name="time" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition">
                <option value="09:00:00">09:00 AM - 10:00 AM</option>
                <option value="11:00:00">11:00 AM - 12:00 PM</option>
                <option value="14:30:00">02:30 PM - 03:30 PM</option>
                <option value="16:00:00">04:00 PM - 05:00 PM</option>
              </select>
            </div>
          </div>
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
            <button type="submit" name="admin_submit_booking" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">
              File Appointment
            </button>
            <button type="button" onclick="openPatientModal()" class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">
              Add Patient Profile
            </button>
          </div>
        </form>
      </div>

      <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <h2 class="text-lg font-bold text-slate-900 border-b pb-2 flex items-center"><i class="fa-solid fa-bed-pulse text-indigo-600 mr-2"></i> Clinical Patient Ward Admissions</h2>
        <form method="POST" class="space-y-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Patient Search Identifier Name</label>
            <input type="text" name="admission_patient" required placeholder="Type patient's legal name..." class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
          </div>
          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Target Ward Wing Classification</label>
              <select name="ward_no" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition">
                <option value="ICU-01">Intensive Care Unit (ICU-01)</option>
                <option value="General-B">General Medical Ward B</option>
                <option value="Pediatrics-3">Pediatrics Wing (Peds-03)</option>
                <option value="Surgical-A">Post-Surgical Unit A</option>
              </select>
            </div>
            <div>
              <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Bed Registry Slot Number</label>
              <input type="text" name="bed_no" required placeholder="Room-12 Bed-C" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
            </div>
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Admission Diagnostic Criteria Statement</label>
            <textarea name="reason" rows="2" required placeholder="Enter diagnostic symptoms parameters..." class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium"></textarea>
          </div>
          <button type="submit" name="submit_admission" class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">
            Register Ward Admission Track
          </button>
        </form>
      </div>
    </div>

  </main>

  <!-- POPUP MODALS MODULE -->
  <div id="patientModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh]">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-user-plus text-emerald-600 mr-2"></i> Register New Patient Profile</h3>
        <button type="button" onclick="closePatientModal()" class="text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <form method="POST" class="p-6 space-y-4 overflow-y-auto">
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Full Legal Name</label>
          <input type="text" name="patient_fullname" required placeholder="John Doe" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-emerald-500 outline-none transition font-medium">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Email Address</label>
            <input type="email" name="patient_email" required placeholder="john.doe@example.com" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-emerald-500 outline-none transition font-medium">
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Phone Number</label>
            <input type="text" name="patient_phone" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-emerald-500 outline-none transition font-medium">
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Date of Birth</label>
            <input type="date" name="patient_dob" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-emerald-500 outline-none transition font-medium">
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Gender</label>
            <select name="patient_gender" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-emerald-500 outline-none transition">
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Account Password</label>
          <input type="password" name="patient_password" required placeholder="••••••••" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-emerald-500 outline-none transition font-medium">
        </div>
        <div class="pt-2 flex items-center space-x-3">
          <button type="button" onclick="closePatientModal()" class="w-1/3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl transition text-sm">Cancel</button>
          <button type="submit" name="admin_add_patient" class="w-2/3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">Save Profile Entry</button>
        </div>
      </form>
    </div>
  </div>

  <div id="editPatientModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-user-pen text-blue-600 mr-2"></i> Update Patient Parameters</h3>
        <button type="button" onclick="closeEditPatientModal()" class="text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <form method="POST" class="p-6 space-y-4">
        <input type="hidden" name="patient_id" id="edit_p_id">
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Full Legal Name</label>
          <input type="text" name="patient_fullname" id="edit_p_name" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Email Address</label>
            <input type="email" name="patient_email" id="edit_p_email" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Phone Number</label>
            <input type="text" name="patient_phone" id="edit_p_phone" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
          </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Date of Birth</label>
            <input type="date" name="patient_dob" id="edit_p_dob" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-blue-500 outline-none transition font-medium">
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Gender</label>
            <select name="patient_gender" id="edit_p_gender" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-blue-500 outline-none transition">
              <option value="Male">Male</option>
              <option value="Female">Female</option>
              <option value="Other">Other</option>
            </select>
          </div>
        </div>
        <div class="pt-2 flex items-center space-x-3">
          <button type="button" onclick="closeEditPatientModal()" class="w-1/3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl transition text-sm">Cancel</button>
          <button type="submit" name="admin_update_patient" class="w-2/3 bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">Commit Adjustments</button>
        </div>
      </form>
    </div>
  </div>

  <div id="editAdmissionModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-sliders text-indigo-600 mr-2"></i> Modify Admission Node</h3>
        <button type="button" onclick="closeEditAdmissionModal()" class="text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <form method="POST" class="p-6 space-y-4">
        <input type="hidden" name="admission_id" id="edit_w_id">
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Patient Name Reference</label>
          <input type="text" name="admission_patient" id="edit_w_pname" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition font-medium">
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Ward Classification</label>
            <select name="ward_no" id="edit_w_ward" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-indigo-500 outline-none transition">
              <option value="ICU-01">Intensive Care Unit (ICU-01)</option>
              <option value="General-B">General Medical Ward B</option>
              <option value="Pediatrics-3">Pediatrics Wing (Peds-03)</option>
              <option value="Surgical-A">Post-Surgical Unit A</option>
            </select>
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Bed Registry Slot</label>
            <input type="text" name="bed_no" id="edit_w_bed" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition font-medium">
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Status Condition</label>
          <select name="status" id="edit_w_status" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-indigo-500 outline-none transition">
            <option value="Admitted">Admitted</option>
            <option value="Discharged">Discharged</option>
          </select>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Admission Diagnostic Reason</label>
          <textarea name="reason" id="edit_w_reason" rows="2" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-indigo-500 outline-none transition font-medium"></textarea>
        </div>
        <div class="pt-2 flex items-center space-x-3">
          <button type="button" onclick="closeEditAdmissionModal()" class="w-1/3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl transition text-sm">Cancel</button>
          <button type="submit" name="admin_update_admission" class="w-2/3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">Update Allocation</button>
        </div>
      </form>
    </div>
  </div>

  <div id="addDoctorModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-user-user-plus text-purple-600 mr-2"></i> Register New Medical Doctor</h3>
        <button type="button" onclick="closeAddDoctorModal()" class="text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <form method="POST" class="p-6 space-y-4">
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Full Legal Name</label>
          <input type="text" name="doc_name" required placeholder="e.g. Elena Rostova" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">System Login Email</label>
          <input type="email" name="doc_email" required placeholder="doctorname@zahospital.com" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Clinical Specialization</label>
            <input type="text" name="doc_spec" required placeholder="e.g. Cardiologist" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Target Department Track Alignment</label>
            <select name="doc_dept_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-purple-500 outline-none transition">
              <option value="">-- Choose Department Array --</option>
              <?php
              $dept_list = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
              if ($dept_list && $dept_list->num_rows > 0) {
                while ($d_row = $dept_list->fetch_assoc()) {
                  echo "<option value='{$d_row['id']}'>" . htmlspecialchars($d_row['name']) . "</option>";
                }
              }
              ?>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Secure Account Password</label>
          <input type="password" name="doc_password" required placeholder="••••••••" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
        </div>
        <div class="pt-2 flex items-center space-x-3">
          <button type="button" onclick="closeAddDoctorModal()" class="w-1/3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl transition text-sm">Cancel</button>
          <button type="submit" name="admin_add_doctor" class="w-2/3 bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">Authorize & Register</button>
        </div>
      </form>
    </div>
  </div>

  <div id="editDoctorModal" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-lg overflow-hidden">
      <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
        <h3 class="text-base font-bold text-slate-900 flex items-center"><i class="fa-solid fa-user-gear text-purple-600 mr-2"></i> Update Practitioner Profile Parameters</h3>
        <button type="button" onclick="closeEditDoctorModal()" class="text-slate-400 hover:text-slate-600 transition"><i class="fa-solid fa-xmark text-lg"></i></button>
      </div>
      <form method="POST" class="p-6 space-y-4">
        <input type="hidden" name="doc_user_id" id="edit_doc_user_id">
        <input type="hidden" name="doc_table_id" id="edit_doc_table_id">
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Full Name</label>
          <input type="text" name="doc_name" id="edit_doc_name" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
        </div>
        <div>
          <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Email Address</label>
          <input type="email" name="doc_email" id="edit_doc_email" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Specialization</label>
            <input type="text" name="doc_spec" id="edit_doc_spec" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm focus:ring-2 focus:ring-purple-500 outline-none transition font-medium">
          </div>
          <div>
            <label class="block text-xs font-bold uppercase text-slate-500 mb-1">Department</label>
            <select name="doc_dept_id" id="edit_doc_dept_id" required class="w-full bg-slate-50 border border-slate-300 rounded-xl p-3 text-sm font-medium focus:ring-2 focus:ring-purple-500 outline-none transition">
              <?php
              $dept_list2 = $conn->query("SELECT id, name FROM departments ORDER BY name ASC");
              while ($d_row = $dept_list2->fetch_assoc()) {
                echo "<option value='{$d_row['id']}'>" . htmlspecialchars($d_row['name']) . "</option>";
              }
              ?>
            </select>
          </div>
        </div>
        <div class="pt-2 flex items-center space-x-3">
          <button type="button" onclick="closeEditDoctorModal()" class="w-1/3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold py-3 rounded-xl transition text-sm">Cancel</button>
          <button type="submit" name="admin_update_doctor" class="w-2/3 bg-purple-600 hover:bg-purple-700 text-white font-bold py-3 rounded-xl transition shadow-sm text-sm">Save Parameters</button>
        </div>
      </form>
    </div>
  </div>
  <div id="hospitalPrintReportBlock" class="hidden print:block p-8 bg-white text-slate-900 font-sans">
    <div class="flex justify-between items-center border-b-2 border-slate-900 pb-6 mb-6">
      <div>
        <h1 class="text-3xl font-black tracking-tight uppercase text-slate-900">MedCore Medical Center</h1>
        <p class="text-xs font-bold uppercase tracking-widest text-slate-500 mt-1">Official Administrative Performance & Audit Statement</p>
      </div>
      <div class="text-right text-xs">
        <p class="font-bold">Report ID: <span class="font-mono text-indigo-600">#MCR-<?php echo date('Ymd-His'); ?></span></p>
        <p class="text-slate-500 mt-0.5">Generated: <?php echo date('F d, Y @ h:i A'); ?></p>
      </div>
    </div>

    <div class="grid grid-cols-4 gap-4 mb-8 text-center">
      <div class="p-4 border-2 border-slate-200 rounded-xl">
        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Total System Doctors</span>
        <span class="text-2xl font-black text-slate-800"><?php echo isset($count_doctors) ? $count_doctors : '0'; ?> Active</span>
      </div>
      <div class="p-4 border-2 border-slate-200 rounded-xl">
        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Registered Patients</span>
        <span class="text-2xl font-black text-slate-800"><?php echo isset($count_patients) ? $count_patients : '0'; ?> Profiles</span>
      </div>
      <div class="p-4 border-2 border-slate-200 rounded-xl">
        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Active Appointments</span>
        <span class="text-2xl font-black text-slate-800"><?php echo isset($count_total_bookings) ? $count_total_bookings : '0'; ?> Scheduled</span>
      </div>
      <div class="p-4 border-2 border-slate-200 rounded-xl">
        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Completed Appointments</span>
        <span class="text-2xl font-black text-slate-800"><?php echo isset($count_completed) ? $count_completed : '0'; ?> Completed</span>
      </div>
      <div class="p-4 border-2 border-slate-200 rounded-xl">
        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Cancelled Appointments</span>
        <span class="text-2xl font-black text-slate-800"><?php echo isset($count_cancelled) ? $count_cancelled : '0'; ?> Cancelled</span>
      </div>
      <div class="p-4 border-2 border-slate-200 rounded-xl">
        <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1">Ward Admissions</span>
        <span class="text-2xl font-black text-slate-800"><?php echo isset($count_admissions) ? $count_admissions : '0'; ?> Occupied</span>
      </div>
    </div>

    <div class="space-y-6">
      <div>
        <h3 class="text-sm font-bold uppercase tracking-wider text-slate-800 mb-2 border-b pb-1"><i class="fa-solid fa-hotel mr-1.5 text-slate-500"></i> Active Hospital Room Admissions</h3>
        <table class="w-full text-left text-xs border border-slate-200">
          <thead>
            <tr class="bg-slate-100 border-b border-slate-200 font-bold text-slate-700">
              <th class="p-2.5">Patient Name</th>
              <th class="p-2.5">Assigned Ward</th>
              <th class="p-2.5">Room Number</th>
              <th class="p-2.5">Admit Timestamp</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-200">
            <?php
            // Fetch real database records to print live
            $print_admissions = $conn->query("SELECT * FROM ward_admissions WHERE status != 'Discharged' ORDER BY id DESC");
            if ($print_admissions && $print_admissions->num_rows > 0) {
              while ($adm = $print_admissions->fetch_assoc()) {
                echo "<tr>
                                    <td class='p-2.5 font-bold text-slate-900'>" . htmlspecialchars($adm['patient_name']) . "</td>
                                    <td class='p-2.5'>" . htmlspecialchars($adm['ward_no']) . "</td>
                                    <td class='p-2.5 font-mono font-bold'>Room #" . htmlspecialchars($adm['bed_no']) . "</td>
                                    <td class='p-2.5 text-slate-500'>" . htmlspecialchars($adm['admitted_at']) . "</td>
                                  </tr>";
              }
            } else {
              echo "<tr><td colspan='4' class='p-4 text-center text-slate-400'>No active ward admissions documented.</td></tr>";
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="mt-16 pt-8 border-t border-dashed border-slate-300 flex justify-between items-end text-xs">
      <div>
        <p class="font-bold text-slate-800">System Authorized Executive Signature</p>
        <div class="h-12 w-48 border-b border-slate-400 my-1"></div>
        <p class="text-[10px] font-medium text-slate-400 uppercase tracking-widest">MedCore Administrative Desk</p>
      </div>
      <div class="text-right text-[10px] text-slate-400 max-w-xs leading-relaxed">
        This document serves as an official automated status report compiled from real-time ledger databases. Internal security keys are applied automatically to prevent modifications.
      </div>
    </div>
  </div>

  <footer class="text-center py-8 text-xs text-slate-400 font-medium">
    &copy; 2026 ZA Hospital Management Console Core Engine Services. All rights reserved.
  </footer>

  <script>
    function switchMainView(targetSection) {
      const sections = ['patient', 'ward', 'doctor'];
      sections.forEach(sec => {
        const el = document.getElementById('sectionContainer-' + sec);
        const btn = document.getElementById('tabBtn-' + sec);
        if (sec === targetSection) {
          el.classList.remove('hidden');
          el.classList.add('block');
          btn.className = "px-5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-sm bg-blue-600 text-white";
        } else {
          el.classList.remove('block');
          el.classList.add('hidden');
          btn.className = "px-5 py-2.5 text-xs font-bold uppercase tracking-wider rounded-xl transition shadow-sm bg-white text-slate-600 hover:bg-slate-50";
        }
      });
    }

    function openPatientModal() {
      document.getElementById('patientModal').classList.remove('hidden');
    }

    function closePatientModal() {
      document.getElementById('patientModal').classList.add('hidden');
    }

    function openEditPatientModal(data) {
      document.getElementById('edit_p_id').value = data.id;
      document.getElementById('edit_p_name').value = data.fullname;
      document.getElementById('edit_p_email').value = data.email;
      document.getElementById('edit_p_phone').value = data.phone;
      document.getElementById('edit_p_dob').value = data.dob;
      document.getElementById('edit_p_gender').value = data.gender;
      document.getElementById('editPatientModal').classList.remove('hidden');
    }

    function closeEditPatientModal() {
      document.getElementById('editPatientModal').classList.add('hidden');
    }

    function openEditAdmissionModal(data) {
      document.getElementById('edit_w_id').value = data.id;
      document.getElementById('edit_w_pname').value = data.patient_name;
      document.getElementById('edit_w_ward').value = data.ward_no;
      document.getElementById('edit_w_bed').value = data.bed_no;
      document.getElementById('edit_w_status').value = data.status;
      document.getElementById('edit_w_reason').value = data.admission_reason;
      document.getElementById('editAdmissionModal').classList.remove('hidden');
    }

    function closeEditAdmissionModal() {
      document.getElementById('editAdmissionModal').classList.add('hidden');
    }

    function openAddDoctorModal() {
      document.getElementById('addDoctorModal').classList.remove('hidden');
    }

    function closeAddDoctorModal() {
      document.getElementById('addDoctorModal').classList.add('hidden');
    }

    function openEditDoctorModal(data) {
      document.getElementById('edit_doc_user_id').value = data.user_id;
      document.getElementById('edit_doc_table_id').value = data.doc_table_id;
      document.getElementById('edit_doc_name').value = data.name;
      document.getElementById('edit_doc_email').value = data.email;
      document.getElementById('edit_doc_spec').value = data.specialization;
      document.getElementById('edit_doc_dept_id').value = data.department_id;
      document.getElementById('editDoctorModal').classList.remove('hidden');
    }

    function closeEditDoctorModal() {
      document.getElementById('editDoctorModal').classList.add('hidden');
    }

    function filterPatientTable() {
      const query = document.getElementById('patientSearchInput').value.toLowerCase();
      const rows = document.querySelectorAll('#patientMasterTable tbody tr');
      rows.forEach(row => {
        const nameEl = row.querySelector('.search-target-name');
        const emailEl = row.querySelector('.search-target-email');
        if (nameEl || emailEl) {
          const text = (nameEl.textContent + ' ' + emailEl.textContent).toLowerCase();
          row.style.display = text.includes(query) ? '' : 'none';
        }
      });
    }

    function filterAdmissionTable() {
      const query = document.getElementById('admissionSearchInput').value.toLowerCase();
      const rows = document.querySelectorAll('#admissionMasterTable tbody tr');
      rows.forEach(row => {
        const pNameEl = row.querySelector('.search-target-pname');
        const wardEl = row.querySelector('.search-target-ward');
        if (pNameEl || wardEl) {
          const text = (pNameEl.textContent + ' ' + wardEl.textContent).toLowerCase();
          row.style.display = text.includes(query) ? '' : 'none';
        }
      });
    }

    function filterDoctorTable() {
      const query = document.getElementById('doctorSearchInput').value.toLowerCase();
      const rows = document.querySelectorAll('#doctorMasterTable tbody tr');
      rows.forEach(row => {
        const nameEl = row.querySelector('.search-doc-name');
        const emailEl = row.querySelector('.search-doc-email');
        const specEl = row.querySelector('.search-doc-spec');
        if (nameEl || emailEl || specEl) {
          const text = (nameEl.textContent + ' ' + emailEl.textContent + ' ' + specEl.textContent).toLowerCase();
          row.style.display = text.includes(query) ? '' : 'none';
        }
      });
    }

    function logoutPortal() {
      if (confirm("Are you sure you want to terminate your administrative console session line?")) {
        window.location.href = 'staff_login.php';
      }
    }



    function printHospitalReport() {
      // 1. Set explicit layout preferences inside printer metadata
      const originalTitle = document.title;
      document.title = "Hospital_Administrative_Report_" + new Date().toISOString().slice(0, 10);

      // 2. Trigger native OS print context window box (Save to PDF or Printer)
      window.print();

      // 3. Restore dashboard window string contexts smoothly
      document.title = originalTitle;
    }
  </script>
</body>

</html>