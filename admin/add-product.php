<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

$error = '';
$success = '';

// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../uploads/sarees/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify(); // dies with 403 if token missing/invalid — must run before reading $_POST

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $occasion = $_POST['occasion'] ?? '';
    $fabric = $_POST['fabric'] ?? '';
    $color = $_POST['color'] ?? '';
    $price = (int)($_POST['price_per_day'] ?? 0);
    $deposit = (int)($_POST['deposit_amount'] ?? 0);
    $badge = $_POST['badge'] ?? '';
    $available = isset($_POST['available']) ? 1 : 0;

    if (!$name || !$occasion || !$fabric || !$price || !$deposit) {
        $error = 'Please fill all required fields.';
    } else {
        $image = '';
        
        // Handle file upload
        if (!empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

            // Real validation: confirm the file is actually an image by reading its
            // binary header — a renamed .php-as-.jpg will fail getimagesize() even
            // if the extension check above would have passed it.
            $imageInfo = @getimagesize($file['tmp_name']);

            if (
                in_array($ext, $allowed) &&
                $file['size'] <= 5 * 1024 * 1024 &&
                $imageInfo !== false &&
                in_array($imageInfo['mime'], $allowedMime)
            ) {
                $filename = 'saree_' . time() . '_' . uniqid() . '.' . $ext;
                $destination = $uploadDir . $filename;
                
                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    $image = $filename;
                } else {
                    $error = 'Failed to upload image.';
                }
            } else {
                $error = 'Invalid image file. Please upload a genuine JPG, PNG or WEBP image under 5MB.';
            }
        } elseif (!empty($_POST['image_url'])) {
            $image = trim($_POST['image_url']);
        }
        
        if (!$error) {
            $stmt = $pdo->prepare("
                INSERT INTO sarees (name, description, occasion, fabric, color, price_per_day, deposit_amount, image, available, badge) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $occasion, $fabric, $color, $price, $deposit, $image, $available, $badge]);
            $success = 'Saree added successfully!';
            
            // Clear form
            $_POST = [];
        }
    }
}

$occasions = ['Wedding', 'Festival', 'Party', 'Casual', 'Reception', 'Sangeet', 'Pooja'];
$fabrics = ['Silk', 'Cotton', 'Georgette', 'Chanderi', 'Chiffon', 'Banarasi', 'Patola'];
$colors = ['Red', 'Maroon', 'Blue', 'Green', 'Pink', 'Yellow', 'Purple', 'Gold', 'White', 'Orange', 'Black'];
$badges = ['' => 'None', 'New' => 'New', 'Popular' => 'Popular', 'Premium' => 'Premium'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Saree - VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="/vastra/assets/favicon.svg">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/vastra/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .form-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .form-card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
            overflow: hidden;
        }

        .form-header {
            padding: 24px 28px;
            border-bottom: 1px solid #E8DCCC;
            background: #FDF9F5;
        }

        .form-header h2 {
            font-size: 18px;
            font-weight: 600;
            color: #6B1F2A;
            margin: 0;
        }

        .form-header p {
            font-size: 13px;
            color: #7A5C4A;
            margin-top: 6px;
        }

        .form-body {
            padding: 28px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px 24px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group.full-width {
            grid-column: span 2;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 600;
            color: #4A3728;
            margin-bottom: 6px;
            letter-spacing: 0.3px;
        }

        .required {
            color: #C62828;
            margin-left: 2px;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 14px;
            border: 1px solid #E8DCCC;
            border-radius: 10px;
            font-size: 13px;
            font-family: inherit;
            transition: all 0.2s ease;
            background: white;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #C9A84C;
            box-shadow: 0 0 0 3px rgba(201,168,76,0.1);
        }

        .image-upload-area {
            border: 2px dashed #E8DCCC;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            background: #FDF9F5;
            cursor: pointer;
            transition: all 0.2s ease;
            position: relative;
        }

        .image-upload-area:hover {
            border-color: #C9A84C;
            background: #FFFDF9;
        }

        .image-upload-area input {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .upload-icon {
            font-size: 32px;
            margin-bottom: 8px;
        }

        .upload-text {
            font-size: 13px;
            color: #7A5C4A;
        }

        .upload-hint {
            font-size: 11px;
            color: #B8A99A;
            margin-top: 6px;
        }

        .image-preview {
            margin-top: 16px;
            display: none;
        }

        .image-preview img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 12px;
            border: 2px solid #C9A84C;
        }

        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 0;
        }

        .checkbox-group input {
            width: 18px;
            height: 18px;
            cursor: pointer;
            accent-color: #6B1F2A;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #E8DCCC;
        }

        .btn-submit {
            background: #6B1F2A;
            color: white;
            padding: 12px 32px;
            border: none;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-submit:hover {
            background: #4A1520;
            transform: translateY(-1px);
        }

        .btn-cancel {
            background: transparent;
            color: #7A5C4A;
            padding: 12px 28px;
            border: 1px solid #E8DCCC;
            border-radius: 40px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-cancel:hover {
            background: #FDF9F5;
            border-color: #C9A84C;
        }

        .alert-success, .alert-error {
            padding: 14px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 13px;
        }

        .alert-success {
            background: #E8F5E9;
            color: #2E7D32;
            border-left: 4px solid #2E7D32;
        }

        .alert-error {
            background: #FFEBEE;
            color: #C62828;
            border-left: 4px solid #C62828;
        }

        .alert-success a {
            color: #2E7D32;
            font-weight: 600;
            text-decoration: none;
            margin: 0 8px;
        }

        .alert-success a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }
            .form-group.full-width {
                grid-column: span 1;
            }
            .form-body {
                padding: 20px;
            }
            .form-header {
                padding: 18px 20px;
            }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-layout">
    <aside class="admin-sidebar">
        <a href="/vastra/admin/dashboard.php">📊 Dashboard</a>
        <a href="/vastra/admin/contact-messages.php">✉️ Messages</a>
        <a href="/vastra/admin/manage-products.php">🥻 Sarees</a>
        <a href="/vastra/admin/add-product.php" class="active">➕ Add Saree</a>
        <a href="/vastra/admin/orders.php">📦 Orders</a>
        <a href="/vastra/admin/users.php">👥 Users</a>
        <a href="/vastra/admin/calendar-view.php">📅 Calendar</a>
        <a href="/vastra/admin/return-management.php">🔄 Returns</a>
        <a href="/vastra/admin/rental-reports.php">📋 Reports</a>
        <a href="/vastra/admin/coupons.php">🎟️ Coupons</a>
        <a href="/vastra/admin/analytics.php">📈 Analytics</a>
        <a href="/vastra/index.php">🏠 View Site</a>
    </aside>

    <main class="admin-content">
        <div class="form-container">
            <h1 class="admin-title" style="margin-bottom: 24px;">➕ Add New Saree</h1>

            <?php if ($success): ?>
                <div class="alert-success">
                    ✅ <?= $success ?> 
                    <a href="/vastra/admin/add-product.php">Add Another</a> | 
                    <a href="/vastra/admin/manage-products.php">View All</a>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert-error">❌ <?= $error ?></div>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-header">
                    <h2>Saree Information</h2>
                    <p>Fill in the details below to add a new saree to your collection</p>
                </div>

                <div class="form-body">
                    <form method="POST" enctype="multipart/form-data">
                        <?php csrfField(); ?>
                        <div class="form-grid">
                            <!-- Saree Name -->
                            <div class="form-group full-width">
                                <label>Saree Name <span class="required">*</span></label>
                                <input type="text" name="name" placeholder="e.g., Kanjivaram Silk Saree" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                            </div>

                            <!-- Description -->
                            <div class="form-group full-width">
                                <label>Description</label>
                                <textarea name="description" rows="4" placeholder="Describe the saree fabric, design, occasion suitability..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                            </div>

                            <!-- Occasion -->
                            <div class="form-group">
                                <label>Occasion <span class="required">*</span></label>
                                <select name="occasion" required>
                                    <option value="">Select Occasion</option>
                                    <?php foreach ($occasions as $o): ?>
                                        <option value="<?= $o ?>" <?= ($_POST['occasion'] ?? '') == $o ? 'selected' : '' ?>><?= $o ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Fabric -->
                            <div class="form-group">
                                <label>Fabric <span class="required">*</span></label>
                                <select name="fabric" required>
                                    <option value="">Select Fabric</option>
                                    <?php foreach ($fabrics as $f): ?>
                                        <option value="<?= $f ?>" <?= ($_POST['fabric'] ?? '') == $f ? 'selected' : '' ?>><?= $f ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Color -->
                            <div class="form-group">
                                <label>Color</label>
                                <select name="color">
                                    <option value="">Select Color</option>
                                    <?php foreach ($colors as $c): ?>
                                        <option value="<?= $c ?>" <?= ($_POST['color'] ?? '') == $c ? 'selected' : '' ?>><?= $c ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Badge -->
                            <div class="form-group">
                                <label>Badge</label>
                                <select name="badge">
                                    <?php foreach ($badges as $val => $label): ?>
                                        <option value="<?= $val ?>" <?= ($_POST['badge'] ?? '') == $val ? 'selected' : '' ?>><?= $label ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Price Per Day -->
                            <div class="form-group">
                                <label>Price Per Day (₹) <span class="required">*</span></label>
                                <input type="number" name="price_per_day" placeholder="e.g., 999" value="<?= htmlspecialchars($_POST['price_per_day'] ?? '') ?>" required>
                            </div>

                            <!-- Deposit Amount -->
                            <div class="form-group">
                                <label>Deposit Amount (₹) <span class="required">*</span></label>
                                <input type="number" name="deposit_amount" placeholder="e.g., 5000" value="<?= htmlspecialchars($_POST['deposit_amount'] ?? '') ?>" required>
                            </div>

                            <!-- Image Upload -->
                            <div class="form-group full-width">
                                <label>Product Image</label>
                                <div class="image-upload-area" id="uploadArea">
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="imageInput">
                                    <div class="upload-icon">📷</div>
                                    <div class="upload-text">Click or drag image to upload</div>
                                    <div class="upload-hint">JPG, PNG or WEBP (Max 5MB)</div>
                                </div>
                                <div class="image-preview" id="imagePreview"></div>
                            </div>

                            <!-- Image URL -->
                            <div class="form-group full-width">
                                <label>OR Image URL</label>
                                <input type="text" name="image_url" placeholder="https://example.com/saree-image.jpg" value="<?= htmlspecialchars($_POST['image_url'] ?? '') ?>">
                            </div>

                            <!-- Availability -->
                            <div class="form-group full-width">
                                <div class="checkbox-group">
                                    <input type="checkbox" name="available" value="1" id="availableCheckbox" checked>
                                    <label for="availableCheckbox">Available for Rental</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="/vastra/admin/manage-products.php" class="btn-cancel">Cancel</a>
                            <button type="submit" class="btn-submit">➕ Add Saree</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
// Image preview
const imageInput = document.getElementById('imageInput');
const previewBox = document.getElementById('imagePreview');
const uploadArea = document.getElementById('uploadArea');

imageInput.addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(loadEvent) {
            previewBox.innerHTML = '<img src="' + loadEvent.target.result + '" alt="Preview">';
            previewBox.style.display = 'block';
        };
        reader.readAsDataURL(e.target.files[0]);
    } else {
        previewBox.innerHTML = '';
        previewBox.style.display = 'none';
    }
});

// Drag and drop styling
uploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    uploadArea.style.borderColor = '#C9A84C';
    uploadArea.style.background = '#FFFDF9';
});

uploadArea.addEventListener('dragleave', function(e) {
    e.preventDefault();
    uploadArea.style.borderColor = '#E8DCCC';
    uploadArea.style.background = '#FDF9F5';
});
</script>

</body>
</html>