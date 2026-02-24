<?php
session_start();

/* ---------------- Validate Package ID ---------------- */
$package_id = isset($_GET['id']) ? $_GET['id'] : '';
if (empty($package_id) || !ctype_digit($package_id)) {
    header("Location: packages.php");
    exit;
}

/* ---------------- Fetch Package Duration ---------------- */
include 'connection.php';

$sql = "SELECT duration FROM package WHERE package_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $package_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

$duration = $row['duration'];   
preg_match('/(\d+)/', $duration, $matches);
$days = (int)$matches[1];       
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Book</title>

    <style>
        .booking {
            padding: 9rem 8% 6rem;
            background: #f9f9f9;
        }

        .heading-title {
            text-align: center;
            font-size: 4.5rem;
            color: #3c00a0;
            margin-bottom: 4.5rem;
            position: relative;
        }

        .heading-title::after {
            content: '';
            width: 100px;
            height: 4px;
            background: rgba(163, 16, 163, 1);
            position: absolute;
            bottom: -12px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 3px;
        }

        .booking-container {
            display: flex;
            gap: 3rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .form-side {
            flex: 1;
            background: #fff;
            padding: 3rem 3.5rem;
            border-radius: 20px;
            box-shadow: 0 0 18px rgba(0,0,0,0.08);
        }

        .recommend-side {
            flex: 0 0 340px;
            background: #fff;
            padding: 2.2rem;
            border-radius: 20px;
            box-shadow: 0 0 18px rgba(0,0,0,0.08);
        }

        .recommend-side h3 {
            margin: 0 0 1.8rem 0;
            color: #3c00a0;
            font-size: 1.6rem;
            text-align: center;
        }

        .recommend-item {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.4rem;
            padding-bottom: 1.2rem;
            border-bottom: 1px solid #eee;
        }

        .recommend-item:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }

        .recommend-item img {
            width: 90px;
            height: 90px;
            object-fit: cover;
            border-radius: 10px;
        }

        .recommend-content h4 {
            margin: 0 0 0.4rem;
            font-size: 1.15rem;
            color: #222;
        }

        .recommend-content p {
            margin: 0;
            font-size: 0.95rem;
            color: #555;
            line-height: 1.4;
        }

        .book-form .flex {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
        }

        .book-form .inputBox {
            flex: 1 1 45%;
            display: flex;
            flex-direction: column;
        }

        .book-form .inputBox span {
            font-weight: 600;
            color: #3c00a0;
            margin-bottom: 0.8rem;
            font-size: 1.15rem;
        }

        .book-form input {
            padding: 16px 20px;
            border-radius: 8px;
            border: none;
            background: #f0f0f0;
            font-size: 1.05rem;
        }

        .book-form input:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(142, 68, 173, 0.5);
        }

        .book-form input[type="submit"] {
            margin: 2.5rem auto 0;
            display: block;
            width: 200px;
            height: 52px;
            border-radius: 30px;
            background: #3c00a0;
            color: #fff;
            font-size: 1.3rem;
            cursor: pointer;
            border: none;
        }

        .heading {
            background: url('https://hips.hearstapps.com/hmg-prod/images/autumn-leaves-fallen-in-forest-royalty-free-image-1628717422.jpg') no-repeat center/cover;
            padding: 6rem 0;
            text-align: center;
            color: #fff;
            font-size: 3rem;
            text-transform: uppercase;
            letter-spacing: 4px;
        }

        @media (max-width: 992px) {
            .booking-container {
                flex-direction: column;
                gap: 2.5rem;
            }
            .recommend-side {
                flex: 1;
                max-width: 600px;
                margin: 0 auto;
            }
        }

        @media (max-width: 768px) {
            .book-form .inputBox {
                flex: 1 1 100%;
            }
            .booking {
                padding: 7rem 5% 5rem;
            }
        }
    </style>
</head>

<body>

<?php include 'header.php'; ?>

<div class="heading">
    <h1>book now</h1>
</div>

<section class="booking">
    <h1 class="heading-title">book your trip!</h1>

    <div class="booking-container">

        <!-- Left: Booking Form -->
        <div class="form-side">
            <form action="book_form.php?package_id=<?php echo htmlspecialchars($package_id); ?>" method="post" class="book-form">
                <div class="flex">

                    <div class="inputBox">
                        <span>Name:</span>
                        <input type="text" name="name" required>
                    </div>

                    <div class="inputBox">
                        <span>Email:</span>
                        <input type="email" name="email" required>
                    </div>

                    <div class="inputBox">
                        <span>Phone:</span>
                        <input type="tel" name="phone" pattern="[9][7-8][0-9]{8}" required>
                    </div>

                    <div class="inputBox">
                        <span>Address:</span>
                        <input type="text" name="address" required>
                    </div>

                    <div class="inputBox">
                        <span>How many guests:</span>
                        <input type="number" name="guests" min="1" max="25" required>
                    </div>

                    <div class="inputBox">
                        <span>Arrivals:</span>
                        <input type="date" id="arrival-date" name="arrivals" required>
                    </div>

                    <div class="inputBox">
                        <span>Leaving:</span>
                        <input type="date" id="leaving-date" name="leaving" readonly required>
                    </div>

                </div>

                <input type="submit" value="Submit" name="send">
            </form>
        </div>

        <!-- Right: Recommendations -->
        <div class="recommend-side">
            <h3>You may also like</h3>

            <div class="recommend-item">
                <img src="https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=400" alt="Annapurna">
                <div class="recommend-content">
                    <h4>Annapurna Base Camp Trek</h4>
                    <p>12 days • Moderate • Stunning Himalayan views</p>
                </div>
            </div>

            <div class="recommend-item">
                <img src="https://images.unsplash.com/photo-1605640840602-14ac0a8b3536?w=400" alt="Everest">
                <div class="recommend-content">
                    <h4>Everest View Trek</h4>
                    <p>8 days • Easy-Moderate • Best mountain panoramas</p>
                </div>
            </div>

            <div class="recommend-item">
                <img src="https://images.unsplash.com/photo-1516483638261-f4dbaf036963?w=400" alt="Langtang">
                <div class="recommend-content">
                    <h4>Langtang Valley Trek</h4>
                    <p>9 days • Moderate • Tamang culture & glaciers</p>
                </div>
            </div>

            <div class="recommend-item">
                <img src="https://images.unsplash.com/photo-1625504611841-8a0e3d3e6d3f?w=400" alt="Ghorepani">
                <div class="recommend-content">
                    <h4>Ghorepani Poon Hill</h4>
                    <p>5 days • Easy • Famous sunrise viewpoint</p>
                </div>
            </div>

        </div>

    </div>
</section>

<?php include 'footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const arrivalInput = document.getElementById('arrival-date');
    const leavingInput = document.getElementById('leaving-date');

    const packageDays = <?php echo $days; ?>;

    // Set arrival min = tomorrow
    const today = new Date();
    today.setDate(today.getDate() + 1);
    const tomorrow = today.toISOString().split('T')[0];
    arrivalInput.setAttribute('min', tomorrow);

    arrivalInput.addEventListener('change', function () {
        if (!this.value) return;

        let arrivalDate = new Date(this.value);
        arrivalDate.setDate(arrivalDate.getDate() + (packageDays - 1));

        leavingInput.value = arrivalDate.toISOString().split('T')[0];
    });
});
</script>

</body>
</html>