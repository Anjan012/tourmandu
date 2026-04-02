<?php
include 'connection.php';

// Get booking ID
$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

if ($booking_id <= 0) {
    die("Invalid Booking ID");
}

// Fetch booking + package info
$stmt = $conn->prepare("SELECT b.*, p.location, p.duration, p.price 
                        FROM book_form b
                        JOIN package p ON b.package_id = p.package_id
                        WHERE b.book_id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    die("Booking not found!");
}

// Calculate total
$total_amount = $booking['guests'] * $booking['price'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Success</title>
<style>
    body {
        font-family: Arial, sans-serif;
        background: #f4f6f9;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }

    .card {
        background: white;
        padding: 30px;
        border-radius: 12px;
        width: 400px;
        text-align: center;
        box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    }

    .icon {
        font-size: 60px;
        color: #28a745;
        margin-bottom: 15px;
    }

    h2 {
        color: #333;
        margin-bottom: 10px;
    }

    p {
        color: #555;
        margin: 5px 0;
    }

    .details {
        text-align: left;
        background: #f8f9fa;
        padding: 15px;
        border-radius: 8px;
        margin-top: 15px;
    }

    .details p {
        margin: 6px 0;
        font-size: 14px;
    }

    .btn {
        display: inline-block;
        margin-top: 20px;
        padding: 10px 20px;
        background: #007bff;
        color: white;
        text-decoration: none;
        border-radius: 6px;
        transition: 0.3s;
    }

    .btn:hover {
        background: #0056b3;
    }
</style>
</head>
<body>

<div class="card">
    <div class="icon">✔</div>
    <h2>Payment Successful!</h2>
    <p>Your booking has been confirmed.</p>

    <div class="details">
        <p><strong>Booking ID:</strong> <?php echo $booking['book_id']; ?></p>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($booking['name']); ?></p>
        <p><strong>Package:</strong> <?php echo htmlspecialchars($booking['location']); ?> (<?php echo htmlspecialchars($booking['duration']); ?>)</p>
        <p><strong>Guests:</strong> <?php echo $booking['guests']; ?></p>
        <p><strong>Total Paid:</strong> Rs. <?php echo $total_amount; ?></p>
        <p><strong>Status:</strong> <?php echo $booking['payment_status']; ?></p>
    </div>

    <a href="home.php" class="btn">Back to Home</a>
</div>

</body>
</html>