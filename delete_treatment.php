<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if (isset($_GET['id']) && isset($_GET['patient_id'])) {
    $id = intval($_GET['id']);
    $patient_id = intval($_GET['patient_id']);

    // Delete treatment
    mysqli_query($conn, "DELETE FROM treatments WHERE id = $id");

    // Redirect back to treatment records
    header("Location: view_treatments.php?id=$patient_id");
    exit;
} else {
    die("Invalid request.");
}
