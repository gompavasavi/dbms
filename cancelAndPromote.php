<?php
session_start();
require_once 'config.php';
include 'config.php';

function cancelAndPromote($conn, $input_pnr) {
    // 1. Get booked seats for this PNR
    $sql = "SELECT Train_Number, Class, SeatStatus, Seat_Number, SeatType, Coach_Number, IFNULL(RAC_share,0) as RAC_share, Passenger_No
            FROM seats_booked WHERE PNR=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $input_pnr);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $train = $row['Train_Number'];
        $class = $row['Class'];
        $status = $row['SeatStatus'];
        $seat = $row['Seat_Number'];
        $seat_type = $row['SeatType'];
        $coach = $row['Coach_Number'];
        $rac_share = $row['RAC_share'];
        $pas_no = $row['Passenger_No'];

        if ($status == 'Booked') {
            // Cancel seat
            $del = $conn->prepare("DELETE FROM seats_booked WHERE Train_Number=? AND Coach_Number=? AND Seat_Number=?");
            $del->bind_param("sss", $train, $coach, $seat);
            $del->execute();

            // Promote RAC if exists
            $rac_sql = "SELECT * FROM seats_booked WHERE Train_Number=? AND Class=? AND SeatStatus='RAC' ORDER BY Booking_Time LIMIT 1";
            $rac_stmt = $conn->prepare($rac_sql);
            $rac_stmt->bind_param("ss", $train, $class);
            $rac_stmt->execute();
            $rac_res = $rac_stmt->get_result();

            if ($rac_row = $rac_res->fetch_assoc()) {
                $rac_pnr = $rac_row['PNR'];
                $rac_no = $rac_row['Seat_Number'];
                $rac_coach = $rac_row['Coach_Number'];
                $rac_pas = $rac_row['Passenger_No'];
                $rac_time = $rac_row['Booking_Time'];

                // Remove RAC booking
                $del2 = $conn->prepare("DELETE FROM seats_booked WHERE PNR=? AND Seat_Number=? AND Coach_Number=?");
                $del2->bind_param("sss", $rac_pnr, $rac_no, $rac_coach);
                $del2->execute();

                // Promote to booked
                $ins = $conn->prepare("INSERT INTO seats_booked (Train_Number, Class, Coach_Number, Seat_Number, SeatType, SeatStatus, PNR, Booking_Time, Passenger_No) 
                                       VALUES (?, ?, ?, ?, ?, 'Booked', ?, ?, ?)");
                $ins->bind_param("sssssssi", $train, $class, $coach, $seat, $seat_type, $rac_pnr, $rac_time, $rac_pas);
                $ins->execute();

                // Update passenger record
                $up = $conn->prepare("UPDATE Passengers SET Seat_Number=?, Seat_Status='Confirmed', Coach_Number=?, WL_Number=NULL WHERE PNR_Number=? AND Passenger_No=?");
                $up->bind_param("sssi", $seat, $coach, $rac_pnr, $rac_pas);
                $up->execute();

                // Promote WL to RAC if exists
                $wl_sql = "SELECT * FROM waiting_list WHERE Train_Number=? AND Class=? ORDER BY Booking_Time LIMIT 1";
                $wl_stmt = $conn->prepare($wl_sql);
                $wl_stmt->bind_param("ss", $train, $class);
                $wl_stmt->execute();
                $wl_res = $wl_stmt->get_result();

                if ($wl_row = $wl_res->fetch_assoc()) {
                    $wl_pnr = $wl_row['PNR'];
                    $wl_pos = $wl_row['WL_Position'];
                    $wl_time = $wl_row['Booking_Time'];
                    $wl_pas = $wl_row['Passenger_No'];

                    // Promote WL to RAC
                    $ins2 = $conn->prepare("INSERT INTO seats_booked (Train_Number, Class, Coach_Number, Seat_Number, SeatType, SeatStatus, PNR, Booking_Time, RAC_share, Passenger_No) 
                                            VALUES (?, ?, ?, ?, 'Side Upper', 'RAC', ?, ?, 1, ?)");
                    $ins2->bind_param("ssssssi", $train, $class, $rac_coach, $rac_no, $wl_pnr, $wl_time, $wl_pas);
                    $ins2->execute();

                    // Update passenger
                    $up2 = $conn->prepare("UPDATE Passengers SET Seat_Number=?, Seat_Status='RAC', Coach_Number=?, WL_Number=NULL WHERE PNR_Number=? AND Passenger_No=?");
                    $up2->bind_param("sssi", $rac_no, $rac_coach, $wl_pnr, $wl_pas);
                    $up2->execute();

                    // Remove from WL
                    $del3 = $conn->prepare("DELETE FROM waiting_list WHERE PNR=? AND WL_Position=?");
                    $del3->bind_param("si", $wl_pnr, $wl_pos);
                    $del3->execute();
                }
            } else {
                // No RAC → restore seat
                $ins3 = $conn->prepare("INSERT INTO Seats_Availabale (Train_Number, Coach_Number, Seat_Number, ClassType, SeatType) VALUES (?, ?, ?, ?, ?)");
                $ins3->bind_param("sssss", $train, $coach, $seat, $class, $seat_type);
                $ins3->execute();
            }
        } elseif ($status == 'RAC') {
            // Cancel RAC → check WL
            $del = $conn->prepare("DELETE FROM seats_booked WHERE Train_Number=? AND Coach_Number=? AND Seat_Number=?");
            $del->bind_param("sss", $train, $coach, $seat);
            $del->execute();

            $wl_sql = "SELECT * FROM waiting_list WHERE Train_Number=? AND Class=? ORDER BY Booking_Time LIMIT 1";
            $wl_stmt = $conn->prepare($wl_sql);
            $wl_stmt->bind_param("ss", $train, $class);
            $wl_stmt->execute();
            $wl_res = $wl_stmt->get_result();

            if ($wl_row = $wl_res->fetch_assoc()) {
                $wl_pnr = $wl_row['PNR'];
                $wl_pas = $wl_row['Passenger_No'];
                $wl_time = $wl_row['Booking_Time'];
                $wl_pos = $wl_row['WL_Position'];

                $ins4 = $conn->prepare("INSERT INTO seats_booked (Train_Number, Class, Coach_Number, Seat_Number, SeatType, SeatStatus, PNR, Booking_Time, RAC_share, Passenger_No) 
                                        VALUES (?, ?, ?, ?, 'Side Lower', 'RAC', ?, ?, 1, ?)");
                $ins4->bind_param("ssssssi", $train, $class, $coach, $seat, $wl_pnr, $wl_time, $wl_pas);
                $ins4->execute();

                $up3 = $conn->prepare("UPDATE Passengers SET Seat_Number=?, Seat_Status='RAC', Coach_Number=? WHERE PNR_Number=? AND Passenger_No=?");
                $up3->bind_param("sssi", $seat, $coach, $wl_pnr, $wl_pas);
                $up3->execute();

                $del4 = $conn->prepare("DELETE FROM waiting_list WHERE PNR=? AND WL_Position=?");
                $del4->bind_param("si", $wl_pnr, $wl_pos);
                $del4->execute();
            } else {
                // No WL → return RAC seat
                $ins5 = $conn->prepare("INSERT INTO RAC_Seats (Train_Number, Coach_Number, Seat_Number, ClassType, SeatType, share) VALUES (?, ?, ?, ?, ?, 1)");
                $ins5->bind_param("sssss", $train, $coach, $seat, $class, $seat_type);
                $ins5->execute();
            }
        }
    }

    // Refund
    $user_sql = "SELECT UserID FROM Tickets WHERE PNR=?";
    $stmt = $conn->prepare($user_sql);
    $stmt->bind_param("s", $input_pnr);
    $stmt->execute();
    $res = $stmt->get_result();
    $user = $res->fetch_assoc()['UserID'];

    $amt_sql = "SELECT Amount FROM Payments WHERE PNR_Number=?";
    $stmt = $conn->prepare($amt_sql);
    $stmt->bind_param("s", $input_pnr);
    $stmt->execute();
    $res = $stmt->get_result();
    $amount = $res->fetch_assoc()['Amount'];

    $refund_amt = $amount * 0.85;

    $ins_ref = $conn->prepare("INSERT INTO refunds (PNR, UserID, RefundAmount) VALUES (?, ?, ?)");
    $ins_ref->bind_param("ssd", $input_pnr, $user, $refund_amt);
    $ins_ref->execute();

    // Delete tickets & passengers
    $conn->query("DELETE FROM Passengers WHERE PNR_Number='$input_pnr'");
    $conn->query("DELETE FROM Tickets WHERE PNR='$input_pnr'");

    return "Cancelled and refund processed";
}
?>
