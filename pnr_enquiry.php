<?php
require_once 'config.php';

$pnrDetails = [];
$pnr = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pnr = $_POST['pnr'];

    $sql = "SELECT * FROM Passengers WHERE PNR_Number = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $pnr);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $pnrDetails[] = $row;
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>PNR Enquiry</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #0A1828;
            margin: 0;
            padding: 0;
            color: #ffffff;
        }

        .main-container {
            max-width: 800px;
            margin: 50px auto;
            padding: 30px;
            background: #112233;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
        }

        h2 {
            text-align: center;
            color: #BFA181;
            margin-bottom: 20px;
        }

        form {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        input[type="text"] {
            padding: 10px;
            font-size: 16px;
            border: 1px solid #ccc;
            border-radius: 6px;
            width: 300px;
            background-color: #0A1828;
            color: #ffffff;
        }

        button {
            padding: 10px 20px;
            background-color: #178582;
            color: white;
            font-size: 16px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background-color: #146c6a;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 25px;
        }

        th, td {
            border: 1px solid #444;
            padding: 12px;
            text-align: center;
        }

        th {
            background-color: #178582;
            color: #fff;
        }

        td {
            background-color: #0A1828;
            color: #fff;
        }

        .note-section {
            margin-top: 40px;
            background: #0A1828;
            padding: 20px;
            border-left: 4px solid #BFA181;
            border-radius: 6px;
        }

        .note-section h4 {
            margin-top: 0;
            color: #BFA181;
        }

        .note-section ul {
            padding-left: 18px;
        }

        .note-section li {
            color: #ddd;
            margin-bottom: 10px;
        }

        .no-results {
            color: #ff4d4d;
            text-align: center;
            margin-top: 20px;
            font-weight: bold;
        }

        footer {
            text-align: center;
            padding: 20px;
            background-color: #112233;
            color: #ffffff;
            margin-top: 40px;
        }

        nav {
    background-color: #112233;
    padding: 10px 20px;
    position: fixed;
    bottom: 0;
    width: 100%;
    z-index: 1000;
    box-shadow: 0 -2px 5px rgba(0,0,0,0.2);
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

nav ul li:last-child {
    margin-right: 0;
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

<div class="main-container">
    <h2>PNR ENQUIRY</h2>

    <form method="POST">
        <input type="text" name="pnr" placeholder="Enter PNR Number" value="<?= htmlspecialchars($pnr) ?>" required />
        <button type="submit">Search PNR</button>
    </form>

    <?php if ($_SERVER["REQUEST_METHOD"] == "POST"): ?>
        <?php if (!empty($pnrDetails)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Coach</th>
                        <th>Seat</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($pnrDetails as $p): ?>
                        <tr>
                            <td><?= htmlspecialchars($p['Name']) ?></td>
                            <td><?= htmlspecialchars($p['Age']) ?></td>
                            <td><?= htmlspecialchars($p['Gender']) ?></td>
                            <td><?= htmlspecialchars($p['Coach_Number']) ?></td>
                            <td><?= htmlspecialchars($p['Seat_Number']) ?></td>
                            <td><?= htmlspecialchars($p['Seat_Status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="no-results">No records found for PNR: <?= htmlspecialchars($pnr) ?>.</p>
        <?php endif; ?>
    <?php endif; ?>

    <div class="note-section">
        <h4>Note:</h4>
        <ul>
            <li>No refund shall be granted on the confirmed ticket after four hours before the scheduled departure of the train.</li>
            <li>No refund shall be granted on the RAC or Waitlisted ticket after thirty minutes before the scheduled departure of the train.</li>
            <li>In case of a party e-ticket or family e-ticket, full refund (less clerkage) is applicable for confirmed passengers if cancelled online up to 30 minutes before departure.</li>
            <li>Before cancellation, refer to New Refund Rule 2015 (w.e.f. 12-Nov-2015).</li>
        </ul>
    </div>
</div>

<nav>
    <ul>
        <li><a href="dashboard.php">Home</a></li>
        <li><a href="pnr_enquiry.php">PNR Enquiry</a></li>
        <li><a href="book_ticket.php">Book Ticket</a></li>
    </ul>
</nav>

<footer>
    <p>&copy; 2025 Your Railway Reservation System. All Rights Reserved.</p>
</footer>

</body>
</html>
