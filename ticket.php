<?php
require_once 'config.php';

$pnr = $_GET['pnr'] ?? '';

if (!$pnr) {
    echo "Invalid PNR.";
    exit();
}

// Delay for frontend only
echo "<script>
    setTimeout(() => {
        document.getElementById('ticket-container').classList.remove('hidden');
        document.getElementById('confirmation-msg').style.display = 'none';
    }, 2000);
</script>";

// Fetch ticket details
$stmt = $conn->prepare("
    SELECT t.PNR, t.Train_Number, t.Journey_Date, t.UserID, p.Passenger_No, p.Name, p.Age, p.Gender, 
           p.Seat_Status, p.Coach_Number, p.Seat_Number, p.WL_Number
    FROM Tickets t
    JOIN Passengers p ON t.PNR = p.PNR_Number
    WHERE t.PNR = ?
");
$stmt->bind_param("s", $pnr);
$stmt->execute();
$result = $stmt->get_result();

$tickets = [];
while ($row = $result->fetch_assoc()) {
    $tickets[] = $row;
}
$stmt->close();
?>

<!DOCTYPE html>
<html>

<head>
    <title>Booking Confirmation</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            padding: 30px;
            background: #f2faff;
            color: #333;
        }

        .message {
            text-align: center;
            font-size: 26px;
            font-weight: bold;
            color: green;
        }

        .ticket-box {
            max-width: 750px;
            margin: 30px auto;
            background: #fff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .ticket-box h2 {
            text-align: center;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: center;
        }

        .hidden {
            display: none;
        }
    </style>
</head>

<body>

    <div id="confirmation-msg" class="message">
        ✅ Booking Confirmed! Generating your ticket...
    </div>

    <div id="ticket-container" class="ticket-box hidden">
        <h2>Electronic Reservation Slip (ERS)</h2>
        <p><strong>PNR:</strong> <?= htmlspecialchars($pnr) ?></p>
        <p><strong>Train:</strong> <?= htmlspecialchars($tickets[0]['Train_Number']) ?> |
            <strong>Date:</strong> <?= htmlspecialchars($tickets[0]['Journey_Date']) ?>
        </p>
        <p><strong>Booked by:</strong> <?= htmlspecialchars($tickets[0]['UserID']) ?></p>

        <h3>Passenger Details</h3>
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Name</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Status</th>
                    <th>Coach</th>
                    <th>Seat</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tickets as $t): ?>
                    <tr>
                        <td><?= htmlspecialchars($t['Passenger_No']) ?></td>
                        <td><?= htmlspecialchars($t['Name']) ?></td>
                        <td><?= htmlspecialchars($t['Age']) ?></td>
                        <td><?= htmlspecialchars($t['Gender']) ?></td>
                        <td><?= htmlspecialchars($t['Seat_Status']) ?></td>
                        <td><?= htmlspecialchars($t['Coach_Number']) ?></td>
                        <td><?= htmlspecialchars($t['Seat_Number']) ?: 'WL-' . $t['WL_Number'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
        <br>
        <div style="text-align: center;">
            <a href="dashboard.php">
                <button
                    style="padding: 10px 20px; font-size: 16px; background-color: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;">
                    Go to Dashboard
                </button>
            </a>
        </div>

    </div>

</body>

</html>