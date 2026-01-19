<?php
require_once 'config.php';

$availableSeats = [];
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $trainNumber = $_POST['trainNumber'];
    $journeyDate = $_POST['journeyDate'];

    // Query vacant seats by class
    $sql = "SELECT ClassType, COUNT(*) AS vacant_count 
            FROM Seats_Availabale 
            WHERE Train_Number = ? 
            GROUP BY ClassType";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $trainNumber);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $availableSeats[$row['ClassType']] = $row['vacant_count'];
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Chart Vacancy</title>
    <link rel="stylesheet" href="style.css">
    <style>
    body {
        background-color: #0A1828;
        font-family: 'Segoe UI', sans-serif;
        margin: 0;
        padding: 0;
        color: #ffffff;
    }

    .card {
        background-color: #112233;
        border-radius: 12px;
        padding: 30px 25px;
        width: 400px;
        margin: 100px auto;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.4);
        text-align: center;
        color: #ffffff;
    }

    .card h2 {
        color: #BFA181;
        font-size: 22px;
        margin-bottom: 20px;
    }

    input[type="text"],
    input[type="date"] {
        width: 100%;
        padding: 12px;
        margin-bottom: 15px;
        border: none;
        border-radius: 8px;
        background-color: #0A1828;
        font-size: 15px;
        color: #ffffff;
    }

    input[type="text"]::placeholder,
    input[type="date"]::placeholder {
        color: #999;
    }

    button {
        width: 100%;
        padding: 12px;
        background-color: #178582;
        color: #ffffff;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        transition: background 0.3s ease;
    }

    button:hover {
        background-color: #146c6a;
    }

    .results {
        margin-top: 25px;
        text-align: left;
    }

    .results h3 {
        font-size: 18px;
        margin-bottom: 10px;
        color: #BFA181;
    }

    .results p {
        font-size: 15px;
        padding: 6px 0;
        border-bottom: 1px solid #334;
        color: #ddd;
    }

    .error {
        margin-top: 20px;
        color: #ff4d4d;
        font-size: 15px;
    }
</style>

</head>
<body>
    <div class="card">
        <h2>Journey Details</h2>
        <form method="POST">
            <input type="text" name="trainNumber" placeholder="Train Name/Number*" required />
            <input type="date" name="journeyDate" value="<?= date('Y-m-d') ?>" required />
            <button type="submit">Get Train Chart</button>
        </form>

        <?php if (!empty($availableSeats)): ?>
        <div class="results">
            <h3>Vacant Seats</h3>
            <?php foreach ($availableSeats as $class => $count): ?>
                <p><strong><?= $class ?>:</strong> <?= $count ?> vacant</p>
            <?php endforeach; ?>
        </div>
        <?php elseif ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
            <div class="error">No data found for the given train number.</div>
        <?php endif; ?>
    </div>
</body>
</html>
