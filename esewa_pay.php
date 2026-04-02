<?php
session_start();
include 'connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm'])) {

    $booking_id = intval($_POST['booking_id']);
    $amount = floatval($_POST['amount']);

    $gateway = "eSewa";
    $status = "Completed";
    $transaction_id = "TXN" . rand(100000, 999999);

    // جلوگیری duplicate payment
    $check = $conn->prepare("SELECT * FROM payments WHERE booking_id = ?");
    $check->bind_param("i", $booking_id);
    $check->execute();
    $res = $check->get_result();

    if ($res->num_rows == 0) {

        // 1. Insert payment
        $stmt1 = $conn->prepare("INSERT INTO payments 
            (booking_id, gateway, transaction_id, amount, status, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())");

        $stmt1->bind_param("issds", $booking_id, $gateway, $transaction_id, $amount, $status);
        $stmt1->execute();

        // 2. Update booking
        $stmt2 = $conn->prepare("UPDATE book_form 
                                SET payment_status = 'Paid' 
                                WHERE book_id = ?");
        $stmt2->bind_param("i", $booking_id);
        $stmt2->execute();
    }

    // Redirect to avoid resubmission
    header("Location: payment_success.php?booking_id=" . $booking_id);
    exit;
}

$booking_id = isset($_GET['booking_id']) ? intval($_GET['booking_id']) : 0;

if ($booking_id <= 0) {
    die("Invalid Request");
}

// Fetch booking info
$stmt = $conn->prepare("SELECT b.*, p.price 
                        FROM book_form b 
                        JOIN package p ON b.package_id = p.package_id 
                        WHERE b.book_id = ?");
$stmt->bind_param("i", $booking_id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if (!$booking) {
    die("Booking not found");
}

$total_price = $booking['price'] * $booking['guests'];
$order_id = "BK" . str_pad($booking_id, 6, '0', STR_PAD_LEFT);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>eSewa Payment Gateway</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }
        .payment-wrapper {
            max-width: 1000px;
            width: 100%;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        /* Left Section - Payment Details */
        .left-section {
            background: white;
            padding: 40px;
            border-right: 1px solid #e5e5e5;
        }
        .logo-container {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 30px;
        }
        .logo-icon {
            width: 40px; height: 40px;
            background: #60bb46;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
        }
        .logo-text {
            font-size: 28px;
            font-weight: 600;
            color: #333;
        }
        .esewa-green { color: #60bb46; }

        .merchant-section {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 1px solid #e5e5e5;
        }
        .merchant-icon {
            width: 50px; height: 50px;
            background: #60bb46;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 18px;
        }
        .amount-section { margin-bottom: 30px; }
        .amount-label { font-size: 14px; color: #888; margin-bottom: 8px; }
        .amount-display {
            font-size: 36px;
            font-weight: 700;
            color: #333;
        }
        .currency { font-size: 20px; color: #60bb46; font-weight: 600; }

        .amount-detail {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .amount-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 14px;
        }
        .amount-row.total {
            font-weight: 600;
            font-size: 16px;
            padding-top: 10px;
            border-top: 1px solid #ddd;
            margin-top: 10px;
        }

        /* Right Section */
        .right-section {
            background: #fafafa;
            padding: 40px;
        }
        .signin-title {
            font-size: 20px;
            color: #333;
            margin-bottom: 20px;
            font-weight: 600;
        }
        .form-group { margin-bottom: 20px; }
        .form-group label {
            display: block;
            font-size: 14px;
            color: #555;
            margin-bottom: 8px;
        }
        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
        }
        .form-input:focus {
            outline: none;
            border-color: #60bb46;
        }
        .password-wrapper { position: relative; }
        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #888;
        }
        .btn {
            width: 100%;
            padding: 14px;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            background: #60bb46;
            color: white;
        }
        .btn:hover { background: #4fa837; }

        /* Processing Screen */
        .processing-screen {
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 60px 40px;
            text-align: center;
            min-height: 400px;
        }
        .spinner {
            width: 65px;
            height: 65px;
            border: 6px solid #e5e5e5;
            border-top: 6px solid #60bb46;
            border-radius: 50%;
            animation: spin 1.2s linear infinite;
            margin-bottom: 25px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        .processing-text {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
        }
        .processing-subtext {
            font-size: 14px;
            color: #666;
            max-width: 280px;
        }

        /* Success Screen */
        .success-container {
            text-align: center;
            padding: 50px 30px;
        }
        .success-icon {
            width: 90px;
            height: 90px;
            background: #60bb46;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
            font-size: 45px;
            color: white;
            animation: pop 0.6s ease;
        }
        @keyframes pop {
            0% { transform: scale(0.3); }
            50% { transform: scale(1.15); }
            100% { transform: scale(1); }
        }
        .success-title {
            font-size: 26px;
            color: #333;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .order-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 25px 0;
            text-align: left;
        }
        .order-details-row {
            display: flex;
            justify-content: space-between;
            margin: 10px 0;
            font-size: 14.5px;
        }
        .btn-secondary {
            background: white;
            color: #666;
            border: 1px solid #ddd;
            margin-top: 15px;
        }

        @media (max-width: 768px) {
            .payment-wrapper { grid-template-columns: 1fr; }
            .left-section { border-right: none; border-bottom: 1px solid #e5e5e5; }
        }
    </style>
</head>
<body>

<div class="payment-wrapper" id="main-wrapper">

    <?php if (!isset($_POST['confirm'])): ?>
        <!-- Original Form Screen -->
        <div style="display: grid; grid-template-columns: 1fr 1fr;">
            <!-- Left Section -->
            <div class="left-section">
                <div class="logo-container">
                    <div class="logo-icon">e</div>
                    <div class="logo-text"><span class="esewa-green">e</span>Sewa</div>
                </div>
                <div class="merchant-section">
                    <div class="merchant-icon">B</div>
                    <div class="merchant-info">
                        <h3>Tour & Travel Booking</h3>
                        <p>Booking ID: <?php echo $order_id; ?></p>
                    </div>
                </div>
                <div class="amount-section">
                    <div class="amount-label">Total Amount</div>
                    <div class="amount-display">
                        <span class="currency">NPR.</span> <?php echo number_format($total_price, 2); ?>
                    </div>
                </div>
                <div class="amount-detail">
                    <div class="amount-row"><span>Booking ID:</span><strong><?php echo $order_id; ?></strong></div>
                    <div class="amount-row"><span>Package Price</span><span>NPR. <?php echo number_format($booking['price'], 2); ?></span></div>
                    <div class="amount-row"><span>Guests</span><span><?php echo $booking['guests']; ?></span></div>
                    <div class="amount-row total">
                        <span>Amount to Pay</span>
                        <strong>NPR. <?php echo number_format($total_price, 2); ?></strong>
                    </div>
                </div>
            </div>

            <!-- Right Section - Login Form -->
            <div class="right-section">
                <h2 class="signin-title">Sign in to your eSewa account</h2>
                <form id="paymentForm" method="POST">
                    <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
                    <input type="hidden" name="amount" value="<?php echo $total_price; ?>">
                    <input type="hidden" name="confirm" value="1">

                    <div class="form-group">
                        <label for="esewa_id">eSewa ID / Mobile Number</label>
                        <input type="text" id="esewa_id" name="esewa_id" class="form-input" placeholder="98XXXXXXXX or your eSewa ID" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password / MPIN</label>
                        <div class="password-wrapper">
                            <input type="password" id="password" name="password" class="form-input" placeholder="Enter your eSewa password" required>
                            <span class="password-toggle" onclick="togglePassword()">👁</span>
                        </div>
                    </div>

                    <button type="button" onclick="startProcessing()" class="btn">
                        Pay NPR. <?php echo number_format($total_price); ?>
                    </button>
                </form>
            </div>
        </div>

    <?php else: ?>
        <!-- Direct Success (if already processed) -->
        <div class="success-container">
            <!-- Success content here if needed -->
        </div>
    <?php endif; ?>

    <!-- Processing Screen -->
    <div id="processingScreen" class="processing-screen">
        <div class="spinner"></div>
        <div class="processing-text">Processing your payment...</div>
        <div class="processing-subtext">Please wait while we verify your transaction with eSewa</div>
        <p style="margin-top: 30px; font-size: 13px; color: #888;">Do not close or refresh this page</p>
    </div>

    <!-- Success Screen -->
    <div id="successScreen" class="success-container" style="display: none;">
        <div class="success-icon">✓</div>
        <h1 class="success-title">Payment Successful!</h1>
        <p style="color:#666; margin-bottom: 25px;">Your booking has been confirmed via eSewa.</p>
        
        <div class="order-details">
            <div class="order-details-row"><span>Booking ID:</span><strong><?php echo $order_id; ?></strong></div>
            <div class="order-details-row"><span>Amount Paid:</span><strong>NPR. <?php echo number_format($total_price, 2); ?></strong></div>
            <div class="order-details-row"><span>Payment Method:</span><strong>eSewa</strong></div>
            <div class="order-details-row"><span>Date:</span><strong><?php echo date('Y-m-d H:i:s'); ?></strong></div>
            <div class="order-details-row"><span>Guests:</span><strong><?php echo $booking['guests']; ?></strong></div>
        </div>

        <!-- <a href="your_booking_success.php?booking_id=<?php echo $booking_id; ?>" class="btn">View Booking Details</a> -->
        <a href="home.php" class="btn btn-secondary">Return to Home</a>
    </div>

</div>

<script>
function togglePassword() {
    const pwd = document.getElementById('password');
    pwd.type = pwd.type === 'password' ? 'text' : 'password';
}

function startProcessing() {
    const form = document.getElementById('paymentForm');
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }

    // Hide form and show processing
    document.querySelector('.payment-wrapper > div').style.display = 'none';
    document.getElementById('processingScreen').style.display = 'flex';

    // Simulate real payment processing delay (2.5 - 4 seconds)
    setTimeout(() => {
        document.getElementById('processingScreen').style.display = 'none';
        document.getElementById('successScreen').style.display = 'block';
        
        // Optional: Auto-submit the real form in background if you want to save data
        // form.submit();
    }, 3200);
}
</script>

</body>
</html>