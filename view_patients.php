<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// ---- Delete patient ----
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $delete_query = "DELETE FROM patients WHERE id = $delete_id";
    if (mysqli_query($conn, $delete_query)) {
        echo "<script>alert('Patient deleted successfully'); window.location.href='index.php';</script>";
        exit;
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}

// ---- Date filters ----
$filter_single = isset($_GET['date']) && $_GET['date'] !== '' ? $_GET['date'] : '';
$filter_from   = isset($_GET['from']) && $_GET['from'] !== '' ? $_GET['from'] : '';
$filter_to     = isset($_GET['to']) && $_GET['to'] !== '' ? $_GET['to'] : '';

// Build query with filters (prepared)
$sql  = "SELECT * FROM patients";
$args = [];
$types = "";

if ($filter_single) {
    $sql   .= " WHERE appointment_date = ?";
    $args[] = $filter_single;
    $types .= "s";
} elseif ($filter_from && $filter_to) {
    $sql   .= " WHERE appointment_date BETWEEN ? AND ?";
    $args[] = $filter_from;
    $args[] = $filter_to;
    $types .= "ss";
} elseif ($filter_from) {
    $sql   .= " WHERE appointment_date >= ?";
    $args[] = $filter_from;
    $types .= "s";
} elseif ($filter_to) {
    $sql   .= " WHERE appointment_date <= ?";
    $args[] = $filter_to;
    $types .= "s";
}

$sql .= " ORDER BY appointment_date DESC, appointment_time ASC";

if ($types) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$args);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>View Patients - Kobeissi Dental Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; }
body {
    font-family: 'Jost', sans-serif;
    background: url() center center no-repeat; /* logo */
    background-size: contain; /* keep entire logo visible */
    background-color: #ffffff; /* white fallback */
    background-attachment: fixed;
    margin: 0;
    padding: 0;
}

header {
    padding: 25px 20px;
    text-align: center;
    color: #000;
    background: rgba(255,255,255,0.9); /* readable text over logo */
    border-bottom: 1px solid #ddd;
    animation: fadeInDown 0.8s ease;
}

h1 {
    margin: 0;
    font-size: 2rem;
}

header p {
    font-size: 1rem;
    margin-top: 6px;
}

.container {
    margin: 20px auto 40px;
    background: #ffffff; /* solid white box */
    padding: 24px 20px;
    border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.1);
    max-width: 1100px;
    width: 95%;
    animation: fadeInUp 0.8s ease;
}

h2 {
    margin: 0 0 15px;
    font-weight: 700;
    text-align: center;
}

/* Filters */
.filters {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    align-items: center;
    justify-content: center;
    margin: 10px 0 20px;
}

.filters input[type="date"] {
    padding: 10px 12px;
    border: 2px solid #ddd;
    border-radius: 10px;
    font-size: 14px;
    background: #fff;
    color: #000;
}

.filters .btn {
    padding: 10px 14px;
    border: none;
    border-radius: 999px;
    font-weight: 700;
    cursor: pointer;
    background: #1e90ff;
    color: white;
}

.filters .btn.neutral {
    background: #777;
}

/* Table */
table {
    width: 100%;
    border-collapse: collapse;
    border-radius: 10px;
    overflow: hidden;
}

thead {
    background: #1e90ff;
    color: white;
}

th, td {
    padding: 14px 12px;
    text-align: left;
    font-size: 15px;
}

td {
    background-color: #fff;
}

.action-btns {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.edit-btn, .delete-btn {
    padding: 6px 14px;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    color: white;
}

.edit-btn {
    background: #1e90ff;
}

.delete-btn {
    background: #f44336;
}

/* Mobile responsive */
@media (max-width: 768px) {
    table, thead, tbody, th, td, tr { display: block; }
    thead { display: none; }
    tr {
        margin-bottom: 15px;
        background: #fff;
        border-radius: 10px;
        padding: 10px;
    }
    td {
        border: none;
        position: relative;
        padding: 12px 15px;
        border-bottom: 1px solid #eee;
    }
    td:last-child { border-bottom: none; }
    td::before {
        content: attr(data-label);
        font-weight: bold;
        display: block;
        margin-bottom: 4px;
        color:#333;
    }
    .action-btns { flex-direction: row; gap: 10px; }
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
    <h2>Patient List</h2>

    <!-- Date filters -->
    <form class="filters" method="get" action="">
        <input type="date" name="date" value="<?= htmlspecialchars($filter_single) ?>" placeholder="YYYY-MM-DD">
        <button class="btn" type="submit">Filter</button>
        <a class="btn secondary" href="?date=<?= date('Y-m-d') ?>">Today</a>
        <a class="btn neutral" href="view_patients.php">Reset</a>
    </form>

    <?php if ($result && mysqli_num_rows($result) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Age</th> <!-- NEW -->
                    <th>Phone Number</th>
                    <th>Appointment Date</th>
                    <th>Appointment Time</th>
                    <th>Address</th>
                    <th>Medical Conditions</th>
                    <th>Allergy</th>
                    <th>Medicines</th>
                    <th>File №</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php $i=1; while ($row = mysqli_fetch_assoc($result)): ?>
                <tr style="--i:<?= $i++ ?>">
                    <td data-label="Name"><?= htmlspecialchars($row['name']) ?></td>
                    <td data-label="Age">
                        <?= htmlspecialchars($row['age'] ?? '') ?>
                    </td>
                    <td data-label="Phone Number"><?= htmlspecialchars($row['phone_number']) ?></td>
                    <td data-label="Appointment Date"><?= htmlspecialchars($row['appointment_date']) ?></td>
                    <td data-label="Appointment Time"><?= htmlspecialchars($row['appointment_time']) ?></td>
                    <td data-label="Address"><?= htmlspecialchars($row['address']) ?></td>
                    <td data-label="Medical Conditions"><?= htmlspecialchars($row['amrad']) ?></td>
                    <td data-label="Allergy"><?= htmlspecialchars($row['hasasiye']) ?></td>
                    <td data-label="Medicines"><?= htmlspecialchars($row['edawye']) ?></td>
                    <td data-label="File №"><?= htmlspecialchars($row['file_number']) ?></td>
                    <td data-label="Actions" class="action-btns">
                        <a href="edit_patient.php?id=<?= $row['id'] ?>"><button class="edit-btn" type="button">Edit</button></a>
                        <a href="?delete_id=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this patient?')"><button class="delete-btn" type="button">Delete</button></a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="text-align:center;">No patients found.</p>
    <?php endif; ?>
</div>

</body>
</html>
