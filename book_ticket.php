<?php
session_start();
require_once 'config.php'; // Include database connection

// Check if user is logged in
if (!isset($_SESSION['UserID'])) {
    header("Location: index.php");
    exit();
}

$trainResults = [];
$stations = [];

// Load station options from CSV
if (($handle = fopen("stations.csv", "r")) !== FALSE) {
    while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
        // Assuming CSV columns are like: code,name
        $stations[] = ["code" => $data[0], "name" => $data[1]];
    }
    fclose($handle);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fromStation = $_POST["fromStation"];
    $toStation = $_POST["toStation"];
    $trainClass = $_POST["trainClass"];
    $quota = $_POST["quota"];
    $departureDate = $_POST["departureDate"];

    $dayOfWeek = ucfirst(strtolower(date('l', strtotime($departureDate))));

    $stmt = $conn->prepare("SELECT t.Train_Number, t.Train_Name
    FROM trains AS t
    JOIN trainroutes AS src ON t.Train_Number = src.Train_Number
    JOIN trainroutes AS dest ON t.Train_Number = dest.Train_Number
    WHERE src.Station_Name = ?
    AND dest.Station_Name = ?
    AND src.Stop_Number < dest.Stop_Number
    AND FIND_IN_SET(?, Running_Days) > 0
    ");

    $stmt->bind_param("sss", $fromStation, $toStation,$dayOfWeek);

    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $trainResults[] = $row;
        }
    } else {
        $error_message = "No trains available for the selected criteria!";
    }

    $stmt->close();
}

$trainResultsWithSeats = [];

foreach ($trainResults as $train) {
    $trainNumber = $train['Train_Number'];

    $classCounts = [
        'Sleeper' => 0,
        'AC 3-Tier' => 0,
        'AC 2-Tier' => 0,
        'AC 1-Tier' => 0
    ];

    $seatQuery = $conn->prepare("
        SELECT ClassType, COUNT(*) as seatCount
        FROM seats_availabale
        WHERE Train_Number = ?
        GROUP BY ClassType
    ");
    $seatQuery->bind_param("s", $trainNumber);
    $seatQuery->execute();
    $seatResult = $seatQuery->get_result();

    while ($row = $seatResult->fetch_assoc()) {
        $classCounts[$row['ClassType']] = $row['seatCount'];
    }

    $seatQuery->close();

    $trainResultsWithSeats[] = [
        'Train_Name' => $train['Train_Name'],
        'Train_Number' => $train['Train_Number'],
        'Seats' => $classCounts
    ];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Ticket</title>
    <link rel="stylesheet" href="style.css">
    <style>
        body {
            background-color: #0A1828;
            font-family: 'Poppins', sans-serif;
            color: #ffffff;
            margin: 0;
            padding: 0;
        }

        .form-row {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
            justify-content: center;
        }

        .form-group {
            margin-bottom: 20px;
        }

        select,
        input[type="date"] {
            padding: 8px 12px;
            border-radius: 6px;
            border: 1px solid #178582;
            background-color: #0A1828;
            color: #ffffff;
            font-size: 15px;
        }

        select option {
            background-color: #112233;
            color: #ffffff;
        }

        .search-btn {
            padding: 10px 20px;
            background-color: #178582;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: 600;
            border-radius: 6px;
            transition: background-color 0.3s ease;
        }

        .search-btn:hover {
            background-color: #146d6a;
        }

        table {
            margin-top: 20px;
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            padding: 12px;
            border: 1px solid #2A3B4D;
            text-align: center;
            color: #ffffff;
        }

        table th {
            background-color: #178582;
            color: #ffffff;
        }

        table tr:nth-child(even) {
            background-color: #1a2c3a;
        }

        table tr:hover {
            background-color: #223344;
        }

        .train-results-highlight {
            background-color: #112233;
            border: 2px solid #BFA181;
            border-radius: 12px;
            padding: 25px;
            margin-top: 30px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.2);
            color: #ffffff;
        }
    </style>

</head>

<body>
    <div class="container">
        <h2>TRAIN SEARCH</h2>
        <p id="date-time"></p>

        <form method="POST" action="">
            <div class="form-row">
                <label>From</label>
                <select name="fromStation" required>
                    <?php foreach ($stations as $station): ?>
                        <option value="<?= htmlspecialchars($station['name']) ?>">
                            <?= htmlspecialchars($station['name']) ?> (<?= htmlspecialchars($station['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>


                <span>⇆</span>

                <label>To</label>
                <select name="toStation" required>
                    <?php foreach ($stations as $station): ?>
                        <option value="<?= htmlspecialchars($station['name']) ?>">
                            <?= htmlspecialchars($station['name']) ?> (<?= htmlspecialchars($station['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

            </div>

            <div class="form-group">
                <label>Class</label>
                <select name="trainClass" required>
                    <option value="All">All Classes</option>
                    <option value="SL">Sleeper (SL)</option>
                    <option value="3A">AC 3 Tier (3A)</option>
                    <option value="2A">AC 2 Tier (2A)</option>
                </select>

                <label>Quota</label>
                <select name="quota" required>
                    <option value="GENERAL">GENERAL</option>
                    <option value="Tatkal">Tatkal</option>
                    <option value="Senior">Senior Citizen</option>
                </select>
            </div>

            <div class="form-group">
                <label>Departure Date</label>
                <input type="date" name="departureDate" id="departureDate" required>

                <!-- <input type="date" name="departureDate" required> -->
            </div>

            <button class="search-btn" type="submit">SEARCH TRAINS</button>
        </form>

        <div id="trainResults" class="train-results-highlight">
            <?php if (!empty($trainResults)) { ?>
                <h3>Available Trains</h3>
                <table>
                    <tr>
                        <th>Train Name</th>
                        <th>Train Number</th>
                        <th>Sleeper</th>
                        <th>AC 3-Tier</th>
                        <th>AC 2-Tier</th>
                        <th>AC 1-Tier</th>
                        <th>Action</th>
                    </tr>
                    <?php foreach ($trainResultsWithSeats as $train) { ?>
                        <tr>
                            <td><?= htmlspecialchars($train['Train_Name']) ?></td>
                            <td><?= htmlspecialchars($train['Train_Number']) ?></td>
                            <td><?= $train['Seats']['Sleeper'] ?></td>
                            <td><?= $train['Seats']['AC 3-Tier'] ?></td>
                            <td><?= $train['Seats']['AC 2-Tier'] ?></td>
                            <td><?= $train['Seats']['AC 1-Tier'] ?></td>
                            <td>
                                <form method="GET" action="passenger_details.php">
                                    <input type="hidden" name="trainNumber"
                                        value="<?= htmlspecialchars($train['Train_Number']) ?>">
                                    <input type="hidden" name="fromStation" value="<?= htmlspecialchars($fromStation) ?>">
                                    <input type="hidden" name="toStation" value="<?= htmlspecialchars($toStation) ?>">
                                    <input type="hidden" name="journeyDate" value="<?= htmlspecialchars($departureDate) ?>">
                                    <button type="submit">Book Now</button>
                                </form>
                            </td>
                        </tr>
                    <?php } ?>
                </table>

            <?php } elseif (isset($error_message)) { ?>
                <p style="color: red;"> <?= $error_message ?> </p>
            <?php } ?>
        </div>
    </div>

    <script>
        document.getElementById("date-time").innerText = new Date().toLocaleString();

        const departureInput = document.getElementById("departureDate");

        const today = new Date();
        const tomorrow = new Date(today.getFullYear(), today.getMonth(), today.getDate() + 1);

        const yyyy = tomorrow.getFullYear();
        const mm = String(tomorrow.getMonth() + 1).padStart(2, '0');
        const dd = String(tomorrow.getDate()).padStart(2, '0');

        const formattedTomorrow = ${ yyyy }-${ mm } -${ dd };
        departureInput.min = formattedTomorrow;
        departureInput.max = formattedTomorrow;
        departureInput.value = formattedTomorrow;
    </script>


</body>

</html>