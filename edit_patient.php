<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$error = "";
$success_message = "";

// ---- Fetch patient by ID (prepared) ----
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = mysqli_prepare($conn, "SELECT * FROM patients WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $patient = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$patient) {
        $error = "Patient not found!";
    }
} else {
    $error = "No patient ID provided!";
}

// ---- AJAX update handler ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {
    $id = intval($_POST['id']);
    $name = trim($_POST['name'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $amrad = trim($_POST['amrad'] ?? '');
    $hasasiye = trim($_POST['hasasiye'] ?? '');
    $edawye = trim($_POST['edawye'] ?? '');

    // NEW: age
    $age_raw = trim($_POST['age'] ?? '');
    if ($age_raw === '') {
        echo json_encode(['status' => 'error', 'message' => 'Please enter age.']);
        exit;
    }
    if (!ctype_digit($age_raw)) {
        echo json_encode(['status' => 'error', 'message' => 'Age must be a whole number.']);
        exit;
    }
    $age = (int)$age_raw;
    if ($age < 0 || $age > 120) {
        echo json_encode(['status' => 'error', 'message' => 'Age must be between 0 and 120.']);
        exit;
    }

    // Required fields check
    if (empty($name) || empty($phone_number) || empty($appointment_date) || empty($appointment_time) || empty($address)) {
        echo json_encode(['status' => 'error', 'message' => 'Please fill in all required fields.']);
        exit;
    }

    // Conflict check: same date+time for another patient
    $conflict_sql = "SELECT id FROM patients 
                     WHERE appointment_date = ? AND appointment_time = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $conflict_sql);
    mysqli_stmt_bind_param($stmt, "ssi", $appointment_date, $appointment_time, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if (mysqli_stmt_num_rows($stmt) > 0) {
        echo json_encode(['status' => 'error', 'message' => '⚠️ This appointment slot is already booked for another patient.']);
        mysqli_stmt_close($stmt);
        exit;
    }
    mysqli_stmt_close($stmt);

    // Update patient (NOW includes age)
    $update_query = "UPDATE patients SET 
                        name = ?, 
                        phone_number = ?, 
                        appointment_date = ?, 
                        appointment_time = ?, 
                        address = ?, 
                        amrad = ?, 
                        hasasiye = ?, 
                        edawye = ?, 
                        age = ?
                     WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    mysqli_stmt_bind_param(
        $stmt,
        "ssssssssii", // 8 strings + 2 ints (age, id)
        $name, $phone_number, $appointment_date, $appointment_time, $address,
        $amrad, $hasasiye, $edawye, $age, $id
    );

    if (mysqli_stmt_execute($stmt)) {
        echo json_encode(['status' => 'success', 'message' => '✅ Patient updated successfully!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . mysqli_error($conn)]);
    }
    mysqli_stmt_close($stmt);
    exit;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Patient - Kobeissi Dental Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<style>
/* prevent overflow: widths include padding & borders */
*, *::before, *::after { box-sizing: border-box; }

body {
    font-family: 'Jost', sans-serif;
    animation: gradientBG 10s ease infinite alternate;
    margin: 0;
    padding: 0;
}
@keyframes gradientBG { 0% {background: none;} 100% {background: none;} }

header {
    padding: 25px;
    text-align: center;
    color: black;
    text-shadow: none;
    animation: fadeInDown 0.8s ease;
}
h1 { margin: 0; font-size: 2rem; }
p { margin-top: 6px; font-size: 1rem; }

.container {
    margin: 40px auto;
    padding: clamp(20px, 4vw, 40px);
    border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.1);
    width: min(92vw, 600px);
    animation: fadeInUp 0.8s ease;
}

h2 { margin-bottom: 25px; text-align: center; }

/* responsive grid for the form */
.form-grid {
    display: grid;
    grid-template-columns: 1fr;  /* mobile default */
    gap: 14px;
}

/* inputs & button */
input, button {
    width: 100%;
    max-width: 100%;
    display: block;
}

input {
    padding: 14px;
    margin: 0;                   /* grid handles spacing */
    border: 2px solid #ddd;
    border-radius: 8px;
    font-size: 16px;             /* avoids iOS zoom */
    transition: all 0.3s ease;
    opacity: 0;
    transform: translateY(10px);
    animation: fadeInUp 0.5s forwards;
    min-width: 0;                /* fix overflow in grid */
    word-break: break-word;      /* long strings won't overflow */
}

input:focus {
    border-color: #1e90ff;
    box-shadow: 0 0 6px rgba(30, 144, 255, 0.25);
    outline: none;
}

/* Reuse the dashboard gradient button style */
.btn {
  display: inline-block;
  padding: 14px 25px;
  background: linear-gradient(135deg, #43cea2, #185a9d);
  color: #fff;
  border: none;
  border-radius: 50px;
  text-decoration: none;
  font-weight: 600;
  letter-spacing: 0.5px;
  box-shadow: 0 4px 15px rgba(0,0,0,0.2);
  transition: transform 0.3s ease, box-shadow 0.3s ease, filter 0.2s ease;
  cursor: pointer;
  width: 100%;                 /* full width like your current form */
  font-size: 18px;
}

/* Hover/active/focus states, consistent with dashboard */
.btn:hover {
  transform: translateY(-3px) scale(1.02);
  box-shadow: 0 6px 18px rgba(0,0,0,0.3);
}

.btn:active {
  transform: translateY(0) scale(0.99);
  box-shadow: 0 3px 10px rgba(0,0,0,0.2);
}

.btn:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(24,90,157,0.2), 0 6px 18px rgba(0,0,0,0.3);
}

/* Disabled style (optional) */
.btn:disabled {
  cursor: not-allowed;
  filter: grayscale(20%) brightness(95%);
  opacity: 0.85;
}

/* If you ever want it not full width on desktops */
@media (min-width: 720px) {
  .btn--auto { width: auto; }
}


/* alerts */
.error, .success-message {
    padding: 14px 18px;
    margin-bottom: 20px;
    font-weight: 600;
    border-radius: 8px;
}
.error { border-left: 6px solid #f44336; color: #b71c1c; }
.success-message { border-left: 6px solid #28a745; color: #155724; }

/* animations */
@keyframes fadeInDown { from {opacity: 0; transform: translateY(-20px);} to {opacity: 1; transform: translateY(0);} }
@keyframes fadeInUp { from {opacity: 0; transform: translateY(15px);} to {opacity: 1; transform: translateY(0);} }

/* make two columns on wider screens; certain fields span full width */
@media (min-width: 720px) {
  .form-grid {
    grid-template-columns: 1fr 1fr;
  }
  .form-grid input[name="name"],
  .form-grid input[name="address"],
  .form-grid input[name="amrad"],
  .form-grid input[name="hasasiye"],
  .form-grid input[name="edawye"],
  .form-grid button {
    grid-column: 1 / -1; /* full width */
  }
}

@media (max-width: 480px) {
    h1 { font-size: 24px; }
    .container { padding: 20px; }
    input, button { font-size: 16px; }
}
</style>


</head>
<body>


<header>
    <h1>
        <img src="uploads/t.jpg" alt="Clinic Logo" style="height:50px; vertical-align:middle; margin-right:10px;">
        Dr. Mohamad Kobeisi Dental Clinic
    </h1>
</header>


<div class="container">
  <h2>Edit Patient Details</h2>

  <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

<form id="edit_patient_form" class="form-grid">
    <input type="hidden" name="id" value="<?= htmlspecialchars($patient['id'] ?? '') ?>">
    <input type="text" name="name" value="<?= htmlspecialchars($patient['name'] ?? '') ?>" placeholder="Full Name" required>
    <input type="number" name="age" value="<?= htmlspecialchars($patient['age'] ?? '') ?>" placeholder="Age" min="0" max="120" required> <!-- NEW -->
    <input type="text" name="phone_number" value="<?= htmlspecialchars($patient['phone_number'] ?? '') ?>" placeholder="Phone Number" required>
    <input type="date" name="appointment_date" value="<?= htmlspecialchars($patient['appointment_date'] ?? '') ?>" required>
    <input type="time" name="appointment_time" value="<?= htmlspecialchars($patient['appointment_time'] ?? '') ?>" required>
    <input type="text" name="address" value="<?= htmlspecialchars($patient['address'] ?? '') ?>" placeholder="Address" required>
    <input type="text" name="amrad" value="<?= htmlspecialchars($patient['amrad'] ?? '') ?>" placeholder="(Medical Conditions)">
    <input type="text" name="hasasiye" value="<?= htmlspecialchars($patient['hasasiye'] ?? '') ?>" placeholder="Allergy (Doctor's Notes)">
    <input type="text" name="edawye" value="<?= htmlspecialchars($patient['edawye'] ?? '') ?>" placeholder="Medicines (Doctor's Notes)">
<button type="submit" class="btn">Update Patient</button>
  </form>

  <div id="response_message"></div>
</div>

<script>
$(document).ready(function() {
    $('#edit_patient_form').submit(function(e) {
        e.preventDefault();
        $.ajax({
            url: 'edit_patient.php',
            type: 'POST',
            data: $(this).serialize() + '&ajax=1',
            success: function(response) {
                try {
                    var result = JSON.parse(response);
                } catch (e) {
                    $('#response_message').html('<div class="error">Unexpected server response.</div>');
                    return;
                }
                if (result.status === 'success') {
                    $('#response_message').html('<div class="success-message">' + result.message + '</div>');
                    setTimeout(function() { window.location.href = 'view_patients.php'; }, 1500);
                } else {
                    $('#response_message').html('<div class="error">' + result.message + '</div>');
                }
            },
            error: function() {
                $('#response_message').html('<div class="error">Error occurred, please try again.</div>');
            }
        });
    });
});
</script>

</body>
</html>
