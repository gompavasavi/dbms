<?php
session_start();
require_once 'config.php';
require_once 'allocateseat.php';

if (!isset($_SESSION['passengers'])) {
    echo "No passenger details found. Please add passengers first.";
    exit();
}

$passengers = $_SESSION['passengers'];
$trainNumber = $_GET['trainNumber'] ?? '';
$journeyDate = $_GET['journeyDate'] ?? '';
$pnrNumber = $_GET['pnr'] ?? '';
$trainClass = $_GET['class'] ?? 'Sleeper';
$fromStation = $_GET['fromStation'] ?? $_SESSION['fromStation'] ?? '';
$toStation = $_GET['toStation'] ?? $_SESSION['toStation'] ?? '';
$boardingStation = $passengers[0]['Boarding_Station'] ?? '';

$distance = 0;
$farePerPassenger = 300;
$totalFare = 0;

// Fetch source and destination distances
$stmt = $conn->prepare("SELECT Distance_From_Source FROM TrainRoutes WHERE Train_Number = ? AND Station_Name = ?");
$stmt->bind_param("ss", $trainNumber, $fromStation);
$stmt->execute();
$sourceDistance = $stmt->get_result()->fetch_assoc()['Distance_From_Source'] ?? null;
$stmt->close();

$stmt = $conn->prepare("SELECT Distance_From_Source FROM TrainRoutes WHERE Train_Number = ? AND Station_Name = ?");
$stmt->bind_param("ss", $trainNumber, $toStation);
$stmt->execute();
$destinationDistance = $stmt->get_result()->fetch_assoc()['Distance_From_Source'] ?? null;
$stmt->close();

if ($sourceDistance !== null && $destinationDistance !== null) {
    $distance = abs($destinationDistance - $sourceDistance);
    switch ($trainClass) {
        case 'Sleeper': $farePerPassenger = (2 * $distance) + 20; break;
        case 'AC 3-Tier': $farePerPassenger = (4 * $distance) + 60; break;
        case 'AC 2-Tier': $farePerPassenger = (6 * $distance) + 100; break;
        case 'AC 1-Tier': $farePerPassenger = (8 * $distance) + 150; break;
    }
    $totalFare = $farePerPassenger * count($passengers);
} else {
    echo "<h3>❌ Unable to calculate fare: Invalid station data.</h3>";
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['confirmPayment'])) {
    $paymentMethod = $_POST['paymentMethod'] ?? 'Unknown';
    
    foreach ($passengers as $p) {
        $stmt = $conn->prepare("CALL Allocate_Seat(?, ?, ? , ?, @status_msg, @out_coach, @out_seat, @wl_position)");
        $stmt->bind_param("ssss", $trainNumber, $trainClass, $pnrNumber,$p['Passenger_No']);
        $stmt->execute();
        $stmt->close();

        $result = $conn->query("SELECT @status_msg AS status, @out_coach AS coach, @out_seat AS seat, @wl_position AS wl");
        $allocation = $result->fetch_assoc();
        $result->close();

        $stmt = $conn->prepare("INSERT INTO Passengers (PNR_Number, Passenger_No, Name, Age, Gender, Seat_Status, Coach_Number, Seat_Number, WL_Number) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param(
            "sssssssss",
            $pnrNumber,
            $p['Passenger_No'],
            $p['Name'],
            $p['Age'],
            $p['Gender'],
            $allocation['status'],
            $allocation['coach'],
            $allocation['seat'],
            $allocation['wl']
        );
        $stmt->execute();
        $stmt->close();
    }

    $userID = $_SESSION['UserID'] ?? '';

    $stmt = $conn->prepare("INSERT INTO Tickets (PNR, UserID, Train_Number, Journey_Date , Source , Destination) VALUES (?, ?, ?, ? , ? ,?)");
    $stmt->bind_param("ssssss", $pnrNumber, $userID, $trainNumber, $journeyDate ,$fromStation , $toStation);
    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO Payments (PNR_Number, Amount,Payment_Mode) VALUES (?, ?, ?)");
    $stmt->bind_param("ssd", $pnrNumber, $totalFare , $paymentMethod);
    $stmt->execute();
    $stmt->close();

    unset($_SESSION['passengers'], $_SESSION['passenger_count'], $_SESSION['pnr']);
    header("Location: ticket.php?pnr=$pnrNumber");
    exit();
}
?>


<!DOCTYPE html>
<html>
<head>
    <title>Payment Summary</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #0A1828;
            padding: 30px;
            color: #ffffff;
        }

        .container {
            background: #112233;
            padding: 25px 30px;
            border-radius: 15px;
            max-width: 700px;
            margin: auto;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
        }

        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #BFA181;
        }

        table {
            width: 100%;
            margin: 15px 0 20px;
            border-collapse: collapse;
            color: #ffffff;
        }

        th,
        td {
            border: 1px solid #2A3B4D;
            padding: 12px;
            text-align: center;
        }

        th {
            background-color: #178582;
            color: #ffffff;
        }

        tr:nth-child(even) {
            background-color: #1A2A3A;
        }

        tr:hover {
            background-color: #223344;
        }

        select,
        input {
            padding: 10px;
            width: 100%;
            margin-bottom: 15px;
            font-size: 15px;
            border: 1px solid #178582;
            border-radius: 6px;
            background-color: #0A1828;
            color: #ffffff;
        }

        label {
            margin-top: 10px;
            display: block;
            color: #BFA181;
            font-weight: 500;
        }

        button {
            background: #178582;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            cursor: pointer;
            display: block;
            margin: auto;
            transition: background-color 0.3s ease;
        }

        button:hover {
            background-color: #126e6b;
        }

        .hidden {
            display: none;
        }
    </style>

    <script>
        function togglePaymentFields() {
            const method = document.getElementById('paymentMethod').value;
            document.getElementById('upiFields').classList.add('hidden');
            document.getElementById('cardFields').classList.add('hidden');
            document.getElementById('netBankingFields').classList.add('hidden');

            if (method === 'UPI') {
                document.getElementById('upiFields').classList.remove('hidden');
            } else if (method === 'Credit Card' || method === 'Debit Card') {
                document.getElementById('cardFields').classList.remove('hidden');
            } else if (method === 'Net Banking') {
                document.getElementById('netBankingFields').classList.remove('hidden');
            }
        }
    </script>
</head>
<body>
    <div class="container">
        <h2>Payment Summary</h2>
        <p><strong>Train:</strong> <?= htmlspecialchars($trainNumber) ?> | <strong>Date:</strong> <?= htmlspecialchars($journeyDate) ?></p>
        <p><strong>From:</strong> <?= htmlspecialchars($fromStation) ?> | <strong>To:</strong> <?= htmlspecialchars($toStation) ?></p>
        <p><strong>Boarding Station:</strong> <?= htmlspecialchars($boardingStation) ?> | <strong>PNR:</strong> <?= htmlspecialchars($pnrNumber) ?></p>

        <h3>Passenger Details</h3>
        <table>
            <thead>
                <tr><th>No</th><th>Name</th><th>Age</th><th>Gender</th></tr>
            </thead>
            <tbody>
                <?php foreach ($passengers as $p): ?>
                <tr>
                    <td><?= htmlspecialchars($p['Passenger_No']) ?></td>
                    <td><?= htmlspecialchars($p['Name']) ?></td>
                    <td><?= htmlspecialchars($p['Age']) ?></td>
                    <td><?= htmlspecialchars($p['Gender']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><td colspan="3">Total Fare</td><td>₹<?= $totalFare ?></td></tr>
            </tfoot>
        </table>

        <form method="POST">
            <label for="paymentMethod">Select Payment Method:</label>
            <select name="paymentMethod" id="paymentMethod" onchange="togglePaymentFields()" required>
                <option value="">-- Select --</option>
                <option value="UPI">UPI</option>
                <option value="Credit Card">Credit Card</option>
                <option value="Debit Card">Debit Card</option>
                <option value="Net Banking">Net Banking</option>
            </select>

            <div id="upiFields" class="hidden">
                <label for="upiID">UPI ID:</label>
                <input type="text" name="upiID" id="upiID" placeholder="example@upi">
            </div>

            <div id="cardFields" class="hidden">
                <label for="cardNumber">Card Number:</label>
                <input type="text" name="cardNumber" id="cardNumber" placeholder="1234 5678 9012 3456">
                <label for="expiry">Expiry Date:</label>
                <input type="text" name="expiry" id="expiry" placeholder="MM/YY">
                <label for="cvv">CVV:</label>
                <input type="password" name="cvv" id="cvv" placeholder="123">
            </div>

            <div id="netBankingFields" class="hidden">
                <label for="bankName">Bank Name:</label>
                <input type="text" name="bankName" id="bankName" placeholder="State Bank of India">
                <label for="accountNumber">Account Number:</label>
                <input type="text" name="accountNumber" id="accountNumber" placeholder="XXXXXXXXXXXX">
            </div>

            <button type="submit" name="confirmPayment">Confirm & Pay ₹<?= $totalFare ?></button>
        </form>
    </div>
</body>
</html>