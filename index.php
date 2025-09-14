<?php
session_start();
include('db.php');

// Redirect if not logged in
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

// Fetch patients
$query = "SELECT id, name FROM patients ORDER BY name ASC";
$result = mysqli_query($conn, $query);
$patients = mysqli_fetch_all($result, MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Kobeissi Dental Clinic - Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Jost:wght@400;600&display=swap" rel="stylesheet" />
<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}
body {
    font-family: 'Jost', sans-serif;
    background: url('uploads/t.jpg') center center no-repeat; /* Path to your logo */
    background-size: cover; /* keep whole logo visible */
    background-color: #ffffff; /* pure white background behind it */
    background-attachment: fixed; /* stays still when scrolling */
}


@keyframes gradientBG {
    0% {background: linear-gradient(120deg, #a1c4fd, #c2e9fb);}
    100% {background: linear-gradient(120deg, #fbc2eb, #a6c1ee);}
}
header {
    padding: 30px 20px;
    text-align: center;
    background: rgba(255, 255, 255, 0.1);
    backdrop-filter: blur(12px);
    border-bottom: 2px solid rgba(255,255,255,0.2);
    animation: fadeInDown 0.8s ease;
      position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
}

.patient-item {
    background: rgba(255,255,255,1); /* solid white so text stays readable */
    /* removed backdrop-filter */
    border-radius: 15px;
    padding: 14px 20px;
    margin-bottom: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    animation: fadeInUp 0.5s ease forwards;
    opacity: 0;
}

@keyframes fadeInDown {
    from {opacity:0; transform:translateY(-20px);}
    to {opacity:1; transform:translateY(0);}
}
h1 {
    font-size: 2.2rem;
    color: white;
    text-shadow: 0 3px 10px rgba(0,0,0,0.3);
}
header p {
    color: #f0f0f0;
    margin-top: 6px;
}
.container {
    margin-top: 40px;
    text-align: center;
    animation: fadeIn 1s ease;
}
.btn {
    display: inline-block;
    margin: 10px;
    padding: 14px 25px;
    background: linear-gradient(135deg, #43cea2, #185a9d);
    color: white;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    letter-spacing: 0.5px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    transition: all 0.4s ease;
}
.btn:hover {
    transform: translateY(-3px) scale(1.05);
    box-shadow: 0 6px 18px rgba(0,0,0,0.3);
}
.search-section {
    margin-top: 40px;
    padding: 0 20px 50px;
    text-align: center;
    animation: fadeIn 1.2s ease;
}
#searchInput {
    max-width: 400px;
    width: 100%;
    padding: 14px 18px;
    border: none;
    border-radius: 50px;
    font-size: 16px;
    outline: none;
    background: rgba(255, 255, 255, 0.85);
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
    color: #333;
    transition: all 0.3s ease;
    text-align: center;
}

/* Placeholder style */
#searchInput::placeholder {
    color: #555;
    opacity: 0.7;
}

/* Focus effect */
#searchInput:focus {
    background: white;
    box-shadow: 0 6px 18px rgba(0,0,0,0.2), 0 0 0 3px rgba(67, 206, 162, 0.3);
    transform: scale(1.02);
}

/* Mobile tweaks */
@media (max-width: 500px) {
    #searchInput {
        font-size: 15px;
        padding: 12px 16px;
    }
}

.patient-list {
    max-width: 650px;
    margin: 30px auto 0;
}

.patient-item:nth-child(n) { animation-delay: calc(0.05s * var(--i)); }
@keyframes fadeInUp {
    from {opacity: 0; transform: translateY(15px);}
    to {opacity: 1; transform: translateY(0);}
}
.details-btn {
    padding: 8px 18px;
    background: linear-gradient(135deg, #43cea2, #185a9d);
    color: white;
    border: none;
    border-radius: 30px;
    font-weight: 600;
    letter-spacing: 0.5px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.2);
    cursor: pointer;
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.details-btn:hover {
    transform: translateY(-2px) scale(1.04);
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

@media (max-width: 600px) {
    .btn {
        width: 90%;
        padding: 12px 0;
    }
    .patient-item {
        flex-direction: column;
        gap: 10px;
        align-items: flex-start;
    }
    .details-btn {
        align-self: flex-end;
    }
}
</style>
</head>
<body>

<header>
  <h1>Dr. Mohamad Kobeisi Dental Clinic</h1>
</header>

<div class="container">
  <a href="add_patient.php" class="btn">Add New Patient</a>
  <a href="view_patients.php" class="btn">View All Patients</a>
  <a href="income_report.php" class="btn">Daily Income</a>

</div>

<div class="search-section">
  <input type="text" id="searchInput" placeholder="Type a patient name...">

  <div class="patient-list" id="patientList">
    <?php $i = 0; foreach ($patients as $patient): $i++; ?>
      <div class="patient-item" style="--i:<?= $i ?>">
        <span><?= htmlspecialchars($patient['name']) ?></span>
        <a href="tooth_chart.php?id=<?= $patient['id'] ?>">
          <button class="details-btn">Details</button>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<script>
  const header = document.querySelector('header');
  function setBodyOffset() {
    document.body.style.paddingTop = header.offsetHeight + 'px';
  }
  setBodyOffset();
  window.addEventListener('resize', setBodyOffset);
</script>

<script>
const searchInput = document.getElementById('searchInput');
const patientItems = document.querySelectorAll('.patient-item');

searchInput.addEventListener('input', function () {
    const searchTerm = this.value.toLowerCase();
    patientItems.forEach(item => {
        const name = item.querySelector('span').textContent.toLowerCase();
        item.style.display = name.includes(searchTerm) ? 'flex' : 'none';
    });
});
</script>

</body>
</html>
