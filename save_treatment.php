<?php
session_start();
include('db.php');

// Ensure user is logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $patient_id      = intval($_POST['patient_id']);
    $tooth_numbers   = $_POST['tooth_number'] ?? [];
    $diagnoses       = $_POST['diagnosis'] ?? [];
    $treatments      = $_POST['treatment'] ?? [];
    $treatment_dates = $_POST['treatment_date'] ?? [];
    $costs           = $_POST['cost'] ?? [];
    $notes_list      = $_POST['notes'] ?? [];

    $all_payments    = $_POST['amount_paid'] ?? [];
    $all_dates       = $_POST['payment_date'] ?? [];

    // Save total treatment cost only once (if provided)
    if (isset($_POST['total_treatment_cost'])) {
        $total_cost = floatval($_POST['total_treatment_cost']);
        if ($total_cost > 0) {
            mysqli_query($conn, "UPDATE patients SET total_treatment_cost = $total_cost WHERE id = $patient_id");
        }
    }

    for ($i = 0; $i < count($tooth_numbers); $i++) {
        $tooth_number   = mysqli_real_escape_string($conn, $tooth_numbers[$i]);
        $diagnosis      = mysqli_real_escape_string($conn, $diagnoses[$i]);
        $treatment      = mysqli_real_escape_string($conn, $treatments[$i]);
        $treatment_date = mysqli_real_escape_string($conn, $treatment_dates[$i]);
        $cost           = floatval($costs[$i]);
        $notes          = mysqli_real_escape_string($conn, $notes_list[$i]);

        if ($tooth_number && $diagnosis && $treatment && $treatment_date) {
            $insert = "INSERT INTO treatments 
                       (patient_id, tooth_number, diagnosis, treatment, treatment_date, cost, notes)
                       VALUES 
                       ($patient_id, '$tooth_number', '$diagnosis', '$treatment', '$treatment_date', $cost, '$notes')";

            if (mysqli_query($conn, $insert)) {
                $treatment_id = mysqli_insert_id($conn);

                // Save all payments for this treatment entry
                $payment_amounts = $all_payments[$i] ?? [];
                $payment_dates   = $all_dates[$i] ?? [];

                for ($j = 0; $j < count($payment_amounts); $j++) {
                    $amt  = floatval($payment_amounts[$j]);
                    $date = mysqli_real_escape_string($conn, $payment_dates[$j]);

                    if ($amt > 0 && !empty($date)) {
                        $insert_payment = "INSERT INTO payments (treatment_id, amount, payment_date)
                                           VALUES ($treatment_id, $amt, '$date')";
                        mysqli_query($conn, $insert_payment);
                    }
                }
            }
        }
    }

    header("Location: tooth_chart.php?id=$patient_id&success=1");
    exit;
} else {
    echo "Invalid request method.";
}
?>
