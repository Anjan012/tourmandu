<?php
include 'connection.php';
session_start();

// Admin session check
if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: login.php');
    exit();
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $location    = trim($_POST["location"] ?? '');
    $description = trim($_POST["description"] ?? '');
    $duration    = trim($_POST["duration"] ?? '');
    $price       = trim($_POST["price"] ?? '');
    $category    = trim($_POST["category"] ?? '');
    $region      = trim($_POST["region"] ?? '');
    $activities  = trim($_POST["activities"] ?? '');

    // Image upload
    $image_name = null;
    $upload_dir = "uploads/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    if (isset($_FILES["image"]) && $_FILES["image"]["error"] == 0) {
        $file_name = basename($_FILES["image"]["name"]);
        $target_file = $upload_dir . $file_name;
        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($file_type, $allowed_types)) {
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
                $image_name = $file_name;
            }
        }
    }

    if ($image_name && $location && $duration && $price) {
        $query = "INSERT INTO package 
                  (image, location, description, duration, price, category, region, activities) 
                  VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssisss", 
            $image_name, 
            $location, 
            $description, 
            $duration, 
            $price, 
            $category, 
            $region, 
            $activities
        );

        if ($stmt->execute()) {
            $success = "Package added successfully!";
        } else {
            $error = "Database error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error = "Please fill all required fields and upload a valid image.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Package</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        :root {
            --main-color: #180766ff;
            --secondary-color: #feca57;
            --transition: 0.3s ease-in-out;
        }

        .container {
            min-height: 100vh;
            background-image: linear-gradient(rgba(100,100,237,0.6), rgba(255,143,241,0.6)), 
                              ur[](https://assets.thehansindia.com/h-upload/2019/12/27/248830-worldtour.jpg);
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .form {
            border-radius: 24px;
            width: 100%;
            max-width: 580px;
            background: rgba(255,255,255,0.97);
            padding: 40px 50px;
            box-shadow: 0 1rem 2.5rem rgba(0,0,0,0.22);
            transition: transform var(--transition), box-shadow var(--transition);
        }
        .form:hover {
            transform: translateY(-6px);
            box-shadow: 0 2rem 3.5rem rgba(0,0,0,0.28);
        }

        h1 {
            font-size: 2.4rem;
            color: var(--main-color);
            margin-bottom: 1.8rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .form-box {
            width: 100%;
            padding: 14px 18px;
            margin-bottom: 18px;
            border: 1px solid #ddd;
            border-radius: 10px;
            font-size: 1rem;
        }

        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #333;
        }

        .required::after {
            content: " *";
            color: #e74c3c;
        }

        .btn {
            width: 100%;
            padding: 16px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--main-color), #2c0f99);
            color: white;
            font-size: 1.25rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(24,7,102,0.4);
        }

        .image-preview {
            border: 2px dashed #aaa;
            border-radius: 10px;
            padding: 12px;
            text-align: center;
            background: #f9f9f9;
            margin: 10px 0 25px;
            min-height: 140px;
            position: relative;
        }
        .image-preview img {
            max-width: 100%;
            max-height: 220px;
            border-radius: 8px;
            display: none;
        }
        .image-preview span {
            color: #777;
            font-size: 1.1rem;
            line-height: 140px;
        }

        .message {
            padding: 12px;
            margin: 15px 0;
            border-radius: 8px;
            font-weight: 500;
        }
        .success { background: #d4edda; color: #155724; }
        .error   { background: #f8d7da; color: #721c24; }

        @media (max-width: 600px) {
            .form { padding: 30px 25px; }
            h1 { font-size: 2rem; }
        }
    </style>
</head>
<body>

<?php include "admin_header.php"; ?>

<div class="container">
    <div class="form">
        <h1>Add New Package</h1>

        <?php if(isset($success)) { ?>
            <div class="message success"><?= htmlspecialchars($success) ?></div>
        <?php } ?>
        <?php if(isset($error)) { ?>
            <div class="message error"><?= htmlspecialchars($error) ?></div>
        <?php } ?>

        <form method="post" enctype="multipart/form-data">

            <label for="image" class="required">Package Image</label>
            <input type="file" id="image" name="image" accept="image/*" required>
            <div class="image-preview" id="imagePreview">
                <span>Image Preview</span>
                <img src="" alt="Preview" id="previewImg">
            </div>

            <label for="location" class="required">Location</label>
            <input type="text" id="location" name="location" class="form-box" required placeholder="e.g. Ilam, Chitwan National Park, Phewa Lake">

            <label for="description">Description</label>
            <textarea name="description" class="form-box" rows="4" placeholder="Beautiful tea gardens, peaceful hill environment..."></textarea>

            <label for="duration" class="required">Duration</label>
            <input type="text" name="duration" class="form-box" required placeholder="6Days/5Nights or 3Days/2Nights">

            <label for="price" class="required">Price (NPR)</label>
            <input type="number" id="price" name="price" class="form-box" required min="100" step="1">

            <label for="category">Category</label>
            <input type="text" name="category" class="form-box" placeholder="Hill, Wildlife, Lake, Cultural...">

            <label for="region">Region</label>
            <select name="region" class="form-box">
                <option value="">Select Region</option>
                <option value="Eastern">Eastern</option>
                <option value="Central">Central</option>
                <option value="Western">Western</option>
                <option value="Mid-Western">Mid-Western</option>
                <option value="Far-Western">Far-Western</option>
            </select>

            <label for="activities">Activities (comma separated)</label>
            <input type="text" name="activities" class="form-box" placeholder="trekking, tea garden, sightseeing, nature, jungle safari, boating...">

            <button type="submit" class="btn">Add Package</button>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>

<script>
document.getElementById("image").addEventListener("change", function(e) {
    const file = e.target.files[0];
    if (!file) return;

    const reader = new FileReader();
    const preview = document.getElementById("previewImg");
    const defaultText = document.querySelector("#imagePreview span");

    reader.onload = function(ev) {
        preview.src = ev.target.result;
        preview.style.display = "block";
        defaultText.style.display = "none";
    };
    reader.readAsDataURL(file);
});
</script>

</body>
</html>