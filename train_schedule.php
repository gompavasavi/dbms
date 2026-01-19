<?php
session_start();
require_once 'config.php'; // Include database connection

if (!isset($_SESSION['UserID'])) {
    header("Location: index.php");
    exit();
}

$trainNumber = "";
$scheduleData = [];
$runningDays = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $trainNumber = $_POST["trainNumber"];

    // Get schedule details
    $stmt = $conn->prepare("SELECT Station_Name, Arrival_Time, Departure_Time, Platform_Number, Distance_From_Source FROM trainroutes WHERE Train_Number = ?");
    $stmt->bind_param("s", $trainNumber);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $scheduleData[] = $row;
    }
    $stmt->close();

    // Get running days from Trains table
    $stmt2 = $conn->prepare("SELECT Running_Days FROM Trains WHERE Train_Number = ?");
    $stmt2->bind_param("s", $trainNumber);
    $stmt2->execute();
    $result2 = $stmt2->get_result();

    if ($result2->num_rows > 0) {
        $row2 = $result2->fetch_assoc();
        $runningDays = $row2["Running_Days"];
    } else {
        $error_message = "Train not found!";
    }

    $stmt2->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Train Schedule</title>
    <link rel="stylesheet" href="style.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;700&display=swap');

        body {
            font-family: 'Poppins', sans-serif;
            background-color: #0A1828;
            margin: 0;
            padding: 0;
            color: #fff;
        }

        .container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
            background: #112233;
            border-radius: 12px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.5);
        }

        h2,
        h3 {
            text-align: center;
            color: #BFA181;
            margin-bottom: 20px;
        }

        .train-form {
            text-align: center;
            margin-bottom: 20px;
        }

        input[type="text"] {
            padding: 10px;
            width: 250px;
            border-radius: 6px;
            border: 1px solid #178582;
            background-color: #0A1828;
            color: #fff;
            font-size: 16px;
        }

        input[type="text"]::placeholder {
            color: #BFA181;
        }

        button {
            padding: 10px 20px;
            background-color: #178582;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-left: 10px;
            font-weight: 500;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #146d6a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        table th,
        table td {
            padding: 12px;
            text-align: center;
            border: 1px solid #2A3B4D;
            color: #fff;
        }

        table th {
            background-color: #178582;
            color: #fff;
            font-weight: 600;
        }

        table tr:nth-child(even) {
            background-color: #1a2c3a;
        }

        table tr:hover {
            background-color: #223344;
        }

        .running-days {
            text-align: center;
            font-size: 16px;
            color: #f0c674;
            margin-top: 10px;
        }

        nav {
            background-color: #112233;
            padding: 10px 20px;
            margin-top: 30px;
        }

        nav ul {
            list-style: none;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
        }

        nav ul li {
            margin-right: 20px;
        }

        nav ul li a {
            color: #BFA181;
            text-decoration: none;
            font-weight: bold;
        }

        nav ul li a:hover {
            color: #178582;
        }
    </style>
</head>

<body>
    <div class="container">
        <header>
            <h2>TRAIN SCHEDULE</h2>
        </header>

        <div class="train-form">
            <form method="POST">
                <input type="text" name="trainNumber" placeholder="Enter Train Number" required
                    value="<?= htmlspecialchars($trainNumber) ?>">
                <button type="submit">SUBMIT</button>
            </form>
        </div>

        <div id="schedule-result">
            <?php if (!empty($scheduleData)): ?>
                <h3>Schedule for Train Number: <?= htmlspecialchars($trainNumber) ?></h3>

                <div class="running-days">
                    <strong>Running Days:</strong> <?= htmlspecialchars($runningDays) ?>
                </div>

                <table>
                    <tr>
                        <th>Station Name</th>
                        <th>Arrival Time</th>
                        <th>Departure Time</th>
                        <th>Platform Number</th>
                        <th>Distance From Source (km)</th>
                    </tr>
                    <?php foreach ($scheduleData as $station): ?>
                        <tr>
                            <td><?= htmlspecialchars($station['Station_Name']) ?></td>
                            <td><?= htmlspecialchars($station['Arrival_Time']) ?></td>
                            <td><?= htmlspecialchars($station['Departure_Time']) ?></td>
                            <td><?= htmlspecialchars($station['Platform_Number']) ?></td>
                            <td><?= htmlspecialchars($station['Distance_From_Source']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <nav>
                    <ul>
                        <li><a href="dashboard.php">Home</a></li>
                    </ul>
                </nav>
            <?php elseif (isset($error_message)): ?>
                <p style="color: red; text-align: center;"><?= htmlspecialchars($error_message) ?></p>
            <?php endif; ?>
        </div>
    </div>


    
</body>

</html>