<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
requireAdmin();

// ─── SET ACTIVE PAGE FOR SIDEBAR ───
$admin_active = 'add-product';

$error = '';
$success = '';


// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../uploads/sarees/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0750, true);
}


require_once '../includes/validation.php';


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerify();


    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $occasion = $_POST['occasion'] ?? '';
    $fabric = $_POST['fabric'] ?? '';
    $color = $_POST['color'] ?? '';
    $price = (int)($_POST['price_per_day'] ?? 0);
    $deposit = (int)($_POST['deposit_amount'] ?? 0);
    $allowed_badges = ['', 'New', 'Popular', 'Premium'];
    $badge = in_array($_POST['badge'] ?? '', $allowed_badges, true) ? ($_POST['badge'] ?? '') : '';
    $available = isset($_POST['available']) ? 1 : 0;


    if (!$name || !$occasion || !$fabric || !$price || !$deposit) {
        $error = 'Please fill all required fields.';
    } else {
        $image = '';
        
        if (!empty($_FILES['image']['name'])) {
            $file = $_FILES['image'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed     = ['jpg', 'jpeg', 'png', 'webp'];
            $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
            $dangerous   = ['php', 'php3', 'php4', 'php5', 'phtml', 'phar', 'exe', 'js', 'sh', 'bat', 'cgi', 'pl'];


            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed. Please try again.';
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $error = 'Invalid upload source.';
            } elseif (in_array($ext, $dangerous, true)) {
                $error = 'Invalid file type.';
            } else {
                $imageInfo = @getimagesize($file['tmp_name']);
                $finfo     = new finfo(FILEINFO_MIME_TYPE);
                $mimeType  = $finfo->file($file['tmp_name']);


                if (
                    in_array($ext, $allowed, true) &&
                    $file['size'] <= 5 * 1024 * 1024 &&
                    $imageInfo !== false &&
                    in_array($imageInfo['mime'], $allowedMime, true) &&
                    $mimeType === $imageInfo['mime']
                ) {
                    $safeExt     = $ext === 'jpeg' ? 'jpg' : $ext;
                    $filename    = 'saree_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
                    $destination = $uploadDir . $filename;


                    if (move_uploaded_file($file['tmp_name'], $destination)) {
                        @chmod($destination, 0644);
                        $image = $filename;
                    } else {
                        $error = 'Failed to process image.';
                    }
                } else {
                    $error = 'Invalid image file. Please upload a genuine JPG, PNG or WEBP image under 5MB.';
                }
            }
        } elseif (!empty($_POST['image_url'])) {
            $imageUrl = trim($_POST['image_url']);
            if (!validateImageUrl($imageUrl)) {
                $error = 'Invalid image URL. Use a valid http(s) link.';
            } else {
                $tmpName = tempnam(sys_get_temp_dir(), 'vastra_img_');
                if ($tmpName === false || !downloadRemoteImage($imageUrl, $tmpName)) {
                    $error = 'Unable to verify remote image URL. Please use a valid image URL or upload a file.';
                } else {
                    $imageInfo = @getimagesize($tmpName);
                    $finfo     = new finfo(FILEINFO_MIME_TYPE);
                    $mimeType  = $finfo->file($tmpName);


                    if (
                        $imageInfo !== false &&
                        in_array($imageInfo['mime'], $allowedMime, true) &&
                        $mimeType === $imageInfo['mime']
                    ) {
                        $safeExt     = str_replace('jpeg', 'jpg', image_type_to_extension($imageInfo[2], false));
                        $filename    = 'saree_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $safeExt;
                        $destination = $uploadDir . $filename;


                        if (copy($tmpName, $destination)) {
                            @chmod($destination, 0644);
                            $image = $filename;
                        } else {
                            $error = 'Failed to process remote image.';
                        }
                    } else {
                        $error = 'Remote URL does not point to a valid JPG, PNG or WEBP image.';
                    }
                }


                if (isset($tmpName) && file_exists($tmpName)) {
                    @unlink($tmpName);
                }
            }
        }
        
        if (!$error) {
            $stmt = $pdo->prepare("
                INSERT INTO sarees (name, description, occasion, fabric, color, price_per_day, deposit_amount, image, available, badge) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$name, $description, $occasion, $fabric, $color, $price, $deposit, $image, $available, $badge]);
            $success = 'Saree added successfully!';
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
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background: #F5F0EA;
            font-family: 'DM Sans', sans-serif;
        }

        /* ── ADMIN LAYOUT ── */
        .admin-wrap {
            display: grid;
            grid-template-columns: 220px 1fr;
            min-height: calc(100vh - 70px);
            background: #F5F0EA;
            gap: 0;
        }

        /* ─── SIDEBAR ─── */
        .admin-sidebar {
            background: #2C1810;
            padding: 0;
            border-right: none;
            min-height: calc(100vh - 70px);
            position: sticky;
            top: 70px;
            height: calc(100vh - 70px);
            overflow-y: auto;
        }
        .admin-sidebar::-webkit-scrollbar {
            width: 4px;
        }
        .admin-sidebar::-webkit-scrollbar-thumb {
            background: #C9A84C;
            border-radius: 4px;
        }

        .admin-sidebar .sidebar-brand {
            padding: 24px 24px 20px;
            font-family: 'Playfair Display', serif;
            font-size: 18px;
            font-weight: 700;
            color: #C9A84C;
            letter-spacing: 2px;
            border-bottom: 1px solid rgba(201,168,76,0.15);
            margin-bottom: 8px;
            background: rgba(201,168,76,0.05);
        }
        .admin-sidebar .sidebar-brand span {
            color: #8A6A5A;
            font-size: 10px;
            letter-spacing: 3px;
            display: block;
            font-weight: 400;
            font-family: 'DM Sans', sans-serif;
            margin-top: 4px;
        }

        .admin-sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 24px;
            color: #B8A090;
            text-decoration: none;
            font-size: 13px;
            font-weight: 400;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            position: relative;
        }
        .admin-sidebar a:hover {
            color: #F5F0EA;
            background: rgba(201,168,76,0.08);
        }
        .admin-sidebar a.active {
            color: #F5F0EA;
            border-left-color: #C9A84C;
            background: rgba(201,168,76,0.12);
            font-weight: 500;
        }
        .admin-sidebar a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: #C9A84C;
        }
        .admin-sidebar a svg {
            flex-shrink: 0;
            opacity: 0.6;
        }
        .admin-sidebar a:hover svg,
        .admin-sidebar a.active svg {
            opacity: 1;
        }
        .admin-sidebar .sidebar-divider {
            height: 1px;
            background: rgba(201,168,76,0.08);
            margin: 8px 24px;
        }
        .admin-sidebar .sidebar-footer {
            padding: 16px 24px;
            font-size: 11px;
            color: #6A5A4A;
            border-top: 1px solid rgba(201,168,76,0.08);
            margin-top: 8px;
        }

        /* ─── MAIN CONTENT ─── */
        .admin-content {
            padding: 28px 32px;
            background: #F5F0EA;
        }

        .admin-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 28px;
            padding-bottom: 16px;
            border-bottom: 1px solid #E8DDD2;
        }
        .admin-header h1 {
            font-family: 'Playfair Display', serif;
            font-size: 26px;
            font-weight: 600;
            color: #2C1810;
        }
        .admin-header h1 small {
            font-size: 14px;
            font-weight: 400;
            color: #8A7A6A;
            font-family: 'DM Sans', sans-serif;
        }

        .form-container {
            max-width: 1000px;
            margin: 0 auto;
        }

        .form-card {
            background: #FDFBF9;
            border: 1px solid #E8DDD2;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(44,24,16,0.06);
        }

        .form-header {
            padding: 28px 32px;
            border-bottom: 1px solid #E8DDD2;
            background: linear-gradient(135deg, #FAF6F0 0%, #F5F0EA 100%);
        }

        .form-header h2 {
            font-size: 20px;
            font-weight: 600;
            color: #2C1810;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .form-header h2 i {
            color: #C9A84C;
        }

        .form-header p {
            font-size: 13px;
            color: #8A7A6A;
            margin-top: 4px;
        }

        .form-body {
            padding: 32px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px 28px;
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
            letter-spacing: 0.5px;
            text-transform: uppercase;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .form-group label i {
            color: #C9A84C;
            font-size: 12px;
        }

        .required {
            color: #C62828;
            margin-left: 2px;
        }

        /* ─── PREMIUM INPUT STYLES ─── */
        .form-group input,
        .form-group textarea {
            padding: 12px 16px;
            border: 2px solid #E8DDD2;
            border-radius: 10px;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
            transition: all 0.3s ease;
            background: #FFFFFF;
            color: #2C1810;
            outline: none;
            width: 100%;
        }

        .form-group input:hover,
        .form-group textarea:hover {
            border-color: #D4C5B5;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #C9A84C;
            box-shadow: 0 0 0 4px rgba(201,168,76,0.12);
            transform: translateY(-1px);
        }

        .form-group input::placeholder,
        .form-group textarea::placeholder {
            color: #B8A99A;
        }

        /* ─── CUSTOM DROPDOWN STYLES ─── */
        .custom-dropdown {
            position: relative;
            width: 100%;
        }

        .custom-dropdown .dropdown-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 16px;
            border: 2px solid #E8DDD2;
            border-radius: 10px;
            background: #FFFFFF;
            cursor: pointer;
            transition: all 0.3s ease;
            min-height: 48px;
            user-select: none;
        }

        .custom-dropdown .dropdown-trigger:hover {
            border-color: #D4C5B5;
        }

        .custom-dropdown .dropdown-trigger.active {
            border-color: #C9A84C;
            box-shadow: 0 0 0 4px rgba(201,168,76,0.12);
        }

        .custom-dropdown .dropdown-trigger .selected-text {
            color: #2C1810;
            font-size: 14px;
            font-family: 'DM Sans', sans-serif;
        }

        .custom-dropdown .dropdown-trigger .selected-text.placeholder {
            color: #B8A99A;
        }

        .custom-dropdown .dropdown-trigger .dropdown-arrow {
            color: #C9A84C;
            font-size: 12px;
            transition: transform 0.3s ease;
        }

        .custom-dropdown .dropdown-trigger.active .dropdown-arrow {
            transform: rotate(180deg);
        }

        .custom-dropdown .dropdown-trigger .trigger-icon {
            margin-right: 10px;
            color: #B8A99A;
            font-size: 14px;
            transition: color 0.3s ease;
        }

        .custom-dropdown .dropdown-trigger.active .trigger-icon {
            color: #C9A84C;
        }

        .custom-dropdown .dropdown-menu {
            position: absolute;
            top: calc(100% + 8px);
            left: 0;
            width: 100%;
            background: #FFFFFF;
            border: 2px solid #E8DDD2;
            border-radius: 10px;
            box-shadow: 0 8px 32px rgba(44,24,16,0.12);
            max-height: 200px;
            overflow-y: auto;
            opacity: 0;
            visibility: hidden;
            transform: translateY(-8px) scale(0.98);
            transition: all 0.3s ease;
            z-index: 1000;
            padding: 4px 0;
        }

        .custom-dropdown .dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0) scale(1);
        }

        .custom-dropdown .dropdown-menu .dropdown-item {
            padding: 10px 16px;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
            color: #2C1810;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .custom-dropdown .dropdown-menu .dropdown-item:hover {
            background: #F5F0EA;
        }

        .custom-dropdown .dropdown-menu .dropdown-item.selected {
            background: #6B1F2A;
            color: #FFFFFF;
        }

        .custom-dropdown .dropdown-menu .dropdown-item .item-icon {
            color: #C9A84C;
            font-size: 14px;
            width: 20px;
            text-align: center;
        }

        .custom-dropdown .dropdown-menu .dropdown-item.selected .item-icon {
            color: #FFFFFF;
        }

        /* Custom scrollbar for dropdown */
        .custom-dropdown .dropdown-menu::-webkit-scrollbar {
            width: 6px;
        }

        .custom-dropdown .dropdown-menu::-webkit-scrollbar-track {
            background: #F5F0EA;
            border-radius: 4px;
        }

        .custom-dropdown .dropdown-menu::-webkit-scrollbar-thumb {
            background: #C9A84C;
            border-radius: 4px;
        }

        .custom-dropdown .dropdown-menu::-webkit-scrollbar-thumb:hover {
            background: #B89A3C;
        }

        /* ─── PREMIUM CHECKBOX ─── */
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 0;
            cursor: pointer;
        }

        .checkbox-group input[type="checkbox"] {
            appearance: none;
            -webkit-appearance: none;
            width: 20px;
            height: 20px;
            border: 2px solid #D4C5B5;
            border-radius: 6px;
            cursor: pointer;
            position: relative;
            transition: all 0.3s ease;
            flex-shrink: 0;
            background: #FFFFFF;
            margin: 0;
            outline: none;
        }

        .checkbox-group input[type="checkbox"]:hover {
            border-color: #C9A84C;
        }

        .checkbox-group input[type="checkbox"]:checked {
            background: #6B1F2A;
            border-color: #6B1F2A;
        }

        .checkbox-group input[type="checkbox"]:checked::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            color: #FFFFFF;
            font-size: 12px;
        }

        .checkbox-group input[type="checkbox"]:focus {
            box-shadow: 0 0 0 4px rgba(107,31,42,0.12);
            outline: none;
        }

        .checkbox-group label {
            margin: 0;
            cursor: pointer;
            font-size: 14px;
            color: #4A3728;
            font-weight: 500;
            text-transform: none;
            letter-spacing: 0;
        }

        /* ─── IMAGE UPLOAD ─── */
        .image-upload-area {
            border: 2px dashed #E8DDD2;
            border-radius: 12px;
            padding: 32px;
            text-align: center;
            background: #FAF6F0;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
        }

        .image-upload-area:hover {
            border-color: #C9A84C;
            background: #FDFBF9;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(44,24,16,0.06);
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
            font-size: 48px;
            margin-bottom: 8px;
            color: #C9A84C;
            display: block;
        }

        .upload-text {
            font-size: 14px;
            color: #6A5A4A;
            font-weight: 600;
        }

        .upload-hint {
            font-size: 12px;
            color: #B8A99A;
            margin-top: 4px;
        }

        .image-preview {
            margin-top: 16px;
            display: none;
        }

        .image-preview img {
            width: 120px;
            height: 120px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #C9A84C;
            box-shadow: 0 4px 12px rgba(44,24,16,0.1);
        }

        /* ─── FORM ACTIONS ─── */
        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 2px solid #E8DDD2;
        }

        .btn-submit {
            background: #6B1F2A;
            color: #FFFFFF;
            padding: 14px 36px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-submit:hover {
            background: #4A1520;
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(107,31,42,0.25);
        }

        .btn-submit:active {
            transform: translateY(0);
        }

        .btn-submit i {
            font-size: 16px;
        }

        .btn-cancel {
            background: transparent;
            color: #6A5A4A;
            padding: 14px 28px;
            border: 2px solid #E8DDD2;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #FAF6F0;
            border-color: #C9A84C;
            color: #2C1810;
            transform: translateY(-2px);
        }

        .btn-cancel i {
            font-size: 14px;
        }

        /* ─── ALERTS ─── */
        .alert-success, .alert-error {
            padding: 16px 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            font-size: 14px;
            border: 1px solid transparent;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .alert-success {
            background: #E8F5E9;
            color: #166534;
            border-color: #C6F6D5;
        }

        .alert-success i {
            font-size: 20px;
        }

        .alert-error {
            background: #FDE8E8;
            color: #B91C1C;
            border-color: #FECACA;
        }

        .alert-error i {
            font-size: 20px;
        }

        .alert-success a {
            color: #166534;
            font-weight: 600;
            text-decoration: none;
        }

        .alert-success a:hover {
            text-decoration: underline;
        }

        /* ── AI SUGGEST BUTTON ── */
        .ai-suggest-desc-btn {
            margin-top: 10px;
            background: linear-gradient(135deg, #FDFBF9, #F5F0EA);
            color: #2C1810;
            border: 2px solid #C9A84C;
            border-radius: 10px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: 'DM Sans', sans-serif;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            width: fit-content;
        }
        .ai-suggest-desc-btn:hover {
            background: #C9A84C;
            color: #2C1810;
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(201,168,76,0.3);
        }
        .ai-suggest-desc-btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none !important;
        }
        .ai-suggest-desc-btn i {
            font-size: 16px;
        }

        .ai-suggest-desc-status {
            margin-top: 8px;
            font-size: 13px;
            color: #8A6D3B;
        }

        .ai-suggest-desc-drafts {
            margin-top: 12px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .ai-suggest-desc-draft {
            background: #F5F0EA;
            border: 1px solid #E8DDD2;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 14px;
            color: #2C1810;
            line-height: 1.6;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .ai-suggest-desc-draft:hover {
            border-color: #C9A84C;
            background: #FDFBF9;
            transform: translateX(4px);
            box-shadow: 0 4px 12px rgba(44,24,16,0.06);
        }

        .ai-suggest-desc-draft-label {
            display: block;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #C9A84C;
            font-weight: 700;
            margin-bottom: 4px;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 1024px) {
            .admin-wrap {
                grid-template-columns: 1fr;
            }
            .admin-sidebar {
                display: flex;
                overflow-x: auto;
                padding: 8px 16px;
                gap: 2px;
                border-right: none;
                border-bottom: 1px solid rgba(201,168,76,0.15);
                background: #2C1810;
                min-height: auto;
                height: auto;
                position: static;
                top: 0;
            }
            .admin-sidebar .sidebar-brand {
                display: none;
            }
            .admin-sidebar a {
                white-space: nowrap;
                border-left: none;
                border-bottom: 3px solid transparent;
                padding: 10px 16px;
                font-size: 12px;
            }
            .admin-sidebar a.active {
                border-bottom-color: #C9A84C;
                border-left: none;
            }
            .admin-sidebar a.active::before {
                display: none;
            }
            .admin-sidebar .sidebar-divider,
            .admin-sidebar .sidebar-footer {
                display: none;
            }
            .admin-content {
                padding: 20px;
            }
            .admin-header h1 {
                font-size: 22px;
            }
        }

        @media (max-width: 768px) {
            .form-grid {
                grid-template-columns: 1fr;
                gap: 18px;
            }
            .form-group.full-width {
                grid-column: span 1;
            }
            .form-body {
                padding: 20px;
            }
            .form-header {
                padding: 20px 24px;
            }
            .admin-content {
                padding: 16px;
            }
            .admin-header h1 {
                font-size: 20px;
            }
            .form-actions {
                flex-direction: column;
            }
            .btn-submit,
            .btn-cancel {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 480px) {
            .admin-content {
                padding: 12px;
            }
            .form-body {
                padding: 16px;
            }
            .form-header {
                padding: 16px 18px;
            }
            .form-header h2 {
                font-size: 17px;
            }
            .form-actions {
                flex-direction: column;
            }
            .btn-submit,
            .btn-cancel {
                width: 100%;
                justify-content: center;
                padding: 12px 20px;
            }
            .image-upload-area {
                padding: 20px;
            }
            .upload-icon {
                font-size: 36px;
            }
            .form-group input,
            .form-group select,
            .form-group textarea {
                font-size: 13px;
                padding: 10px 14px;
            }
            .admin-header h1 {
                font-size: 18px;
            }
        }
    </style>
</head>
<body>

<?php include '../includes/navbar.php'; ?>

<div class="admin-wrap">

    <!-- ─── SIDEBAR ─── -->
    <?php include_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- ─── MAIN CONTENT ─── -->
    <main class="admin-content">

        <div class="admin-header">
            <h1>Add New Saree <small>· Add to collection</small></h1>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="alert-success">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?> 
                    <a href="<?= url("admin/add-product.php") ?>">Add Another</a> | 
                    <a href="<?= url("admin/manage-products.php") ?>">View All</a>
                </div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert-error">
                    <i class="fas fa-exclamation-circle"></i>
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <div class="form-card">
                <div class="form-header">
                    <h2><i class="fas fa-plus-circle"></i> Product Information</h2>
                    <p>Fill in the details below to add a new saree to your collection</p>
                </div>

                <div class="form-body">
                    <form method="POST" enctype="multipart/form-data" id="productForm">
                        <?php csrfField(); ?>
                        <div class="form-grid">
                            <!-- Saree Name -->
                            <div class="form-group full-width">
                                <label><i class="fas fa-tag"></i> Saree Name <span class="required">*</span></label>
                                <input type="text" name="name" placeholder="e.g., Kanjivaram Silk Saree" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                            </div>

                            <!-- Description -->
                            <div class="form-group full-width">
                                <label><i class="fas fa-align-left"></i> Description</label>
                                <textarea name="description" rows="4" placeholder="Describe the saree fabric, design, occasion suitability..."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>

                                <button type="button" id="aiSuggestDescBtn" class="ai-suggest-desc-btn">
                                    <i class="fas fa-wand-magic-sparkles"></i> Suggest description
                                </button>
                                <div id="aiSuggestDescStatus" class="ai-suggest-desc-status" hidden></div>
                                <div id="aiSuggestDescDrafts" class="ai-suggest-desc-drafts" hidden></div>
                            </div>

                            <script>
                            (function () {
                                var btn      = document.getElementById('aiSuggestDescBtn');
                                var status   = document.getElementById('aiSuggestDescStatus');
                                var draftsEl = document.getElementById('aiSuggestDescDrafts');
                                if (!btn) return;

                                var form = btn.closest('form');

                                function fieldValue(name) {
                                    var el = form.querySelector('[name="' + name + '"]');
                                    return el ? el.value : '';
                                }

                                btn.addEventListener('click', function () {
                                    status.hidden = false;
                                    status.textContent = 'Generating drafts…';
                                    draftsEl.hidden = true;
                                    draftsEl.innerHTML = '';
                                    btn.disabled = true;

                                    fetch('<?= url('ajax/ai-draft-description.php') ?>', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-Token': <?= json_encode(csrfToken(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
                                        },
                                        body: JSON.stringify({
                                            name: fieldValue('name'),
                                            occasion: fieldValue('occasion'),
                                            fabric: fieldValue('fabric'),
                                            color: fieldValue('color'),
                                            price_per_day: fieldValue('price_per_day')
                                        })
                                    })
                                        .then(function (r) { return r.json(); })
                                        .then(function (data) {
                                            if (!data.success) {
                                                status.textContent = data.message || 'Could not generate drafts.';
                                                return;
                                            }
                                            status.hidden = true;
                                            draftsEl.hidden = false;
                                            (data.drafts || []).forEach(function (draft, i) {
                                                var card = document.createElement('div');
                                                card.className = 'ai-suggest-desc-draft';

                                                var label = document.createElement('span');
                                                label.className = 'ai-suggest-desc-draft-label';
                                                label.textContent = 'Draft ' + (i + 1) + ' — click to use';

                                                var text = document.createElement('span');
                                                text.textContent = draft;

                                                card.appendChild(label);
                                                card.appendChild(text);
                                                card.addEventListener('click', function () {
                                                    var textarea = form.querySelector('[name="description"]');
                                                    if (textarea) textarea.value = draft;
                                                });
                                                draftsEl.appendChild(card);
                                            });
                                        })
                                        .catch(function () {
                                            status.textContent = 'Something went wrong. Please try again.';
                                        })
                                        .finally(function () {
                                            btn.disabled = false;
                                        });
                                });
                            })();
                            </script>

                            <!-- Occasion -->
                            <div class="form-group">
                                <label><i class="fas fa-calendar-day"></i> Occasion <span class="required">*</span></label>
                                <div class="custom-dropdown" data-field="occasion" data-required="true">
                                    <div class="dropdown-trigger">
                                        <span>
                                            <i class="fas fa-calendar-alt trigger-icon"></i>
                                            <span class="selected-text placeholder">Select Occasion</span>
                                        </span>
                                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                                    </div>
                                    <div class="dropdown-menu">
                                        <?php foreach ($occasions as $o): ?>
                                            <div class="dropdown-item" data-value="<?= $o ?>" <?= ($_POST['occasion'] ?? '') == $o ? 'selected' : '' ?>>
                                                <i class="fas fa-calendar-alt item-icon"></i>
                                                <?= $o ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="occasion" value="<?= htmlspecialchars($_POST['occasion'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Fabric -->
                            <div class="form-group">
                                <label><i class="fas fa-tshirt"></i> Fabric <span class="required">*</span></label>
                                <div class="custom-dropdown" data-field="fabric" data-required="true">
                                    <div class="dropdown-trigger">
                                        <span>
                                            <i class="fas fa-ribbon trigger-icon"></i>
                                            <span class="selected-text placeholder">Select Fabric</span>
                                        </span>
                                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                                    </div>
                                    <div class="dropdown-menu">
                                        <?php foreach ($fabrics as $f): ?>
                                            <div class="dropdown-item" data-value="<?= $f ?>" <?= ($_POST['fabric'] ?? '') == $f ? 'selected' : '' ?>>
                                                <i class="fas fa-ribbon item-icon"></i>
                                                <?= $f ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="fabric" value="<?= htmlspecialchars($_POST['fabric'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Color -->
                            <div class="form-group">
                                <label><i class="fas fa-palette"></i> Color</label>
                                <div class="custom-dropdown" data-field="color">
                                    <div class="dropdown-trigger">
                                        <span>
                                            <i class="fas fa-circle trigger-icon" id="colorTriggerIcon" style="color: <?= htmlspecialchars($_POST['color'] ?? '#B8A99A') ?>;"></i>
                                            <span class="selected-text <?= empty($_POST['color']) ? 'placeholder' : '' ?>"><?= htmlspecialchars($_POST['color'] ?? 'Select Color') ?></span>
                                        </span>
                                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                                    </div>
                                    <div class="dropdown-menu">
                                        <?php foreach ($colors as $c): ?>
                                            <div class="dropdown-item" data-value="<?= $c ?>" <?= ($_POST['color'] ?? '') == $c ? 'selected' : '' ?>>
                                                <i class="fas fa-circle item-icon" style="color: <?= $c ?>;"></i>
                                                <?= $c ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="color" value="<?= htmlspecialchars($_POST['color'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Badge -->
                            <div class="form-group">
                                <label><i class="fas fa-star"></i> Badge</label>
                                <div class="custom-dropdown" data-field="badge">
                                    <div class="dropdown-trigger">
                                        <span>
                                            <i class="fas fa-award trigger-icon"></i>
                                            <span class="selected-text <?= empty($_POST['badge']) ? 'placeholder' : '' ?>"><?= htmlspecialchars($_POST['badge'] ?? 'None') ?></span>
                                        </span>
                                        <i class="fas fa-chevron-down dropdown-arrow"></i>
                                    </div>
                                    <div class="dropdown-menu">
                                        <?php foreach ($badges as $val => $label): ?>
                                            <div class="dropdown-item" data-value="<?= $val ?>" <?= ($_POST['badge'] ?? '') == $val ? 'selected' : '' ?>>
                                                <i class="fas fa-award item-icon"></i>
                                                <?= $label ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <input type="hidden" name="badge" value="<?= htmlspecialchars($_POST['badge'] ?? '') ?>">
                                </div>
                            </div>

                            <!-- Price Per Day -->
                            <div class="form-group">
                                <label><i class="fas fa-indian-rupee-sign"></i> Price Per Day <span class="required">*</span></label>
                                <input type="number" name="price_per_day" placeholder="e.g., 999" value="<?= htmlspecialchars($_POST['price_per_day'] ?? '') ?>" required>
                            </div>

                            <!-- Deposit Amount -->
                            <div class="form-group">
                                <label><i class="fas fa-shield-alt"></i> Deposit Amount <span class="required">*</span></label>
                                <input type="number" name="deposit_amount" placeholder="e.g., 5000" value="<?= htmlspecialchars($_POST['deposit_amount'] ?? '') ?>" required>
                            </div>

                            <!-- Image Upload -->
                            <div class="form-group full-width">
                                <label><i class="fas fa-image"></i> Product Image</label>
                                <div class="image-upload-area" id="uploadArea">
                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp" id="imageInput">
                                    <span class="upload-icon">
                                        <i class="fas fa-cloud-upload-alt"></i>
                                    </span>
                                    <div class="upload-text">Click or drag image to upload</div>
                                    <div class="upload-hint">JPG, PNG or WEBP (Max 5MB)</div>
                                </div>
                                <div class="image-preview" id="imagePreview"></div>
                            </div>

                            <!-- Image URL -->
                            <div class="form-group full-width">
                                <label><i class="fas fa-link"></i> OR Image URL</label>
                                <input type="text" name="image_url" placeholder="https://example.com/saree-image.jpg" value="<?= htmlspecialchars($_POST['image_url'] ?? '') ?>">
                            </div>

                            <!-- Availability -->
                            <div class="form-group full-width">
                                <div class="checkbox-group">
                                    <input type="checkbox" name="available" value="1" id="availableCheckbox" checked>
                                    <label for="availableCheckbox"><i class="fas fa-check-circle" style="color: #6B1F2A;"></i> Available for Rental</label>
                                </div>
                            </div>
                        </div>

                        <div class="form-actions">
                            <a href="<?= url("admin/manage-products.php") ?>" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-plus"></i> Add Saree
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
// ─── CUSTOM DROPDOWN FUNCTIONALITY ───
document.addEventListener('DOMContentLoaded', function() {
    const dropdowns = document.querySelectorAll('.custom-dropdown');
    
    dropdowns.forEach(dropdown => {
        const trigger = dropdown.querySelector('.dropdown-trigger');
        const menu = dropdown.querySelector('.dropdown-menu');
        const items = dropdown.querySelectorAll('.dropdown-item');
        const hiddenInput = dropdown.querySelector('input[type="hidden"]');
        const selectedText = dropdown.querySelector('.selected-text');
        const triggerIcon = dropdown.querySelector('.trigger-icon');
        
        // Set initial value if selected
        let initialValue = hiddenInput.value;
        if (initialValue) {
            items.forEach(item => {
                if (item.dataset.value === initialValue) {
                    item.classList.add('selected');
                    selectedText.textContent = item.textContent.trim();
                    selectedText.classList.remove('placeholder');
                    
                    // Update icon for color dropdown
                    if (triggerIcon && triggerIcon.id === 'colorTriggerIcon') {
                        const color = initialValue.toLowerCase();
                        const colorMap = {
                            'red': '#DC2626',
                            'maroon': '#800000',
                            'blue': '#2563EB',
                            'green': '#16A34A',
                            'pink': '#EC4899',
                            'yellow': '#EAB308',
                            'purple': '#7C3AED',
                            'gold': '#D4A017',
                            'white': '#FFFFFF',
                            'orange': '#EA580C',
                            'black': '#1A1A1A'
                        };
                        if (colorMap[color]) {
                            triggerIcon.style.color = colorMap[color];
                            if (color === 'white') {
                                triggerIcon.style.textShadow = '0 0 4px rgba(0,0,0,0.4)';
                            }
                        }
                    }
                }
            });
        }
        
        // Toggle dropdown
        trigger.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = menu.classList.contains('show');
            
            // Close all other dropdowns
            document.querySelectorAll('.custom-dropdown .dropdown-menu.show').forEach(m => {
                if (m !== menu) {
                    m.classList.remove('show');
                    m.closest('.custom-dropdown').querySelector('.dropdown-trigger').classList.remove('active');
                }
            });
            
            menu.classList.toggle('show');
            trigger.classList.toggle('active');
        });
        
        // Select item
        items.forEach(item => {
            item.addEventListener('click', function(e) {
                const value = this.dataset.value;
                const text = this.textContent.trim();
                
                // Update selected state
                items.forEach(i => i.classList.remove('selected'));
                this.classList.add('selected');
                
                // Update trigger text
                selectedText.textContent = text;
                selectedText.classList.remove('placeholder');
                
                // Update hidden input
                hiddenInput.value = value;
                
                // Update icon for color dropdown
                if (triggerIcon && triggerIcon.id === 'colorTriggerIcon') {
                    const color = value.toLowerCase();
                    const colorMap = {
                        'red': '#DC2626',
                        'maroon': '#800000',
                        'blue': '#2563EB',
                        'green': '#16A34A',
                        'pink': '#EC4899',
                        'yellow': '#EAB308',
                        'purple': '#7C3AED',
                        'gold': '#D4A017',
                        'white': '#FFFFFF',
                        'orange': '#EA580C',
                        'black': '#1A1A1A'
                    };
                    if (colorMap[color]) {
                        triggerIcon.style.color = colorMap[color];
                        if (color === 'white') {
                            triggerIcon.style.textShadow = '0 0 4px rgba(0,0,0,0.4)';
                        } else {
                            triggerIcon.style.textShadow = 'none';
                        }
                    }
                }
                
                // Close dropdown
                menu.classList.remove('show');
                trigger.classList.remove('active');
            });
        });
    });
    
    // Close dropdowns when clicking outside
    document.addEventListener('click', function() {
        document.querySelectorAll('.custom-dropdown .dropdown-menu.show').forEach(menu => {
            menu.classList.remove('show');
            menu.closest('.custom-dropdown').querySelector('.dropdown-trigger').classList.remove('active');
        });
    });
});

// ─── IMAGE PREVIEW ───
const imageInput = document.getElementById('imageInput');
const previewBox = document.getElementById('imagePreview');
const uploadArea = document.getElementById('uploadArea');

if (imageInput && previewBox && uploadArea) {
    imageInput.addEventListener('change', function(e) {
        if (e.target.files && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = function(loadEvent) {
                previewBox.innerHTML = '<img src="' + loadEvent.target.result + '" alt="Preview">';
                previewBox.style.display = 'block';
                uploadArea.querySelector('.upload-icon').innerHTML = '<i class="fas fa-check-circle" style="color:#166534;"></i>';
                uploadArea.querySelector('.upload-text').textContent = 'Image uploaded successfully!';
            };
            reader.readAsDataURL(e.target.files[0]);
        } else {
            previewBox.innerHTML = '';
            previewBox.style.display = 'none';
            uploadArea.querySelector('.upload-icon').innerHTML = '<i class="fas fa-cloud-upload-alt"></i>';
            uploadArea.querySelector('.upload-text').textContent = 'Click or drag image to upload';
        }
    });

    uploadArea.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.style.borderColor = '#C9A84C';
        this.style.background = '#FDFBF9';
        this.style.transform = 'scale(1.02)';
    });

    uploadArea.addEventListener('dragleave', function(e) {
        e.preventDefault();
        this.style.borderColor = '#E8DDD2';
        this.style.background = '#FAF6F0';
        this.style.transform = 'scale(1)';
    });

    uploadArea.addEventListener('drop', function(e) {
        e.preventDefault();
        this.style.borderColor = '#E8DDD2';
        this.style.background = '#FAF6F0';
        this.style.transform = 'scale(1)';
    });
}
</script>

</body>
</html>