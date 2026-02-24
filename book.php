<?php
session_start();
include 'connection.php';

/* ---------------- Validate Package ID ---------------- */
$package_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($package_id) || !ctype_digit($package_id)) {
    header("Location: packages.php");
    exit;
}

/* ---------------- Fetch Current Package ---------------- */
$sql_current = "SELECT * FROM package WHERE package_id = ?";
$stmt_current = $conn->prepare($sql_current);
$stmt_current->bind_param("i", $package_id);
$stmt_current->execute();
$result_current = $stmt_current->get_result();

if ($result_current->num_rows == 0) {
    header("Location: packages.php");
    exit;
}

$current_package = $result_current->fetch_assoc();

/* ---------------- Extract Duration Days ---------------- */
$duration = $current_package['duration'];
preg_match('/(\d+)/', $duration, $matches);
$days = isset($matches[1]) ? (int)$matches[1] : 1;


/* ============================================================
   =============== RECOMMENDATION SYSTEM ======================
   TF-IDF + COSINE SIMILARITY (Robust Version)
   ============================================================ */

// Fetch other packages
$sql_all = "SELECT * FROM package WHERE package_id != ?";
$stmt_all = $conn->prepare($sql_all);
$stmt_all->bind_param("i", $package_id);
$stmt_all->execute();
$result_all = $stmt_all->get_result();

$packages = [];
while ($row = $result_all->fetch_assoc()) {
    $packages[] = $row;
}

/* -------- If less than 1 package, skip recommendation -------- */
$top_recommendations = [];

if (count($packages) > 0) {

    /* ---------- Text Processing Function ---------- */
    function createDocument($pkg) {
        $text = '';

        $text .= str_repeat($pkg['category'] . ' ', 3);
        $text .= str_repeat($pkg['region'] . ' ', 2);
        $text .= str_repeat($pkg['activities'] . ' ', 2);
        $text .= $pkg['description'];

        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9\s]/', '', $text);
        $words = array_filter(explode(' ', $text));

        return $words;
    }

    /* ---------- Build Documents ---------- */
    $documents = [];
    $documents[$package_id] = createDocument($current_package);

    foreach ($packages as $pkg) {
        $documents[$pkg['package_id']] = createDocument($pkg);
    }

    /* ---------- Build Vocabulary ---------- */
    $vocabulary = [];
    foreach ($documents as $doc) {
        foreach ($doc as $word) {
            $vocabulary[$word] = true;
        }
    }
    $vocabulary = array_keys($vocabulary);

    $N = count($documents);

    /* ---------- Compute IDF ---------- */
    $idf = [];
    foreach ($vocabulary as $term) {
        $df = 0;
        foreach ($documents as $doc) {
            if (in_array($term, $doc)) {
                $df++;
            }
        }
        $idf[$term] = log(($N + 1) / ($df + 1)); // smoothed IDF
    }

    /* ---------- Compute TF-IDF Vectors ---------- */
    $vectors = [];

    foreach ($documents as $pid => $doc) {
        $tf = array_count_values($doc);
        $vector = [];

        foreach ($vocabulary as $term) {
            $term_tf = isset($tf[$term]) ? $tf[$term] : 0;
            $vector[$term] = $term_tf * $idf[$term];
        }

        $vectors[$pid] = $vector;
    }

    /* ---------- Cosine Similarity ---------- */
    function cosineSimilarity($vec1, $vec2) {
        $dot = 0;
        $norm1 = 0;
        $norm2 = 0;

        foreach ($vec1 as $key => $value) {
            $dot += $value * $vec2[$key];
            $norm1 += $value * $value;
            $norm2 += $vec2[$key] * $vec2[$key];
        }

        if ($norm1 == 0 || $norm2 == 0) {
            return 0;
        }

        return $dot / (sqrt($norm1) * sqrt($norm2));
    }

    /* ---------- Calculate Similarity ---------- */
    $scores = [];
    $current_vector = $vectors[$package_id];

    foreach ($vectors as $pid => $vector) {
        if ($pid == $package_id) continue;
        $scores[$pid] = cosineSimilarity($current_vector, $vector);
    }

    arsort($scores);

    $top_recommendations = array_slice($scores, 0, 4, true);
}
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
        .recommend-item:hover {
    transform: scale(1.03);
    transition: 0.3s ease;
    box-shadow: 0 5px 15px rgba(0,0,0,0.1);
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
        <!-- Right: Recommendations -->
<div class="recommend-side">
    <h3>Recommended Packages</h3>

   <?php if (!empty($top_recommendations)): ?>
    <?php foreach ($top_recommendations as $rec_id => $score): ?>
        <?php foreach ($packages as $pkg): ?>
            <?php if ($pkg['package_id'] == $rec_id): ?>

                <a href="book.php?id=<?php echo $pkg['package_id']; ?>" 
                   style="text-decoration: none; color: inherit;">

                    <div class="recommend-item" style="cursor:pointer; margin-bottom: 1.5rem; padding-bottom: 1.5rem; border-bottom: 1px solid #eee;">
                        <img src="uploads/<?php echo htmlspecialchars($pkg['image']); ?>" alt="">
                        <div class="recommend-content">
                            <h4><?php echo htmlspecialchars($pkg['location']); ?></h4>
                            <p>
                                <?php echo htmlspecialchars($pkg['duration']); ?> • 
                                Rs <?php echo htmlspecialchars($pkg['price']); ?>
                            </p>
                        </div>
                    </div>

                </a>

            <?php endif; ?>
        <?php endforeach; ?>
    <?php endforeach; ?>
<?php else: ?>
    <p>No recommendations available.</p>
<?php endif; ?>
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