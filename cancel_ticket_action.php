<?php
session_start();
require_once 'config.php';
include 'cancelAndPromote.php'; // your DB connection file

// Check session and method
if (!isset($_SESSION['UserID']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: cancel_ticket.php");
    exit();
}

$pnr = $_POST['pnr']; // Get PNR from form submission

// Call the stored procedure
$stmt = $conn->prepare("CALL CancelAndPromote(?)");
$stmt->bind_param("s", $pnr);

if ($stmt->execute()) {
    $_SESSION['message'] = "Ticket with PNR $pnr cancelled successfully.";
} else {
    $_SESSION['message'] = "Error cancelling ticket. Please try again.";
}

$stmt->close();
$conn->close();

// Redirect back to cancel_ticket.php to show result
header("Location: cancel_ticket.php");
exit();
?>