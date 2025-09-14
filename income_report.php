<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// date input (default: today)
$selected_date = isset($_GET['date']) && $_GET['date'] !== '' 
    ? $_GET['date'] 
    : date('Y-m-d');

// helper for formatting 90 / 90.5 / 90.55
$fmt = function($n) {
  return fmod($n, 1) == 0 ? intval($n) : rtrim(rtrim(number_format($n, 2), '0'), '.');
};

// total for the selected day
$total_sql = "
  SELECT IFNULL(SUM(amount),0) AS total
  FROM payments
  WHERE DATE(payment_date) = ?
";
$stmt = mysqli_prepare($conn, $total_sql);
mysqli_stmt_bind_param($stmt, "s", $selected_date);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $total_for_day);
mysqli_stmt_fetch($stmt);
mysqli_stmt_close($stmt);

// detailed payments for the day (with patient & treatment)
$detail_sql = "
  SELECT p.amount, p.payment_date, t.treatment, t.tooth_number,
         pt.name AS patient_name, pt.file_number
  FROM payments p
  LEFT JOIN treatments t ON p.treatment_id = t.id
  LEFT JOIN patients  pt ON t.patient_id = pt.id
  WHERE DATE(p.payment_date) = ?
  ORDER BY p.payment_date DESC, p.id DESC
";
$dstmt = mysqli_prepare($conn, $detail_sql);
mysqli_stmt_bind_param($dstmt, "s", $selected_date);
mysqli_stmt_execute($dstmt);
$details = mysqli_stmt_get_result($dstmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Daily Income - Kobeissi Dental Clinic</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{
  font-family:'Jost',sans-serif;
  background:#fff;
  padding:0;
}

header{
  padding:25px 20px;
  text-align:center;
  color:#000;
  background:#fff;
  border-bottom:1px solid #ddd;
}

header img{
  height:50px;
  vertical-align:middle;
  margin-right:10px;
}

h1{
  font-size:2rem;
  display:inline-block;
}

header p{
  margin-top:6px;
  color:#333;
}

.container{
  max-width:1000px;
  width:95%;
  margin:30px auto 40px;
  background:#fff;
  border-radius:15px;
  box-shadow:0 6px 18px rgba(0,0,0,.05);
  padding:24px;
}

.controls{
  display:flex;
  gap:10px;
  flex-wrap:wrap;
  align-items:center;
  justify-content:center;
  margin-bottom:16px;
}

.date-input{
  padding:12px 14px;
  border:2px solid #ddd;
  border-radius:12px;
  font-size:15px;
  background:#fff;
}

.date-input:focus{
  border-color:#1e90ff;
  outline:none;
}

.btn{
  padding:12px 16px;
  border:none;
  border-radius:30px;
  color:#fff;
  font-weight:700;
  cursor:pointer;
  background:#1e90ff;
}

.btn-secondary{
  background:#0072ff;
}

.btn-neutral{
  background:#757575;
}

.totals{
  display:grid;
  gap:14px;
  grid-template-columns:1fr 1fr;
  max-width:520px;
  margin:10px auto 20px;
}

.total-card{
  border:2px solid rgba(30,144,255,.15);
  border-radius:14px;
  background:#fff;
  padding:14px;
  display:flex;
  flex-direction:column;
  gap:6px;
}

.total-label{
  font-size:13px;
  letter-spacing:.3px;
  color:#444;
}

.total-amount{
  font-size:22px;
  font-weight:800;
  color:#000;
}

.table-wrap{
  border-radius:14px;
  overflow:hidden;
  background:#fff;
  box-shadow:0 6px 18px rgba(0,0,0,.05);
}

table{
  width:100%;
  border-collapse:collapse;
}

th,td{
  padding:14px 12px;
  text-align:left;
}

th{
  background:#1e90ff;
  color:#fff;
}

tr:hover{
  background:rgba(30,144,255,.05);
}

.pay-note{
  color:#444;
  font-size:13px;
}

.badge{
  display:inline-block;
  font-size:11px;
  padding:3px 8px;
  border-radius:999px;
  margin-left:8px;
  background:#ffc107;
  color:#000;
  font-weight:700;
}

@media(max-width:700px){
  .totals{grid-template-columns:1fr}
  table, thead, tbody, th, td, tr{display:block}
  thead{display:none}
  tr{
    background:#fff;
    border-radius:10px;
    margin:10px 0;
    padding:10px;
    border:1px solid #ddd;
  }
  td{
    border:none;
    position:relative;
    padding:10px 10px 10px 52%;
    border-bottom:1px solid #eee;
  }
  td::before{
    content:attr(data-label);
    position:absolute;
    left:12px;
    top:10px;
    font-weight:700;
    color:#333;
  }
  td:last-child{border-bottom:none}
}
</style>

<header>
  <h1>
    <img src="uploads/t.jpg" alt="Clinic Logo">
    Daily Income
  </h1>
  <p>Based on recorded payments</p>
</header>


<div class="container">
  <form class="controls" method="get" action="">
    <input class="date-input" type="date" name="date" value="<?= htmlspecialchars($selected_date) ?>">
    <button class="btn" type="submit">View</button>
    <a class="btn btn-secondary" href="?date=<?= date('Y-m-d') ?>">Today</a>
    <a class="btn btn-neutral" href="index.php">← Back</a>
  </form>

  <div class="totals">
    <div class="total-card">
      <div class="total-label">Selected Date</div>
      <div class="total-amount"><?= htmlspecialchars($selected_date) ?></div>
    </div>
    <div class="total-card">
      <div class="total-label">Total Income</div>
      <div class="total-amount">$<?= $fmt($total_for_day) ?><?= $total_for_day > 0 ? '<span class="badge">Received</span>' : '' ?></div>
    </div>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
  <tr>
    <th>Patient</th>
    <th>Treatment</th>
    <th>Tooth</th>
    <th>Amount</th>
    <th>Date</th>
  </tr>
</thead>

   <tbody>
  <?php $i=1; if ($details && mysqli_num_rows($details)>0): ?>
    <?php while($r = mysqli_fetch_assoc($details)): ?>
      <tr style="--i:<?= $i++ ?>">
        <td data-label="Patient">
          <?= htmlspecialchars($r['patient_name'] ?? '—') ?>
          <span class="pay-note"><?= htmlspecialchars($r['file_number'] ?? '') ?></span>
        </td>
        <td data-label="Treatment"><?= htmlspecialchars($r['treatment'] ?? '—') ?></td>
        <td data-label="Tooth"><?= htmlspecialchars($r['tooth_number'] ?? '—') ?></td>
        <td data-label="Amount">$<?= $fmt((float)$r['amount']) ?></td>
        <td data-label="Date"><?= htmlspecialchars(date('Y-m-d', strtotime($r['payment_date']))) ?></td>
      </tr>
    <?php endwhile; ?>
  <?php else: ?>
    <tr style="--i:1"><td data-label="Info" colspan="5">No payments for this date.</td></tr>
  <?php endif; ?>
</tbody>

    </table>
  </div>
</div>

</body>
</html>
