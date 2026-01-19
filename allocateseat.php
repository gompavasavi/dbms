<?php
session_start();
include 'config.php';
// Check if user is logged in
if (!isset($_SESSION['UserID'])) {
    header("Location: index.php");
    exit();
}

function allocateSeat($conn, $train_no, $class_type, $pnr_no, $passenger_no) {
    $status_msg = "";
    $out_coach = null;
    $out_seat = null;
    $wl_position = null;

    // 1. Try confirmed seat
    $sql = "SELECT Coach_Number, Seat_Number, SeatType 
            FROM Seats_Availabale 
            WHERE Train_Number=? AND ClassType=? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $train_no, $class_type);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $out_coach = $row['Coach_Number'];
        $out_seat  = $row['Seat_Number'];
        $seat_type = $row['SeatType'];

        // Insert into booked
        $sql = "INSERT INTO seats_booked (Train_Number, Class, Coach_Number, Seat_Number, SeatType, SeatStatus, PNR, Passenger_No) 
                VALUES (?, ?, ?, ?, ?, 'Booked', ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $train_no, $class_type, $out_coach, $out_seat, $seat_type, $pnr_no, $passenger_no);
        $stmt->execute();

        // Remove from available
        $sql = "DELETE FROM Seats_Availabale WHERE Train_Number=? AND Coach_Number=? AND Seat_Number=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $train_no, $out_coach, $out_seat);
        $stmt->execute();

        $status_msg = "Confirmed";

    } else {
        // 2. Try RAC
        $sql = "SELECT Coach_Number, Seat_Number, SeatType, share 
                FROM RAC_Seats 
                WHERE Train_Number=? AND ClassType=? AND share>0 LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $train_no, $class_type);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            $out_coach = $row['Coach_Number'];
            $out_seat  = $row['Seat_Number'];
            $seat_type = $row['SeatType'];
            $rac_share = $row['share'];

            // Insert RAC booking
            $sql = "INSERT INTO seats_booked (Train_Number, Class, Coach_Number, Seat_Number, SeatType, SeatStatus, PNR, RAC_share, Passenger_No) 
                    VALUES (?, ?, ?, ?, ?, 'RAC', ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssssii", $train_no, $class_type, $out_coach, $out_seat, $seat_type, $pnr_no, $rac_share, $passenger_no);
            $stmt->execute();

            // Remove RAC entry
            $sql = "DELETE FROM RAC_Seats WHERE Train_Number=? AND Coach_Number=? AND Seat_Number=? AND share=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssi", $train_no, $out_coach, $out_seat, $rac_share);
            $stmt->execute();

            $status_msg = "RAC";
        } else {
            // 3. Waiting List
            $sql = "SELECT COUNT(*) as total FROM waiting_list WHERE Train_Number=? AND Class=?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $train_no, $class_type);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $next_wl = ($row['total'] == 0) ? 1 : $row['total'] + 1;

            $sql = "INSERT INTO waiting_list (Train_Number, Class, WL_Position, PNR, Passenger_No) 
                    VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssisi", $train_no, $class_type, $next_wl, $pnr_no, $passenger_no);
            $stmt->execute();

            $status_msg = "Waiting List";
            $wl_position = $next_wl;
        }
    }

    return [
        "status" => $status_msg,
        "coach"  => $out_coach,
        "seat"   => $out_seat,
        "wl"     => $wl_position
    ];
}
?>
