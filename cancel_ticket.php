<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['UserID'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['UserID'];
$bookings = [];

// Fetch all tickets of the logged-in user
$sql = "SELECT T.PNR, T.Train_Number, Tr.Train_Name, 
               Tr.Source AS Source_Station, Tr.Destination AS Destination_Station,
               T.Booking_Date, T.Journey_Date
        FROM Tickets T
        JOIN Trains Tr ON T.Train_Number = Tr.Train_Number
        WHERE T.UserID = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $user_id);
$stmt->execute();
$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $bookings[] = $row;
}

$stmt->close();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Cancel Ticket</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f3f3f3;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 900px;
            margin: 50px auto;
            padding: 20px;
        }

        h2 {
            text-align: center;
            color: #ff5722;
            margin-bottom: 30px;
        }

        .message {
            text-align: center;
            font-weight: bold;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 8px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .ticket-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
            padding: 20px;
            position: relative;
        }

        .ticket-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: bold;
        }

        .ticket-sub {
            color: gray;
            margin-top: 5px;
        }

        .cancel-button {
            background-color: #ff5722;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
            position: absolute;
            right: 20px;
            bottom: 20px;
        }

        .cancel-button:hover {
            background-color: #e64a19;
        }

        .route-arrow {
            margin: 0 10px;
            font-weight: bold;
            color: #333;
        }

        .booking-info {
            margin-top: 10px;
            color: #555;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Cancel Ticket</h2>

    <?php if (isset($_SESSION['message'])): ?>
        <div class="message <?= strpos($_SESSION['message'], 'successfully') !== false ? 'success' : 'error' ?>">
            <?= $_SESSION['message'] ?>
        </div>
        <?php unset($_SESSION['message']); ?>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <p style="text-align: center;">No bookings found.</p>
    <?php else: ?>
        <?php foreach ($bookings as $booking): ?>
            <div class="ticket-card">
                <div class="ticket-header">
                    <div>
                        <?= strtoupper($booking['Train_Name']) ?> <?= $booking['Train_Number'] ?>
                        <div class="ticket-sub">
                            <?= $booking['Source_Station'] ?> 
                            <span class="route-arrow">→</span> 
                            <?= $booking['Destination_Station'] ?>
                        </div>
                    </div>
                    <div style="color: red;">
                        PNR: <strong><?= $booking['PNR'] ?></strong>
                    </div>
                </div>

                <div class="booking-info">
                    <small>Booked on: <?= date("d M, Y", strtotime($booking['Booking_Date'])) ?> | 
                    Travel Date: <?= date("D, d M", strtotime($booking['Journey_Date'])) ?></small>
                </div>

                <form action="cancel_ticket_action.php" method="POST">
                    <input type="hidden" name="pnr" value="<?= $booking['PNR'] ?>">
                    <button type="submit" class="cancel-button">Cancel Ticket</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

</body>
</html>