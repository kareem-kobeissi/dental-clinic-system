<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("No patient ID provided.");
}

$id = intval($_GET['id']);
$query = "SELECT name, file_number, total_treatment_cost FROM patients WHERE id = $id";
$result = mysqli_query($conn, $query);
$patient = mysqli_fetch_assoc($result);

if (!$patient) {
    die("Patient not found.");
}

$total_cost = floatval($patient['total_treatment_cost'] ?? 0);
$show_cost_input = ($total_cost <= 0);

$summary_q = mysqli_query($conn, "
    SELECT IFNULL(SUM(p.amount), 0) AS total_paid
    FROM treatments t
    LEFT JOIN payments p ON t.id = p.treatment_id
    WHERE t.patient_id = $id
");

$summary = mysqli_fetch_assoc($summary_q);
$total_paid = floatval($summary['total_paid']);
$balance = max(0, $total_cost - $total_paid);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Tooth Chart - <?= htmlspecialchars($patient['name']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Jost', sans-serif;
    background: #fff;
    padding: 20px;
    text-align: center;
}
h1 { color: #000; font-size: 2rem; }
p { font-size: 18px; color: #000; }

/* ===== Unified buttons (same feel as index.php) ===== */
:root{
  --brand:#1e90ff;
  --brand-hover:#1478e6;
  --brand-active:#0f63bf;
  --success:#28a745;
  --success-hover:#218838;
  --on-brand:#fff;
}
.btn{
  display:inline-flex; align-items:center; justify-content:center; gap:.4rem;
  padding:.7rem 1.2rem; border-radius:50px; font-weight:600; font-size:16px;
  border:2px solid transparent; cursor:pointer; text-decoration:none;
  transition:transform .2s ease, box-shadow .2s ease, background .2s ease, border-color .2s ease, color .2s ease;
}
.btn:hover{ transform:translateY(-2px); }
.btn:active{ transform:translateY(0); }

.btn-primary{ background:var(--brand); color:var(--on-brand); }
.btn-primary:hover{ background:var(--brand-hover); }
.btn-primary:active{ background:var(--brand-active); }

.btn-outline{ background:#fff; color:var(--brand); border-color:var(--brand); }
.btn-outline:hover{ background:rgba(30,144,255,.08); }

.btn-success{ background:var(--success); color:var(--on-brand); }
.btn-success:hover{ background:var(--success-hover); }

/* Back links layout helper */
.actions-row{
  display:flex; gap:.6rem; flex-wrap:wrap; justify-content:center; margin:22px 0;
}

/* Image area */
.image-wrapper { margin-top: 30px; overflow-x: auto; }
.image-wrapper img {
    width: 1200px; max-width: none; height: auto;
    border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}
@media (max-width: 480px){ .image-wrapper img{ width:1000px; } }

/* Card sections */
.form-wrapper, .financial-summary {
    margin-top: 40px; max-width: 800px; margin-left: auto; margin-right: auto;
    background: #fff; padding: 25px; border-radius: 15px;
    box-shadow: 0 6px 18px rgba(0,0,0,0.05); text-align: left;
}
.form-wrapper h2, .financial-summary h2 { text-align: center; color: #000; margin-bottom: 20px; }
label { display: block; margin-top: 15px; font-weight: 600; }
input, textarea {
    width: 100%; padding: 12px; margin-top: 6px; border-radius: 8px;
    border: 1.5px solid #ccc; font-size: 16px;
}

/* Billing summary */
.billing-box {
  display:grid; grid-template-columns:1fr 1fr; gap:14px;
  max-width:520px; margin:18px auto 6px; padding:16px;
  border-radius:16px; background:#fff; box-shadow:0 4px 10px rgba(0,0,0,0.05);
}
.billing-item {
  border:2px solid rgba(30,144,255,0.15); border-radius:14px; padding:12px 14px; background:#fff;
  display:flex; flex-direction:column; gap:6px;
}
.billing-label { font-size:13px; letter-spacing:.3px; color:#444; display:flex; align-items:center; gap:8px; }
.billing-amount { font-size:20px; font-weight:800; color:#000; }
.badge-outstanding {
  font-size:11px; padding:3px 8px; border-radius:999px; background:#ffc107; color:#000; font-weight:700; margin-left:8px;
}
@media (max-width:520px){ .billing-box{ grid-template-columns:1fr; } }

/* Simple divider */
hr { border:none; height:1px; background:#ddd; margin: 30px 0; }

/* Decorative frame around tooth chart */
.tooth-chart-frame{
  display:inline-block; padding:15px; border-radius:20px; background:#fff;
  box-shadow:0 6px 25px rgba(0,0,0,0.15); border:3px solid #f0f0f0;
  transition:transform .3s ease, box-shadow .3s ease;
}
.tooth-chart-frame img{ max-width:100%; height:auto; border-radius:15px; }
.tooth-chart-frame:hover{ transform:scale(1.02); box-shadow:0 10px 35px rgba(0,0,0,0.25); }
</style>
</head>
<body>

<h1 style="display:flex; align-items:center; justify-content:center; gap:10px;">
  <img src="uploads/t.jpg" alt="Clinic Logo" style="height:50px; width:auto;">
  Tooth Chart
</h1>
<p>Patient: <strong><?= htmlspecialchars($patient['name']) ?></strong></p>
<p>File №: <strong><?= htmlspecialchars($patient['file_number']) ?></strong></p>

<div class="image-wrapper">
  <div class="tooth-chart-frame">
    <img src="uploads/WhatsApp Image 2025-08-07 at 13.08.26_8c25ba32.jpg" alt="Tooth Chart">
  </div>
</div>

<div class="form-wrapper">
  <h2>Treatment Records</h2>
  <form method="POST" action="save_treatment.php">
    <input type="hidden" name="patient_id" value="<?= $id ?>" />
    <?php
      $fmt = function($n){ return fmod($n,1)==0 ? intval($n) : rtrim(rtrim(number_format($n,2),'0'),'.'); };
    ?>

    <?php if ($show_cost_input): ?>
      <label>Total Treatment Cost ($)</label>
      <input type="number" name="total_treatment_cost" class="total-cost-field" step="0.01" required />
    <?php else: ?>
      <div class="billing-box">
        <div class="billing-item">
          <div class="billing-label">💳 Total Treatment Cost</div>
          <div class="billing-amount">$<?= $fmt($total_cost) ?></div>
        </div>
        <div class="billing-item">
          <div class="billing-label">
            🧾 Remaining Balance
            <?php if ($balance > 0): ?><span class="badge-outstanding">Due</span><?php endif; ?>
          </div>
          <div class="billing-amount">$<?= $fmt($balance) ?></div>
        </div>
      </div>
    <?php endif; ?>

    <div id="treatment-rows">
      <div class="treatment-entry">
  <label>Tooth #</label>
  <input type="text" name="tooth_number[]" placeholder="e.g., 36" required />

  <label>Diagnosis</label>
  <input type="text" name="diagnosis[]" placeholder="e.g., Caries" required />

  <label>Treatment</label>
  <input type="text" name="treatment[]" placeholder="e.g., Filling" required />

  <label>Treatment Date</label>
  <input type="date" name="treatment_date[]" required />

  <label>Cost ($)</label>
  <input type="number" name="cost[]" class="cost-field" step="0.01" required />

  <div class="payment-wrapper">
    <label>Payments (Amount + Date)</label>
    <div class="payment-entries">
      <div class="payment-row" style="display:flex; gap:8px; margin-top:6px;">
        <input type="number" name="amount_paid[0][]" class="paid-field" step="0.01" placeholder="Amount" required />
        <input type="date" name="payment_date[0][]" required />
      </div>
    </div>
    <button type="button" onclick="addPayment(this)" class="btn btn-outline" style="margin-top:10px;">Add Payment</button>
  </div>

  <label>Notes</label>
  <textarea name="notes[]" placeholder="Additional notes..." rows="3"></textarea>

<button type="button" class="btn btn-outline toggle-tooth" style="margin-top:10px;">
  Add Another Tooth
</button>

  <hr>
</div>


    <div style="display:flex; gap:.6rem; flex-wrap:wrap; justify-content:center; margin-top:10px;">
      <button type="submit" class="btn btn-success"> Save All Records</button>
      
    </div>
    
  </form>
</div>

<div class="actions-row">
  <a href="view_treatments.php?id=<?= $id ?>" class="btn btn-outline">️ View Details</a>
  <a href="index.php" class="btn btn-primary"> Back to Dashboard</a>
</div>


<script>
function addPayment(button) {
  const wrapper = button.closest('.payment-wrapper').querySelector('.payment-entries');
  const index = [...document.querySelectorAll('.payment-wrapper')].indexOf(button.closest('.payment-wrapper'));
  const newRow = document.createElement('div');
  newRow.classList.add('payment-row');
  newRow.style.display = 'flex';
  newRow.style.gap = '8px';
  newRow.style.marginTop = '6px';
  newRow.innerHTML = `
    <input type="number" name="amount_paid[${index}][]" class="paid-field" step="0.01" placeholder="Amount" />
    <input type="date" name="payment_date[${index}][]" />
  `;
  wrapper.appendChild(newRow);
}

function addEntry() {
  const container = document.getElementById('treatment-rows');
  const entry = container.querySelector('.treatment-entry');
  const clone = entry.cloneNode(true);

  clone.querySelectorAll('input, textarea').forEach(input => {
    input.value = '';
    input.removeAttribute('required'); // keep required only for the first row
  });

  const index = container.querySelectorAll('.treatment-entry').length;
  clone.querySelectorAll('input[name^="amount_paid"]').forEach(input => {
    input.name = `amount_paid[${index}][]`;
  });
  clone.querySelectorAll('input[name^="payment_date"]').forEach(input => {
    input.name = `payment_date[${index}][]`;
  });

  // ensure the Add Payment button in the cloned block has the class
  const addPayBtn = clone.querySelector('button[onclick^="addPayment"]');
  if (addPayBtn){ addPayBtn.className = 'btn btn-outline'; }

  container.appendChild(clone);
}

function updateAllBalances() {
  let totalTreatmentCost = 0;
  let totalPaid = 0;

  const entries = document.querySelectorAll('.treatment-entry');
  entries.forEach((entry) => {
    const cost = parseFloat(entry.querySelector('.total-cost-field')?.value || 0);
    const paidInputs = entry.querySelectorAll('.paid-field');

    let totalPaidForEntry = 0;
    paidInputs.forEach(input => {
      totalPaidForEntry += parseFloat(input.value || 0);
    });

    totalTreatmentCost += cost;
    totalPaid += totalPaidForEntry;
  });
}

// Helper: check if a treatment entry is empty (ignores hidden inputs)
function isEntryEmpty(entry) {
  const fields = entry.querySelectorAll('input:not([type="hidden"]), textarea');
  for (const f of fields) {
    if ((f.type === 'text' || f.type === 'number' || f.type === 'date' || f.tagName === 'TEXTAREA') &&
        f.value.trim() !== '') {
      return false;
    }
  }
  return true;
}

// Smart toggle for "Add Another Tooth" button
document.addEventListener('click', function(e) {
  if (!e.target.classList.contains('toggle-tooth')) return;

  const container = document.getElementById('treatment-rows');
  const entries = container.querySelectorAll('.treatment-entry');
  const last = entries[entries.length - 1];

  // If there is more than 1 entry and the last one is empty -> remove it
  if (entries.length > 1 && isEntryEmpty(last)) {
    container.removeChild(last);
  } else {
    // Otherwise always add a new one
    addEntry();
  }

  // Optional: adjust button label depending on whether the new last is empty
  const newEntries = container.querySelectorAll('.treatment-entry');
  const newLast = newEntries[newEntries.length - 1];
  e.target.textContent = (newEntries.length > 1 && isEntryEmpty(newLast))
    ? 'Remove Last Empty Tooth'
    : 'Add Another Tooth';
});


document.addEventListener('input', function(e) {
  if (e.target.classList.contains('cost-field') || e.target.classList.contains('paid-field')) {
    updateAllBalances();
  }
});
document.addEventListener('DOMContentLoaded', updateAllBalances);
</script>
</body>
</html>
