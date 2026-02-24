<?php
include 'connection.php';
session_start();

// Admin check
if (!isset($_SESSION['customer_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}

// Get package ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: package_list.php');
    exit();
}

$id = (int)$_GET['id'];

// Fetch current package
$query = "SELECT * FROM package WHERE package_id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    echo "<script>alert('Package not found.'); window.location.href='package_list.php';</script>";
    exit;
}

// Current values (safe escaping already handled by htmlspecialchars later)
$image       = $row['image']       ?? '';
$location    = $row['location']    ?? '';
$description = $row['description'] ?? '';
$duration    = $row['duration']    ?? '';
$price       = $row['price']       ?? '';
$category    = $row['category']    ?? '';
$region      = $row['region']      ?? '';
$activities  = $row['activities']  ?? '';

// Handle form submission
if (isset($_POST['submit'])) {
    $location    = trim($_POST['location']    ?? '');
    $description = trim($_POST['description'] ?? '');
    $duration    = trim($_POST['duration']    ?? '');
    $price       = trim($_POST['price']       ?? '');
    $category    = trim($_POST['category']    ?? '');
    $region      = trim($_POST['region']      ?? '');
    $activities  = trim($_POST['activities']  ?? '');

    $new_image = $image; // keep old image by default

    // Handle new image upload (optional)
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && $_FILES['image']['name'] !== '') {
        $file_name = basename($_FILES['image']['name']);
        $target_dir = "uploads/";
        $target_file = $target_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($file_type, $allowed)) {
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $new_image = $file_name;
                // Optional: delete old image if different
                // if ($image && $image !== $new_image && file_exists($target_dir . $image)) {
                //     unlink($target_dir . $image);
                // }
            } else {
                $error = "Failed to upload new image.";
            }
        } else {
            $error = "Invalid image format. Allowed: jpg, jpeg, png, gif, webp";
        }
    }

    if (empty($error)) {
        $query = "UPDATE package SET 
                    image       = ?,
                    location    = ?,
                    description = ?,
                    duration    = ?,
                    price       = ?,
                    category    = ?,
                    region      = ?,
                    activities  = ?
                  WHERE package_id = ?";

        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssisssi",
            $new_image,
            $location,
            $description,
            $duration,
            $price,
            $category,
            $region,
            $activities,
            $id
        );

        if ($stmt->execute()) {
            header('Location: package_list.php?msg=updated');
            exit();
        } else {
            $error = "Update failed: " . $stmt->error;
        }
        $stmt->close();
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Update Package</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --main-color: #3214b7ff;
            --accent-color: #1a73e8;
            --hover-color: #ffd700;
            --shadow-color: rgba(0,0,0,0.25);
            --transition: 0.3s ease-in-out;
            --form-bg: rgba(255,255,255,0.92);
        }

        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            background: linear-gradient(rgba(0,0,0,0.45), rgba(0,0,0,0.45)), 
                        url('https://assets.thehansindia.com/h-upload/2019/12/27/248830-worldtour.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
        }

        .container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 90vh;
            padding: 30px 15px;
        }

        .form {
            background: var(--form-bg);
            padding: 40px 35px;
            border-radius: 20px;
            box-shadow: 0 10px 30px var(--shadow-color);
            width: 100%;
            max-width: 580px;
            text-align: left;
            transition: transform var(--transition);
        }
        .form:hover { transform: translateY(-4px); }

        h2 {
            text-align: center;
            color: var(--main-color);
            margin-bottom: 1.8rem;
            font-size: 2.1rem;
        }

        label {
            display: block;
            margin: 12px 0 6px;
            font-weight: 600;
            color: #333;
        }

        input[type="text"],
        input[type="number"],
        input[type="file"],
        textarea,
        select {
            width: 100%;
            padding: 12px 14px;
            margin-bottom: 10px;
            border: 1px solid #ccc;
            border-radius: 8px;
            font-size: 1rem;
            box-sizing: border-box;
            transition: border-color var(--transition);
        }

        input:focus, textarea:focus, select:focus {
            border-color: var(--main-color);
            outline: none;
        }

        textarea {
            min-height: 90px;
            resize: vertical;
        }

        img.current-img {
            max-width: 100%;
            border-radius: 10px;
            margin: 8px 0 20px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: block;
        }

        button {
            width: 100%;
            padding: 14px;
            margin-top: 20px;
            border: none;
            border-radius: 8px;
            background: var(--main-color);
            color: white;
            font-size: 1.15rem;
            font-weight: 600;
            cursor: pointer;
            transition: all var(--transition);
        }
        button:hover {
            background: var(--accent-color);
            transform: translateY(-2px);
        }

        .error-msg {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 8px;
            margin: 15px 0;
            text-align: center;
        }

        @media (max-width: 600px) {
            .form { padding: 30px 20px; }
            h2 { font-size: 1.8rem; }
        }
    </style>
</head>
<body>

<?php include "admin_header.php"; ?>

<div class="container">
    <div class="form">
        <h2>Update Package</h2>

        <?php if (isset($error)): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data">

            <label>Current Image:</label>
            <?php if ($image): ?>
                <img src="uploads/<?= htmlspecialchars($image) ?>" alt="Current package image" class="current-img">
            <?php else: ?>
                <p style="color:#777;">No image uploaded yet</p>
            <?php endif; ?>

            <label>New Image (optional):</label>
            <input type="file" name="image" accept="image/*">

            <label>Location:</label>
            <input type="text" name="location" value="<?= htmlspecialchars($location) ?>" required>

            <label>Description:</label>
            <textarea name="description"><?= htmlspecialchars($description) ?></textarea>

            <label>Duration:</label>
            <input type="text" name="duration" value="<?= htmlspecialchars($duration) ?>" required placeholder="e.g. 5Days/4Nights">

            <label>Price (NPR):</label>
            <input type="number" name="price" value="<?= htmlspecialchars($price) ?>" required min="0" step="1">

            <label>Category:</label>
            <input type="text" name="category" value="<?= htmlspecialchars($category) ?>" placeholder="Hill, Wildlife, Lake, Cultural...">

            <label>Region:</label>
            <select name="region">
                <option value="">— Select —</option>
                <option value="Eastern"     <?= $region === 'Eastern'     ? 'selected' : '' ?>>Eastern</option>
                <option value="Central"     <?= $region === 'Central'     ? 'selected' : '' ?>>Central</option>
                <option value="Western"     <?= $region === 'Western'     ? 'selected' : '' ?>>Western</option>
                <option value="Mid-Western" <?= $region === 'Mid-Western' ? 'selected' : '' ?>>Mid-Western</option>
                <option value="Far-Western" <?= $region === 'Far-Western' ? 'selected' : '' ?>>Far-Western</option>
            </select>

            <label>Activities (comma separated):</label>
            <input type="text" name="activities" value="<?= htmlspecialchars($activities) ?>" 
                   placeholder="trekking, boating, sightseeing, jungle safari...">

            <button type="submit" name="submit">Update Package</button>
        </form>
    </div>
</div>

</body>
</html>