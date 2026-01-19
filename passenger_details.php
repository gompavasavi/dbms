<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['UserID'])) {
    header("Location: index.php");
    exit();
}

$trainNumber = $_GET['trainNumber'] ?? '';
$journeyDate = $_GET['journeyDate'] ?? '';
$fromStation = $_GET['fromStation'] ?? '';
$toStation = $_GET['toStation'] ?? '';
$boardingStation = $_GET['boardingStation'] ?? '';

$successMessage = "";
$errorMessage = "";
$maxPassengers = 6;

// Fetch boarding stations between fromStation and toStation (excluding destination)
$boardingStations = [];

if ($trainNumber && $fromStation && $toStation) {
    $query = "
        SELECT Station_Name
        FROM TrainRoutes
        WHERE Train_Number = ?
        AND Stop_Number >= (
            SELECT Stop_Number FROM TrainRoutes 
            WHERE Train_Number = ? AND Station_Name = ?
        )
        AND Stop_Number < (
            SELECT Stop_Number FROM TrainRoutes 
            WHERE Train_Number = ? AND Station_Name = ?
        )
        ORDER BY Stop_Number ASC
    ";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("sssss", $trainNumber, $trainNumber, $fromStation, $trainNumber, $toStation);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $boardingStations[] = $row['Station_Name'];
    }
    $stmt->close();
}

// Count existing passengers for this session (can also use a temporary PNR or session ID)
$existingCount = $_SESSION['passenger_count'] ?? 0;

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['submitPassenger'])) {
    if ($existingCount >= $maxPassengers) {
        $errorMessage = "Maximum of 6 passengers already added.";
    } else {
        $passengerNo = $existingCount + 1;
        $name = $_POST['name'];
        $age = $_POST['age'];
        $gender = $_POST['gender'];
        $boardingStation = $_POST['boardingStation'];
        $class = $_POST['class'];


        // Placeholder: Just simulating passenger entry (you can insert into session or temp table)
        if (!isset($_SESSION['passengers'])) {
            $_SESSION['passengers'] = [];
        }

        $_SESSION['passengers'][] = [
            'Passenger_No' => $passengerNo,
            'Name' => $name,
            'Age' => $age,
            'Gender' => $gender,
            'Boarding_Station' => $boardingStation,
            'Class'=> $class
        ];
        $_SESSION['passenger_count'] = $passengerNo;

        $successMessage = "Passenger added successfully!";

        if ($passengerNo >= $maxPassengers) {
            header("Location: payment.php");
            exit();
        } else {
            header("Location: passenger_details.php?trainNumber=$trainNumber&journeyDate=$journeyDate&fromStation=$fromStation&toStation=$toStation");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Passenger Details</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <div class="container">
        <h2>Passenger Details</h2>
        <p><strong>Train Number:</strong> <?= htmlspecialchars($trainNumber) ?></p>
        <p><strong>Date:</strong> <?= htmlspecialchars($journeyDate) ?></p>
        <p><strong>From:</strong> <?= htmlspecialchars($fromStation) ?></p>
        <p><strong>To:</strong> <?= htmlspecialchars($toStation) ?></p>
        <p><strong>Passengers Added:</strong> <?= $existingCount ?> / 6</p>

        <?php if ($errorMessage)
            echo "<p style='color:red;'>$errorMessage</p>"; ?>
        <?php if ($successMessage)
            echo "<p style='color:green;'>$successMessage</p>"; ?>

        <?php if ($existingCount < $maxPassengers) { ?>
            <form method="POST">
                <label>Boarding Station:</label>
                <select name="boardingStation" required>
                    <option value="">Select Station</option>
                    <?php foreach ($boardingStations as $station): ?>
                        <option value="<?= htmlspecialchars($station) ?>" <?= ($boardingStation == $station ? 'selected' : '') ?>>
                            <?= htmlspecialchars($station) ?>
                        </option>
                    <?php endforeach; ?>
                </select><br>

                <label>Name:</label>
                <input type="text" name="name" required><br>

                <label>Age:</label>
                <input type="number" name="age" required><br>

                <label>Gender:</label>
                <label>Gender:</label>
                <select name="gender" required>
                    <option value="">Select</option>
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select><br>

                <label>Class:</label>
                <select name="class" required>
                    <option value="">Select Class</option>
                    <option value="Sleeper">Sleeper</option>
                    <option value="AC 3-Tier">AC 3-Tier</option>
                    <option value="AC 2-Tier">AC 2-Tier</option>
                    <option value="AC 1-Tier">AC 1-Tier</option>
                </select><br><br>

                <button type="submit" name="submitPassenger">Add Passenger</button>
            </form>

            <br>
            <?php
            // Only show proceed button if at least one passenger is added
            if ($existingCount > 0) {
                // Generate random 10-digit PNR number
                $pnr = str_pad(mt_rand(0, 9999999999), 10, '0', STR_PAD_LEFT);
                $_SESSION['pnr'] = $pnr; // Store temporarily in session
                ?>
                <form action="payment.php" method="GET">
    <input type="hidden" name="trainNumber" value="<?= htmlspecialchars($trainNumber) ?>">
    <input type="hidden" name="journeyDate" value="<?= htmlspecialchars($journeyDate) ?>">
    <input type="hidden" name="pnr" value="<?= htmlspecialchars($pnr) ?>">
    <input type="hidden" name="class" value="<?= htmlspecialchars($_SESSION['passengers'][0]['Class'] ?? '') ?>">
    <input type="hidden" name="fromStation" value="<?= htmlspecialchars($fromStation) ?>">
    <input type="hidden" name="toStation" value="<?= htmlspecialchars($toStation) ?>">
    <button type="submit">Proceed to Payment</button>
</form>
            <?php } ?>

        <?php } else { ?>
            <p style="color: green;">Maximum of 6 passengers added. <a href="payment.php">Go to Payment</a></p>
        <?php } ?>
    </div>
</body>

</html>