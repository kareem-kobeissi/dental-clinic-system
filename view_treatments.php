<?php
session_start();
include('db.php');

if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Force app time to Asia/Beirut
date_default_timezone_set('Asia/Beirut');
$beirutTz     = new DateTimeZone('Asia/Beirut');
$generated_at = new DateTime('now', $beirutTz); // used in header

if (!isset($_GET['id'])) {
    die("No patient ID provided.");
}

$patient_id = intval($_GET['id']);

// Pull more patient fields for the details card
$patient_q = mysqli_query(
  $conn,
  "SELECT 
      name, 
      file_number, 
      total_treatment_cost,
      phone_number,
      address,
      appointment_date,
      appointment_time,
      age,
      amrad    AS medical_conditions,
      hasasiye AS allergy,
      edawye   AS medicines
   FROM patients 
   WHERE id = $patient_id"
);

$patient = mysqli_fetch_assoc($patient_q);

$treatments_q = mysqli_query($conn, "
  SELECT t.id, t.tooth_number, t.diagnosis, t.treatment, t.treatment_date, t.cost, t.notes
  FROM treatments t
  WHERE t.patient_id = $patient_id
  ORDER BY t.treatment_date DESC
");

$payments_result = mysqli_query($conn, "
  SELECT treatment_id, amount, payment_date 
  FROM payments 
  WHERE treatment_id IN (SELECT id FROM treatments WHERE patient_id = $patient_id)
");

$payments_by_treatment = [];
$total_paid = 0;

while ($p = mysqli_fetch_assoc($payments_result)) {
    $payments_by_treatment[$p['treatment_id']][] = $p;
    $total_paid += floatval($p['amount']);
}

$total_cost = floatval($patient['total_treatment_cost'] ?? 0);
$remaining_balance = max(0, $total_cost - $total_paid);

// helpers to print 90 not 90.00
$fmt = function($n){
  return fmod($n,1) == 0 ? intval($n) : rtrim(rtrim(number_format($n,2), '0'), '.');
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Treatment Records - <?= htmlspecialchars($patient['name'] ?? 'Unknown') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{
  font-family:'Jost',sans-serif;
  background:#ffffff;
  padding:20px;
}



/* ===== Printable Area ===== */
#printable-content{
    background:#ffffff;
  backdrop-filter:none;
  border-radius:16px;
  box-shadow:0 8px 22px rgba(0,0,0,.12);
  padding:22px;
}

/* Hide .no-pdf elements only when exporting */
body.pdf-mode .no-pdf { display: none !important; }

/* Avoid breaks inside table content */
body.pdf-mode tr,
body.pdf-mode td,
body.pdf-mode ul.payments li { 
  break-inside: avoid; 
  page-break-inside: avoid;
  -webkit-column-break-inside: avoid;
}

/* --- Clamp width in PDF and use most of A4 --- */
body.pdf-mode { padding: 0 !important; }
body.pdf-mode * { animation: none !important; transform: none !important; }
body.pdf-mode #printable-content { 
  margin-top: 0 !important; 
  width: 7.87in;             /* A4 inner width */
  margin-left: auto; margin-right: auto;
  background: #fff;
  padding: 0 !important;
}

/* ===== PDF stacked layout ===== */
body.pdf-mode .table-wrap {
  border-radius: 12px !important;
  overflow: visible !important;
  background: transparent !important;
  box-shadow: none !important;
}
body.pdf-mode table,
body.pdf-mode thead,
body.pdf-mode tbody,
body.pdf-mode tr,
body.pdf-mode th,
body.pdf-mode td {
  display: block !important;
  width: 100% !important;
  border: none !important;
  box-sizing: border-box !important;
}
body.pdf-mode thead { display: none !important; }
body.pdf-mode tbody tr {
  background: #ffffff !important;
  border: 1px solid #e8f0ff !important;
  border-radius: 12px !important;
  box-shadow: 0 2px 6px rgba(0,0,0,.04) !important;
  margin: 12px 0 !important;
  padding: 10px 12px !important;
}
body.pdf-mode tbody td {
  position: relative !important;
  padding: 10px 12px 10px 46% !important;
  border-bottom: 1px solid #f2f6ff !important;
  white-space: normal !important;
  word-break: break-word !important;
  overflow-wrap: anywhere !important;
}
body.pdf-mode tbody td:last-child { border-bottom: none !important; }
body.pdf-mode tbody td::before {
  content: attr(data-label) ": " !important;
  position: absolute !important;
  left: 12px !important;
  top: 10px !important;
  width: 40% !important;
  font-weight: 700 !important;
  color: #0f2940 !important;
  white-space: nowrap !important;
}

/* ===== Align everything LEFT in PDF ===== */
body.pdf-mode .pdf-header,
body.pdf-mode .patient-details-grid,
body.pdf-mode .financial-summary,
body.pdf-mode .table-wrap {
  max-width: 5.87in !important;
  width: 100% !important;
  margin-left: 0in !important;
  margin-right: auto !important;
  text-align: left !important;
}
body.pdf-mode .header-row,
body.pdf-mode .patient-strip { justify-content: flex-start !important; }
body.pdf-mode .header-meta { text-align: left !important; }

/* Clinic Header (screen/PDF) */
.pdf-header{
  border:2px solid rgba(30,144,255,.18);
  border-radius:14px;
  padding:16px 18px;
  margin-bottom:18px;
  background:linear-gradient(180deg, rgba(30,144,255,.07), rgba(30,144,255,0));
}
.header-row{
  display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;
}
.brand{ display:flex;align-items:center;gap:10px; }
.brand-badge{
  width:42px;height:42px;border-radius:10px;
  display:flex;align-items:center;justify-content:center;
  background:linear-gradient(135deg,#43cea2,#185a9d);
  color:#fff;font-size:22px;font-weight:900;
  box-shadow:0 6px 14px rgba(0,0,0,.15);
}
.brand-text{ display:flex;flex-direction:column }
.brand-text .title{ font-size:20px;font-weight:800;color:#0f2940;letter-spacing:.3px; }
.brand-text .tagline{ font-size:12px;color:#506070 }
.header-meta{ text-align:right; }
.header-divider{ height:1px;background:linear-gradient(90deg,transparent,#cfe6ff,transparent); margin:12px 0; }

/* Patient strip */
.patient-strip{ display:flex;gap:14px;flex-wrap:wrap;align-items:center;justify-content:space-between }
.patient-pill{ background:#0f2940;color:#fff;border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px; }
.file-pill{ background:#ffffff;border:2px solid #e2efff;color:#0f2940;border-radius:999px;padding:8px 14px;font-weight:700;font-size:14px; }
.date-pill{ background:#fff7e0;color:#3d2a00;border:1px solid #ffe08a;border-radius:999px;padding:8px 14px;font-weight:700;font-size:13px; }

/* Make the ENTIRE printable block hug the left when exporting */
body.pdf-mode #printable-content{
  margin-left: 0 !important;
  margin-right: auto !important;
  padding: 0 !important;
  box-shadow: none !important;
  border-radius: 0 !important;
}

/* Destructive button */
.delete-btn{
  display:inline-flex; align-items:center; gap:8px;
  background: linear-gradient(135deg,#ff5f6d,#d31027); /* red gradient */
  color:#fff; text-decoration:none;
  padding:10px 14px; border-radius:999px;
  font-weight:700; font-size:13px;
  border:1px solid rgba(255,255,255,.15);
  box-shadow:0 6px 14px rgba(211,16,39,.25);
  transition: transform .12s ease, box-shadow .12s ease, filter .2s ease;
}
.table-wrap .delete-btn{ padding:8px 12px; font-size:12px; } /* a bit smaller inside table */
.delete-btn:hover{ transform: translateY(-1px); box-shadow:0 8px 18px rgba(211,16,39,.35); }
.delete-btn:active{ transform: translateY(0); filter:brightness(.95); }
.delete-btn:focus-visible{
  outline: none;
  box-shadow: 0 0 0 3px rgba(255,99,99,.45), 0 6px 14px rgba(211,16,39,.25);
}
.delete-btn .icon{ width:16px; height:16px; line-height:0; display:inline-flex; }

/* Optional “outline/quiet” variant if you want something lighter in tables */
.delete-btn--outline{
  background: transparent; color:#d31027;
  border:2px solid #ffd1d6; box-shadow:none;
}
.delete-btn--outline:hover{ background: rgba(211,16,39,.06); }


/* Headings & summary */
h1{ text-align:center;font-size:1.7rem;color:#0f2940;margin:10px 0 6px }
.summary{ text-align:center;font-size:15px;color:#334a60;margin-bottom:6px }
.financial-summary{ display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin:18px 0 22px }
.fin-card{ background:#ffffff;border:2px solid #edf4ff;border-radius:12px;padding:14px 16px }
.fin-label{font-size:12px;color:#475a6b;letter-spacing:.2px}
.fin-value{font-size:20px;font-weight:800;color:#0f2940;margin-top:4px}

/* Patient Details Card */
.patient-details-card{
  background:#fff;
  border:2px solid #e6f0ff;
  border-radius:14px;
  padding:16px;
  box-shadow:0 6px 18px rgba(0,0,0,.06);
  margin: 8px 0 18px;
}
/* Make Notes content always stack vertically in PDF and wrap fully */
body.pdf-mode td[data-label="Notes"],
body.pdf-mode td[data-label="Notes"] .note-content {
  display: block !important;
  white-space: normal !important;
  word-break: break-word !important;
  overflow-wrap: break-word !important;
  line-height: 1.4em;
}

/* Leave room for the drawn footer on every PDF page */
body.pdf-mode #printable-content{
  padding-bottom: 1.1in !important; /* matches the footer clearance below */
}

.patient-details-title{
  font-weight:800; color:#0f2940; text-align:center; margin-bottom:10px; font-size:1.1rem;
}
.patient-details-grid{
  display:grid; grid-template-columns: repeat(3, minmax(0,1fr)); gap:12px;
}
.patient-detail{
  background:#fff; border:1px solid #eef4ff; border-radius:10px; padding:10px 12px;
}
.patient-detail .label{ font-size:12px; color:#566; letter-spacing:.2px; }
.patient-detail .value{ font-size:14px; font-weight:700; color:#0f2940; margin-top:4px; }

/* Responsive (screen) */
@media (max-width: 900px){ .patient-details-grid{ grid-template-columns: repeat(2, minmax(0,1fr)); } }
@media (max-width: 560px){ .patient-details-grid{ grid-template-columns: 1fr; } }

/* Table */
.table-wrap{border-radius:14px;overflow:hidden;background:#fff;box-shadow:0 6px 18px rgba(0,0,0,.08)}
table{width:100%;border-collapse:collapse}
th,td{padding:14px 12px;text-align:left;vertical-align:top}
th{color:#fff;background:linear-gradient(135deg,#43cea2,#185a9d);font-weight:700}
tr:hover{background:#f6fffb}
ul.payments{margin:0;padding-left:18px}
ul.payments li{font-size:13px}

/* Buttons not printed */
.actions{ text-align:center; margin-top:16px }
a.back-btn,.pdf-btn{
  display:inline-block;margin:8px 6px;text-decoration:none;background:linear-gradient(135deg,#43cea2,#185a9d);
  color:#fff;padding:12px 20px;border-radius:30px;font-weight:700
}
.pdf-btn{background:linear-gradient(135deg,#1e90ff,#0072ff)}

/* --- Phone layout (screen only) --- */
@media (max-width: 720px) {
  .table-wrap { border-radius: 12px; overflow: visible; background: transparent; box-shadow: none; }
  table, thead, tbody, th, td, tr { display: block; width: 100%; }
  thead { display: none; }
  tbody tr { background: #ffffff; border: 1px solid #e8f0ff; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,.06); margin: 12px 0; padding: 10px 8px; }
  tbody td { border: none; position: relative; padding: 12px 12px 12px 52%; border-bottom: 1px solid #f2f6ff; }
  tbody td:last-child { border-bottom: none; }
  tbody td::before { content: attr(data-label); position: absolute; left: 12px; top: 12px; width: 45%; font-weight: 700; color: #0f2940; white-space: nowrap; }
}

/* Keep header + patient details together on the first page */
body.pdf-mode .cover-block{
  break-inside: avoid;
  page-break-inside: avoid;
}

/* Put each treatment record on its own PDF page (no structure changes) */
body.pdf-mode .table-wrap tbody tr {
  page-break-before: always;
  break-before: page;
}
body.pdf-mode .table-wrap tbody tr:first-child {
  page-break-before: auto;
  break-before: auto;
}

/* Force wrapping */
td, th { word-wrap: break-word; word-break: break-word; overflow-wrap: break-word; }
td[data-label="Notes"] { white-space: normal; max-width: 100%; }

</style>
</head>
<body>

<div id="printable-content">

  <div class="cover-block">
    <div class="pdf-header">
      <div class="header-row">
      <div class="brand">
  <div class="brand-badge">
    <img src="uploads/t.jpg" alt="Clinic Logo" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">
  </div>
  <div class="brand-text">
    <div class="title">Dr. Mohamad Kobeisi Dental Clinic</div>
    <div class="tagline">Compassion • Precision • Care</div>
  </div>
</div>

        <div class="header-meta">
          <div class="meta-line">Tel: +961 70 155 584</div>
          <div class="meta-line">Address: Nabatyeh, Lebanon</div>
          <div class="meta-line">drmohammadkobaisi@gmail.com</div>
        </div>
      </div>
      <div class="header-divider"></div>
      <div class="patient-strip">
        <div class="patient-pill">Patient: <strong><?= htmlspecialchars($patient['name']) ?></strong></div>
        <div class="file-pill">File #: <strong><?= htmlspecialchars($patient['file_number']) ?></strong></div>
        <div class="date-pill">
          Generated: 
          <strong><?= $generated_at->format('Y-m-d h:i A') ?></strong>
        </div>
      </div>
    </div>

    <!-- Patient Details card -->
    <div class="patient-details-grid">
      <div class="patient-detail"><div class="label">Name</div><div class="value"><?= htmlspecialchars($patient['name'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">File №</div><div class="value"><?= htmlspecialchars($patient['file_number'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Age</div><div class="value"><?= htmlspecialchars($patient['age'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Phone Number</div><div class="value"><?= htmlspecialchars($patient['phone_number'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Address</div><div class="value"><?= htmlspecialchars($patient['address'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Appointment Date</div><div class="value"><?= htmlspecialchars($patient['appointment_date'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Appointment Time</div><div class="value"><?= htmlspecialchars($patient['appointment_time'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Medical Conditions</div><div class="value"><?= htmlspecialchars($patient['medical_conditions'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Allergy</div><div class="value"><?= htmlspecialchars($patient['allergy'] ?? '') ?></div></div>
      <div class="patient-detail"><div class="label">Medicines</div><div class="value"><?= htmlspecialchars($patient['medicines'] ?? '') ?></div></div>
    </div>
  </div>

  <div class="page-break"></div>

  <h1>Treatment Records</h1>

  <div class="financial-summary">
    <div class="fin-card"><div class="fin-label">Total Treatment Cost</div><div class="fin-value">$<?= $fmt($total_cost) ?></div></div>
    <div class="fin-card"><div class="fin-label">Total Paid</div><div class="fin-value">$<?= $fmt($total_paid) ?></div></div>
    <div class="fin-card"><div class="fin-label">Remaining Balance</div><div class="fin-value">$<?= $fmt($remaining_balance) ?></div></div>
  </div>

  <?php if (mysqli_num_rows($treatments_q) > 0): ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Date</th>
            <th>Tooth</th>
            <th>Diagnosis</th>
            <th>Treatment</th>
            <th>Cost</th>
            <th>Payments</th>
            <th>Notes</th>
            <th class="no-pdf">Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = mysqli_fetch_assoc($treatments_q)): ?>
          <tr>
            <td data-label="Date"><?= htmlspecialchars(date('Y-m-d h:i A', strtotime($row['treatment_date']))) ?></td>
            <td data-label="Tooth"><?= htmlspecialchars($row['tooth_number']) ?></td>
            <td data-label="Diagnosis"><?= htmlspecialchars($row['diagnosis']) ?></td>
            <td data-label="Treatment"><?= htmlspecialchars($row['treatment']) ?></td>
            <td data-label="Cost">$<?= $fmt($row['cost']) ?></td>
            <td data-label="Payments">
              <?php if (!empty($payments_by_treatment[$row['id']])): ?>
                <ul class="payments">
                  <?php foreach ($payments_by_treatment[$row['id']] as $pay): ?>
                    <li>$<?= $fmt($pay['amount']) ?> on <?= htmlspecialchars(date('Y-m-d', strtotime($pay['payment_date']))) ?></li>
                  <?php endforeach; ?>
                </ul>
              <?php else: ?>
                <em>No payments</em>
              <?php endif; ?>
            </td>
            <td data-label="Notes">
              <span class="note-content"><?= htmlspecialchars($row['notes']) ?></span>
            </td>
            <td data-label="Actions" class="no-pdf">
              <a href="delete_treatment.php?id=<?= $row['id'] ?>&patient_id=<?= $patient_id ?>"
   class="delete-btn no-pdf"
   onclick="return confirm('Are you sure you want to delete this treatment?')"
   aria-label="Delete treatment">
  
 
  Delete
</a>

            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <p style="text-align:center; font-size: 16px; color:#445;">No treatment records yet.</p>
  <?php endif; ?>

</div>

<div class="actions no-pdf">
  <a href="tooth_chart.php?id=<?= $patient_id ?>" class="back-btn"> Back to Tooth Chart</a>
  <button onclick="downloadPDFDesktop()" class="pdf-btn">Download PDF (Desktop/Tablet)</button>
  <button onclick="downloadPDFMobile()" class="pdf-btn"> Download PDF (Phone)</button>
</div>

<script>
function makeCommonNameParts() {
  const patientName = "<?= preg_replace('/[^A-Za-z0-9_\\-]/', '_', $patient['name'] ?? 'patient') ?>";
  const fileNumber  = "<?= preg_replace('/[^A-Za-z0-9_\\-]/', '_', $patient['file_number'] ?? 'file') ?>";
  const nowForFile  = "<?= $generated_at->format('Ymd_His') ?>";
  const remaining   = <?= json_encode($remaining_balance) ?>;
  const fmtBalance  = "<?= $fmt($remaining_balance) ?>";
  const watermark   = remaining <= 0 ? 'PAID IN FULL' : `BALANCE DUE: $${fmtBalance}`;
  const footerText  = "Dr. Mohamad Kobeisi Dental Clinic • Nabatyeh, Lebanon • +961 70 155 584 • drmohammadkobaisi@gmail.com";
  const filename    = (suffix) => `Treatment_Records_${patientName}_${fileNumber}_${nowForFile}${suffix}.pdf`;
  return { watermark, footerText, filename };
}

function renderPDF(opt, filename) {
  const element = document.getElementById('printable-content');
  const { watermark, footerText } = makeCommonNameParts();

  document.body.classList.add('pdf-mode');

  const img = new Image();
  img.src = 'uploads/t.jpg'; // make sure this path is accessible

  img.onload = function() {
    return html2pdf()
      .set({ ...opt, filename })
      .from(element)
      .toPdf()
      .get('pdf')
      .then(function (pdf) {
        const isBlank = p => !p || p.length <= 2;
        if (isBlank(pdf.internal.pages[1])) pdf.deletePage(1);
        let total = pdf.internal.getNumberOfPages();
        if (isBlank(pdf.internal.pages[total])) pdf.deletePage(total);
        total = pdf.internal.getNumberOfPages();

        const pageSize   = pdf.internal.pageSize;
        const pageWidth  = pageSize.getWidth();
        const pageHeight = pageSize.getHeight();

        for (let i = 1; i <= total; i++) {
          pdf.setPage(i);

          // Background image (full page, faint)
          if (pdf.setGState && pdf.GState) pdf.setGState(pdf.GState({ opacity: 0.06 }));
          pdf.addImage(img, 'JPEG', 0, 0, pageWidth, pageHeight);
          if (pdf.setGState && pdf.GState) pdf.setGState(pdf.GState({ opacity: 1 }));

          // Footer bar
        // Footer bar
const stripTop = pageHeight - 0.90;  // was - 0.65
pdf.setFillColor(255,255,255);
pdf.rect(0.5, stripTop, pageWidth - 1, 0.35, 'F'); // a bit slimmer
pdf.setDrawColor(200,200,200);
pdf.setLineWidth(0.01);
pdf.line(0.5, stripTop, pageWidth - 0.5, stripTop);

// Footer text + page #
pdf.setFont('helvetica','bold'); pdf.setFontSize(11);
pdf.text(footerText, pageWidth/2, pageHeight - 0.50, { align: 'center' });
pdf.setFont('helvetica','normal'); pdf.setFontSize(10);
pdf.text(`Page ${i} of ${total}`, pageWidth/2, pageHeight - 0.30, { align: 'center' });

        }
      })
      .save()
      .finally(() => document.body.classList.remove('pdf-mode'));
  };
}



// Desktop/Tablet
function downloadPDFDesktop() {
  const element = document.getElementById('printable-content');
  const { filename } = makeCommonNameParts();

  const opt = {
    margin: [0.35, 0.5, 0.90, 0.5], // ↑ bottom from 0.60 to 0.90
  image: { type: 'jpeg', quality: 0.98 },
    html2canvas: {
      scale: 3,
      useCORS: true,
      letterRendering: true,
      scrollX: 0,
      scrollY: 0,
      backgroundColor: '#ffffff',
      // Force wide desktop viewport to avoid mobile CSS during render
      windowWidth: 1920,
      windowHeight: element.scrollHeight
    },
   jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' },
  pagebreak: { mode: ['css'], avoid: ['.cover-block'] }
};

  renderPDF(opt, filename('_DESKTOP'));
}

// Phone
function downloadPDFMobile() {
  const element = document.getElementById('printable-content');
  const { filename } = makeCommonNameParts();

const opt = {
  margin: [0.35, 0.25, 0.90, 0.25], // ↑ bottom from 0.60 to 0.90
  image: { type: 'jpeg', quality: 0.98 },
    html2canvas: {
      scale: Math.min(2, (window.devicePixelRatio || 1)),
      useCORS: true,
      letterRendering: true,
      scrollX: 0,
      scrollY: 0,
      backgroundColor: '#ffffff',
      // ⬇️ key: use the element’s real width so it doesn't get centered
      windowWidth: Math.max(1024, element.scrollWidth || element.offsetWidth || 1024),
      windowHeight: element.scrollHeight
    },
    jsPDF: { unit: 'in', format: 'a4', orientation: 'portrait' },
    pagebreak: { mode: ['css'], avoid: ['.cover-block'] }
  };

  renderPDF(opt, filename('_MOBILE'));
}

</script>


</body>
</html>
