<?php
session_start();
if (!isset($_SESSION['UserID'])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <!-- Font Awesome CDN for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        <style>@import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;700&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #0A1828;
            margin: 0;
            padding: 0;
            background-image: radial-gradient(circle at top right, rgba(255, 255, 255, 0.05), transparent 60%),
                radial-gradient(circle at bottom left, rgba(255, 255, 255, 0.05), transparent 60%);
            color: #fff;
        }

        .dashboard-container {
            max-width: 420px;
            margin: 60px auto;
            padding: 30px;
            background: #112233;
            border-radius: 16px;
            box-shadow: 0 0 25px rgba(0, 0, 0, 0.4);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #BFA181;
            font-size: 26px;
            position: relative;
            font-weight: 600;
        }

        h2::after {
            content: '';
            display: block;
            width: 60px;
            height: 3px;
            background-color: #178582;
            margin: 8px auto 0;
            border-radius: 2px;
        }

        .option {
            background-color: #0A1828;
            padding: 14px 18px;
            margin-bottom: 15px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            text-decoration: none;
            color: #fff;
            font-size: 17px;
            font-weight: 500;
            transition: all 0.3s ease;
            border: 1px solid #178582;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .option i {
            margin-right: 12px;
            font-size: 20px;
            color: #BFA181;
            transition: color 0.3s ease;
        }

        .option:hover {
            background-color: #178582;
            color: #fff;
        }

        .option:hover i {
            color: #fff;
        }
    </style>

    </style>
</head>

<body>

    <div class="dashboard-container">
        <h2>Welcome, <?= htmlspecialchars($_SESSION['Name']) ?>!</h2>
        <a href="train_schedule.php" class="option"><i class="fa-solid fa-train-subway"></i> Train Schedule</a>
        <a href="book_ticket.php" class="option"><i class="fa-solid fa-ticket"></i> Book Ticket</a>
        <a href="pnr_enquiry.php" class="option"><i class="fa-solid fa-magnifying-glass"></i> PNR Enquiry</a>
        <a href="chart_vacancy.php" class="option"><i class="fa-solid fa-table-list"></i> Chart Vacancy</a>
        <a href="cancel_ticket.php" class="option"><i class="fa-solid fa-ban"></i> Cancel Ticket</a>
    </div>

</body>

</html>