<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$error = "";
$success_message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Trim & capture
    $name             = trim($_POST['name'] ?? '');
    $age = trim($_POST['age'] ?? '');

    $phone_number     = trim($_POST['phone_number'] ?? '');
    $appointment_date = trim($_POST['appointment_date'] ?? '');
    $appointment_time = trim($_POST['appointment_time'] ?? '');
    $address          = trim($_POST['address'] ?? '');
    $amrad            = trim($_POST['amrad'] ?? '');
    $hasasiye         = trim($_POST['hasasiye'] ?? '');
    $edawye           = trim($_POST['edawye'] ?? '');

    // Basic validation
   if ($name === '' || $age === '' || $phone_number === '' || $appointment_date === '' || $appointment_time === '' || $address === '') {
    $error = "Please fill in all required fields.";

    } else {
        // ✅ Check for conflict (same date + time)
        $conflict = 0;
        $stmt = mysqli_prepare($conn, "SELECT COUNT(*) FROM patients WHERE appointment_date = ? AND appointment_time = ?");
        mysqli_stmt_bind_param($stmt, "ss", $appointment_date, $appointment_time);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $conflict);
        mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if ($conflict > 0) {
            // Show a friendly conflict message
            $error = "⚠️ This appointment slot ($appointment_date at $appointment_time) is already booked. Please choose another time.";
        } else {
            // Generate next file number
            $id_result = mysqli_query($conn, "SELECT MAX(id) AS max_id FROM patients");
            $row = mysqli_fetch_assoc($id_result);
            $next_id = (int)($row['max_id'] ?? 0) + 1;
            $file_number = "KDC-" . date("Y") . "-" . str_pad($next_id, 4, '0', STR_PAD_LEFT);

            // Insert (prepared)
          $insert = mysqli_prepare($conn, "
    INSERT INTO patients (name, age, phone_number, appointment_date, appointment_time, address, amrad, hasasiye, edawye, file_number)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
mysqli_stmt_bind_param($insert, "sissssssss",
    $name, $age, $phone_number, $appointment_date, $appointment_time, $address, $amrad, $hasasiye, $edawye, $file_number
);


            if (mysqli_stmt_execute($insert)) {
                mysqli_stmt_close($insert);
                header("Location: index.php?success=1");
                exit;
            } else {
                $error = "Error: " . htmlspecialchars(mysqli_error($conn));
                mysqli_stmt_close($insert);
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
<title>Add New Patient - Kobeissi Dental Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; }


h1 { margin: 0; font-size: 2rem; }
p { margin-top: 6px; font-size: 1rem; }
body {
    font-family: 'Jost', sans-serif;
    background: #ffffff; /* solid white background */
    margin: 0;
    padding: 0;
}

header {
    padding: 25px;
    text-align: center;
    color: #000; /* black text */
    background: #ffffff; /* solid white header */
    animation: fadeInDown 0.8s ease;
    border-bottom: 1px solid #ddd;
}

.container {
    margin: 40px auto;
    background: #ffffff; /* plain white form background */
    padding: 40px 30px;
    border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.1);
    width: 90%;
    max-width: 600px;
    animation: fadeInUp 0.8s ease;
}

h2 { margin-bottom: 25px; text-align: center; }
input {
    width: 100%; padding: 14px; margin: 12px 0; border: 2px solid #ddd;
    border-radius: 8px; font-size: 16px; transition: all 0.3s ease;
    opacity: 0; transform: translateY(10px); animation: fadeInUp 0.5s forwards;
}
input:nth-child(n) { animation-delay: calc(0.05s * var(--i)); }
input:focus { border-color: #1e90ff; box-shadow: 0 0 6px rgba(30,144,255,0.25); outline: none; }

button {
    width: 100%; padding: 15px; background: linear-gradient(135deg, #43cea2, #185a9d);
    border: none; border-radius: 30px; color: white; font-size: 18px; font-weight: 700;
    cursor: pointer; transition: all 0.3s ease; animation: fadeInUp 0.8s ease;
}
.field {
  position: relative;
}
.field input {
  width: 100%;
  padding: 20px 14px 12px; /* top padding so label can sit inside */
}
.field label {
  position: absolute;
  left: 14px;
  top: 12px;
  font-size: 14px;
  color: #999;
  pointer-events: none;
  transition: all .2s ease;
}

/* Move/shrink label when the input has a value or is focused */
.field input:focus + label,
.field input:valid + label {
  transform: translateY(-12px);
  font-size: 12px;
  color: #1e90ff;
  background: white;
  padding: 0 4px;
  border-radius: 4px;
}

button:hover { transform: scale(1.05); }

.error, .success-message, .conflict {
    padding: 14px 18px; margin-bottom: 20px; font-weight: 600; border-radius: 8px;
}
.error {
    background-color: #ffdddd; border-left: 6px solid #f44336; color: #b71c1c;
}
.conflict {
    background-color: #fff3cd; border-left: 6px solid #ff9800; color: #7c5a00;
}
.success-message {
    background-color: #d4edda; border-left: 6px solid #28a745; color: #155724;
    animation: fadeOut 4s forwards 4s;
}
@keyframes fadeInDown { from {opacity: 0; transform: translateY(-20px);} to {opacity: 1; transform: translateY(0);} }
@keyframes fadeInUp { from {opacity: 0; transform: translateY(15px);} to {opacity: 1; transform: translateY(0);} }
@keyframes fadeOut {
    to { opacity: 0; height: 0; padding: 0; margin: 0; overflow: hidden; }
}
@media (max-width: 480px) {
    h1 { font-size: 24px; }
    .container { padding: 30px 20px; }
    input, button { font-size: 15px; }
}
</style>
</head>
<body>

<header>
    <h1>
        <img src="uploads/t.jpg" alt="Clinic Logo" style="height:40px; vertical-align:middle; margin-right:10px;">
        Dr. Mohamad Kobeisi Dental Clinic
    </h1>
</header>


<div class="container">
    <h2>Enter Patient Details</h2>

    <?php if ($error): ?>
        <div class="<?= str_starts_with($error, '⚠️') ? 'conflict' : 'error' ?>"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($success_message): ?>
        <div class="success-message"><?= $success_message ?></div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="text"  name="name"             placeholder="Full Name"                  style="--i:1" required>
        <input type="number" name="age" placeholder="Age" style="--i:1.5" required>

        <input type="text"  name="phone_number"     placeholder="Phone Number"               style="--i:2" required>
       <div class="field" style="--i:3">
  <input type="date" name="appointment_date" required>
  <label>Appointment Date</label>
</div>

<div class="field" style="--i:4">
  <input type="time" name="appointment_time" required>
  <label>Appointment Time</label>
</div>

        <input type="text"  name="address"          placeholder="Address"                    style="--i:5" required>
        <input type="text"  name="amrad"            placeholder="(Medical Conditions)"       style="--i:6">
        <input type="text"  name="hasasiye"         placeholder="Allergy (Doctor's Notes)"   style="--i:7">
        <input type="text"  name="edawye"           placeholder="Medicines (Doctor's Notes)" style="--i:8">
        <button type="submit">Add Patient</button>
    </form>
</div>

</body>
</html>
