<?php
ob_start(); // buffer all output so JSON responses stay clean

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$admin_active = 'newsletter';
$message = '';
$message_type = '';

// ─── HANDLE DELETE ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    ob_clean(); // discard any accidental output before JSON
    header('Content-Type: application/json');

    $delete_id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($delete_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid newsletter ID.']);
        exit;
    }
    try {
        $stmt = $pdo->prepare("DELETE FROM newsletter_posts WHERE id = ?");
        $stmt->execute([$delete_id]);
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Newsletter deleted successfully.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Newsletter not found.']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

// ─── HANDLE SEND ───
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send') {
    $subject = trim($_POST['subject'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $collection_name = trim($_POST['collection_name'] ?? '');
    $send_to = $_POST['send_to'] ?? 'all';
    $is_public = isset($_POST['is_public']) ? 1 : 0;

    if (empty($subject)) {
        $message = 'Please enter a subject line.';
        $message_type = 'error';
    } elseif (empty($content)) {
        $message = 'Please enter the newsletter content.';
        $message_type = 'error';
    } else {
        if ($send_to === 'all') {
            $stmt = $pdo->prepare("SELECT email FROM newsletter_subscribers WHERE status = 'active'");
        } else {
            $stmt = $pdo->prepare("SELECT email FROM newsletter_subscribers WHERE status = 'active' AND subscribed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
        }
        $stmt->execute();
        $subscribers = $stmt->fetchAll();
        $total_sent = count($subscribers);

        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_posts (id INT AUTO_INCREMENT PRIMARY KEY, subject VARCHAR(255) NOT NULL, content TEXT NOT NULL, collection_name VARCHAR(255), excerpt VARCHAR(500), is_public TINYINT(1) DEFAULT 1, sent_to VARCHAR(50) DEFAULT 'all', total_sent INT DEFAULT 0, view_count INT DEFAULT 0, sent_at DATETIME NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_public (is_public, sent_at))");
        } catch (PDOException $e) {}

        try {
            $excerpt = strip_tags($content);
            $excerpt = substr($excerpt, 0, 200) . (strlen($excerpt) > 200 ? '...' : '');
            $stmt = $pdo->prepare("INSERT INTO newsletter_posts (subject, content, collection_name, excerpt, is_public, sent_to, total_sent, sent_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
            $stmt->execute([$subject, $content, $collection_name, $excerpt, $is_public, $send_to, $total_sent]);
            $message = "✅ Newsletter sent successfully to {$total_sent} subscribers!" . ($is_public ? " Published publicly." : "");
            $message_type = 'success';
            $_POST = [];
        } catch (PDOException $e) {
            $message = 'Error saving newsletter: ' . $e->getMessage();
            $message_type = 'error';
        }
    }
}

$stmt = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'");
$total_active = $stmt->fetchColumn();
$stmt = $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active' AND subscribed_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$new_last_month = $stmt->fetchColumn();

try {
    $stmt = $pdo->prepare("SELECT id, subject, collection_name, sent_to, total_sent, sent_at, is_public FROM newsletter_posts ORDER BY sent_at DESC LIMIT 10");
    $stmt->execute();
    $sent_newsletters = $stmt->fetchAll();
} catch (PDOException $e) {
    $sent_newsletters = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Send Newsletter — VASTRA Admin</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset("favicon.svg") ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,500;1,600;1,700&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;1,300;1,400&family=DM+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= url("css/style.css") ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ─── RESET & BASE ─── */
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #F8F5F0; font-family: 'DM Sans', sans-serif; color: #2C1215; }

        /* ─── LAYOUT ─── */
        .admin-wrap { display: grid; grid-template-columns: 240px 1fr; min-height: calc(100vh - 70px); }

        /* ─── SIDEBAR ─── */
        .admin-sidebar { background: #1A0A0C; padding: 0; border-right: 1px solid rgba(201,168,76,0.06); min-height: calc(100vh - 70px); position: sticky; top: 70px; height: calc(100vh - 70px); overflow-y: auto; }
        .admin-sidebar::-webkit-scrollbar { width: 4px; }
        .admin-sidebar::-webkit-scrollbar-thumb { background: #C9A84C; border-radius: 4px; }
        .admin-sidebar .sidebar-brand { padding: 28px 24px 24px; font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: #C9A84C; letter-spacing: 3px; border-bottom: 1px solid rgba(201,168,76,0.08); margin-bottom: 8px; }
        .admin-sidebar .sidebar-brand span { color: rgba(255,255,255,0.25); font-size: 9px; letter-spacing: 4px; display: block; font-weight: 400; font-family: 'DM Sans', sans-serif; margin-top: 4px; }
        .admin-sidebar a { display: flex; align-items: center; gap: 12px; padding: 11px 24px; color: rgba(255,255,255,0.45); text-decoration: none; font-size: 13px; font-weight: 400; transition: all 0.25s ease; border-left: 3px solid transparent; position: relative; font-family: 'DM Sans', sans-serif; }
        .admin-sidebar a:hover { color: rgba(255,255,255,0.85); background: rgba(201,168,76,0.05); }
        .admin-sidebar a.active { color: #FFFFFF; border-left-color: #C9A84C; background: rgba(201,168,76,0.08); font-weight: 500; }
        .admin-sidebar a svg { flex-shrink: 0; opacity: 0.4; transition: opacity 0.25s ease; }
        .admin-sidebar a:hover svg, .admin-sidebar a.active svg { opacity: 0.8; }
        .admin-sidebar .sidebar-divider { height: 1px; background: rgba(201,168,76,0.06); margin: 8px 24px; }
        .admin-sidebar .sidebar-footer { padding: 20px 24px; font-size: 10px; color: rgba(255,255,255,0.12); border-top: 1px solid rgba(201,168,76,0.06); margin-top: 8px; font-family: 'DM Sans', sans-serif; letter-spacing: 1px; }

        /* ─── CONTENT ─── */
        .admin-content { padding: 36px 40px 60px; background: #F8F5F0; }
        .admin-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; padding-bottom: 20px; border-bottom: 1px solid rgba(201,168,76,0.12); flex-wrap: wrap; gap: 16px; }
        .admin-header h1 { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 600; color: #2C1215; letter-spacing: 1px; }
        .admin-header h1 small { font-size: 16px; font-weight: 400; color: #8A7A6A; font-family: 'DM Sans', sans-serif; }
        .btn-back { display: inline-flex; align-items: center; gap: 6px; padding: 9px 20px; background: transparent; color: #8A7A6A; border: 1px solid #E8E0D8; border-radius: 10px; text-decoration: none; font-size: 12px; font-weight: 500; transition: all 0.25s ease; font-family: 'DM Sans', sans-serif; letter-spacing: 0.3px; }
        .btn-back:hover { border-color: #C9A84C; color: #2C1215; background: rgba(201,168,76,0.04); }

        /* ─── STATS ─── */
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; margin-bottom: 32px; }
        .stat { background: #FFFFFF; border-radius: 16px; padding: 22px 24px; border: 1px solid rgba(201,168,76,0.08); box-shadow: 0 2px 16px rgba(44,18,21,0.04); position: relative; overflow: hidden; }
        .stat::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px; background: linear-gradient(90deg, #C9A84C, transparent); opacity: 0; transition: opacity 0.3s ease; }
        .stat:hover::before { opacity: 1; }
        .stat .number { font-family: 'Playfair Display', serif; font-size: 2rem; font-weight: 700; color: #2C1215; display: block; }
        .stat .label { font-size: 10px; color: #8A7A6A; text-transform: uppercase; letter-spacing: 1.5px; font-weight: 500; margin-top: 4px; font-family: 'DM Sans', sans-serif; }

        /* ─── FORM CARD ─── */
        .form-card { background: #FFFFFF; border-radius: 20px; border: 1px solid rgba(201,168,76,0.08); padding: 36px 40px; box-shadow: 0 4px 24px rgba(44,18,21,0.05); margin-bottom: 28px; }
        .form-card-header { display: flex; align-items: flex-start; gap: 16px; margin-bottom: 28px; padding-bottom: 24px; border-bottom: 1px solid rgba(201,168,76,0.08); }
        .form-card-icon { width: 48px; height: 48px; background: rgba(201,168,76,0.08); border-radius: 14px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .form-card-header h2 { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 600; color: #2C1215; margin-bottom: 4px; }
        .form-card-header .sub { color: #8A7A6A; font-size: 13px; font-weight: 300; font-family: 'Cormorant Garamond', serif; font-style: italic; font-size: 15px; }

        /* ─── FORM FIELDS ─── */
        .form-group { margin-bottom: 22px; }
        .form-group label { display: flex; align-items: center; gap: 4px; font-size: 11px; font-weight: 600; color: #4A3728; margin-bottom: 8px; letter-spacing: 0.8px; text-transform: uppercase; font-family: 'DM Sans', sans-serif; }
        .form-group label .required { color: #C9A84C; }
        .field-hint { font-size: 11px; color: #A89888; font-weight: 300; margin-top: 5px; }

        .form-input { width: 100%; padding: 13px 16px; border: 1.5px solid #E8E0D8; border-radius: 12px; font-size: 14px; font-family: 'DM Sans', sans-serif; transition: all 0.2s ease; background: #FDFAF6; color: #2C1215; }
        .form-input:focus { outline: none; border-color: #C9A84C; box-shadow: 0 0 0 4px rgba(201,168,76,0.07); background: #FFFFFF; }
        .form-input::placeholder { color: #C2B6A8; }
        textarea.form-input { min-height: 200px; resize: vertical; line-height: 1.7; }

        /* ─── PREMIUM CUSTOM SELECT ─── */
        .select-wrapper { position: relative; }
        .select-wrapper select { display: none; }

        .custom-select { position: relative; cursor: pointer; user-select: none; }
        .custom-select__trigger { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 13px 16px; border: 1.5px solid #E8E0D8; border-radius: 12px; background: #FDFAF6; color: #2C1215; font-size: 14px; font-family: 'DM Sans', sans-serif; font-weight: 400; transition: all 0.25s ease; }
        .custom-select__trigger:hover { border-color: #C9A84C; background: #FFFFFF; }
        .custom-select.open .custom-select__trigger { border-color: #C9A84C; box-shadow: 0 0 0 4px rgba(201,168,76,0.07); background: #FFFFFF; border-bottom-left-radius: 0; border-bottom-right-radius: 0; border-bottom-color: transparent; }

        .custom-select__trigger-content { display: flex; align-items: center; gap: 10px; }
        .custom-select__trigger-icon { width: 32px; height: 32px; background: rgba(201,168,76,0.08); border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
        .custom-select__trigger-text .main { font-size: 13px; font-weight: 500; color: #2C1215; display: block; line-height: 1.2; }
        .custom-select__trigger-text .sub { font-size: 11px; color: #C9A84C; font-weight: 600; display: block; margin-top: 1px; letter-spacing: 0.3px; }

        .custom-select__arrow { width: 18px; height: 18px; color: #A89888; transition: transform 0.25s ease; flex-shrink: 0; }
        .custom-select.open .custom-select__arrow { transform: rotate(180deg); color: #C9A84C; }

        .custom-select__options { position: absolute; top: 100%; left: 0; right: 0; background: #FFFFFF; border: 1.5px solid #C9A84C; border-top: none; border-radius: 0 0 12px 12px; box-shadow: 0 16px 48px rgba(44,18,21,0.1); z-index: 100; overflow: hidden; opacity: 0; transform: translateY(-8px); pointer-events: none; transition: opacity 0.2s ease, transform 0.2s ease; }
        .custom-select.open .custom-select__options { opacity: 1; transform: translateY(0); pointer-events: all; }

        .custom-select__option { display: flex; align-items: center; gap: 12px; padding: 13px 16px; cursor: pointer; transition: background 0.15s ease; border-bottom: 1px solid rgba(201,168,76,0.06); }
        .custom-select__option:last-child { border-bottom: none; }
        .custom-select__option:hover { background: #FAF6EF; }
        .custom-select__option.selected { background: rgba(201,168,76,0.06); }

        .option-icon { width: 34px; height: 34px; background: rgba(201,168,76,0.06); border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 15px; flex-shrink: 0; transition: background 0.15s ease; }
        .custom-select__option:hover .option-icon, .custom-select__option.selected .option-icon { background: rgba(201,168,76,0.12); }

        .option-text .main { font-size: 13px; font-weight: 500; color: #2C1215; display: block; }
        .option-text .count { font-size: 11px; color: #C9A84C; font-weight: 600; display: block; margin-top: 1px; }

        .option-check { width: 18px; height: 18px; margin-left: auto; color: #C9A84C; opacity: 0; flex-shrink: 0; }
        .custom-select__option.selected .option-check { opacity: 1; }

        /* ─── PREMIUM TOGGLE ─── */
        .toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 14px 18px; background: #FDFAF6; border: 1.5px solid #E8E0D8; border-radius: 12px; transition: all 0.25s ease; cursor: pointer; }
        .toggle-row:hover { border-color: rgba(201,168,76,0.4); background: #FFFFFF; }
        .toggle-row-text .title { font-size: 13px; font-weight: 500; color: #2C1215; }
        .toggle-row-text .desc { font-size: 11px; color: #A89888; margin-top: 2px; }
        .toggle-switch { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
        .toggle-switch input { display: none; }
        .toggle-track { display: block; width: 44px; height: 24px; background: #E8E0D8; border-radius: 100px; transition: background 0.25s ease; cursor: pointer; position: relative; }
        .toggle-track::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; background: #FFFFFF; border-radius: 50%; transition: transform 0.25s ease; box-shadow: 0 2px 6px rgba(44,18,21,0.15); }
        .toggle-switch input:checked + .toggle-track { background: #C9A84C; }
        .toggle-switch input:checked + .toggle-track::after { transform: translateX(20px); }

        /* ─── FORM LAYOUT ─── */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
        .form-actions { display: flex; gap: 12px; margin-top: 28px; padding-top: 24px; border-top: 1px solid rgba(201,168,76,0.08); }

        /* ─── BUTTONS ─── */
        .btn-primary { padding: 13px 32px; background: #2C1215; color: #C9A84C; border: none; border-radius: 11px; font-size: 13px; font-weight: 600; font-family: 'DM Sans', sans-serif; cursor: pointer; transition: all 0.3s ease; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 8px; }
        .btn-primary:hover { background: #1A0A0C; transform: translateY(-2px); box-shadow: 0 10px 32px rgba(44,18,21,0.14); }
        .btn-secondary { padding: 13px 28px; background: transparent; color: #8A7A6A; border: 1.5px solid #E8E0D8; border-radius: 11px; font-size: 13px; font-weight: 500; font-family: 'DM Sans', sans-serif; cursor: pointer; transition: all 0.25s ease; display: inline-flex; align-items: center; gap: 8px; }
        .btn-secondary:hover { border-color: #C9A84C; color: #2C1215; background: rgba(201,168,76,0.04); }
        .btn-gold { padding: 13px 32px; background: linear-gradient(135deg, #C9A84C 0%, #D4B85C 50%, #C9A84C 100%); color: #1A0A0C; border: none; border-radius: 11px; font-size: 13px; font-weight: 700; font-family: 'DM Sans', sans-serif; cursor: pointer; transition: all 0.3s ease; letter-spacing: 0.5px; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 20px rgba(201,168,76,0.25); }
        .btn-gold:hover { transform: translateY(-2px); box-shadow: 0 10px 32px rgba(201,168,76,0.35); }

        /* ─── AI SECTION ─── */
        .ai-section { margin-top: 12px; }
        .ai-suggest-btn { background: linear-gradient(135deg, #1A0A0C, #2C1215); color: #C9A84C; border: 1px solid rgba(201,168,76,0.25); border-radius: 10px; padding: 10px 20px; font-size: 12px; font-weight: 600; cursor: pointer; transition: all 0.25s ease; font-family: 'DM Sans', sans-serif; display: inline-flex; align-items: center; gap: 8px; letter-spacing: 0.4px; }
        .ai-suggest-btn:hover { background: linear-gradient(135deg, #2C1215, #3D1A1E); border-color: rgba(201,168,76,0.5); transform: translateY(-1px); box-shadow: 0 6px 20px rgba(44,18,21,0.15); }
        .ai-suggest-btn:disabled { opacity: 0.5; cursor: default; transform: none; box-shadow: none; }
        .spinner { display: none; width: 14px; height: 14px; border: 2px solid rgba(201,168,76,0.3); border-top-color: #C9A84C; border-radius: 50%; animation: spin 0.8s linear infinite; }
        .ai-suggest-btn.loading .spinner { display: inline-block; }
        .ai-suggest-btn.loading .btn-text { display: none; }
        @keyframes spin { to { transform: rotate(360deg); } }
        .ai-status { margin-top: 8px; font-size: 12px; color: #A89888; font-family: 'DM Sans', sans-serif; display: flex; align-items: center; gap: 6px; }
        .ai-drafts { margin-top: 14px; display: flex; flex-direction: column; gap: 10px; }
        .ai-draft { background: linear-gradient(135deg, #FAF6EF, #F5F0E8); border: 1px solid rgba(201,168,76,0.15); border-radius: 12px; padding: 16px 18px; font-size: 13px; color: #2C1810; line-height: 1.7; cursor: pointer; transition: all 0.2s ease; font-family: 'DM Sans', sans-serif; position: relative; overflow: hidden; }
        .ai-draft::before { content: ''; position: absolute; top: 0; left: 0; bottom: 0; width: 3px; background: #C9A84C; }
        .ai-draft:hover { border-color: rgba(201,168,76,0.4); background: linear-gradient(135deg, #FDFAF6, #FAF6EF); transform: translateY(-1px); box-shadow: 0 4px 16px rgba(201,168,76,0.1); }
        .draft-label { display: block; font-size: 9px; text-transform: uppercase; letter-spacing: 1.5px; color: #C9A84C; font-weight: 700; margin-bottom: 6px; }
        .use-hint { font-size: 10px; color: #A89888; margin-top: 6px; display: block; }

        /* ─── ALERT ─── */
        .alert { padding: 14px 18px; border-radius: 12px; margin-bottom: 24px; font-size: 13.5px; display: flex; align-items: flex-start; gap: 10px; font-family: 'DM Sans', sans-serif; }
        .alert-success { background: linear-gradient(135deg, #F0F5EA, #EAF3E0); border: 1px solid rgba(90,140,60,0.15); color: #2C4020; }
        .alert-error { background: linear-gradient(135deg, #FDF0F0, #FAE8E8); border: 1px solid rgba(107,31,42,0.15); color: #6B1F2A; }

        /* ─── RECENT CARD ─── */
        .recent-card { background: #FFFFFF; border-radius: 20px; border: 1px solid rgba(201,168,76,0.08); padding: 28px 32px; box-shadow: 0 4px 24px rgba(44,18,21,0.05); }
        .recent-card-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid rgba(201,168,76,0.08); }
        .recent-card-header h3 { font-family: 'Playfair Display', serif; font-size: 18px; font-weight: 600; color: #2C1215; }
        .recent-count { font-size: 11px; color: #A89888; background: rgba(201,168,76,0.06); padding: 3px 10px; border-radius: 20px; font-weight: 500; }
        .recent-list { list-style: none; padding: 0; }
        .recent-list li { display: grid; grid-template-columns: 1fr auto; align-items: center; gap: 16px; padding: 14px 0; border-bottom: 1px solid rgba(201,168,76,0.05); transition: background 0.15s ease; }
        .recent-list li:last-child { border-bottom: none; padding-bottom: 0; }
        .recent-list .nl-info .subject { color: #2C1215; font-weight: 500; font-size: 13.5px; display: block; margin-bottom: 4px; }
        .recent-list .nl-info .nl-meta { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
        .recent-list .nl-meta .badge { padding: 2px 10px; border-radius: 20px; font-size: 10px; font-weight: 600; letter-spacing: 0.3px; }
        .badge-public { background: rgba(201,168,76,0.1); color: #9A7A2C; }
        .badge-all { background: rgba(44,18,21,0.05); color: #8A7A6A; }
        .nl-meta .sent { font-size: 11px; color: #C9A84C; font-weight: 600; }
        .nl-meta .date { font-size: 11px; color: #A89888; }

        /* ─── DELETE BUTTON ─── */
        .btn-delete { background: transparent; border: 1.5px solid transparent; color: #C2B6A8; cursor: pointer; padding: 7px 9px; border-radius: 9px; transition: all 0.2s ease; display: inline-flex; align-items: center; justify-content: center; }
        .btn-delete:hover { color: #6B1F2A; background: rgba(107,31,42,0.06); border-color: rgba(107,31,42,0.12); transform: scale(1.05); }
        .btn-delete svg { width: 15px; height: 15px; }

        /* ─── MODAL ─── */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(26,10,12,0.65); backdrop-filter: blur(6px); z-index: 9999; align-items: center; justify-content: center; }
        .modal-overlay.active { display: flex; animation: fadeIn 0.2s ease; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal { background: #FFFFFF; border-radius: 24px; padding: 44px 48px; max-width: 440px; width: 90%; box-shadow: 0 32px 100px rgba(0,0,0,0.2), 0 0 0 1px rgba(201,168,76,0.08); text-align: center; animation: slideUp 0.25s ease; }
        @keyframes slideUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
        .modal-badge { width: 60px; height: 60px; background: rgba(107,31,42,0.06); border-radius: 18px; display: flex; align-items: center; justify-content: center; margin: 0 auto 18px; font-size: 28px; }
        .modal h3 { font-family: 'Playfair Display', serif; font-size: 1.4rem; font-weight: 600; color: #2C1215; margin-bottom: 8px; }
        .modal p { color: #8A7A6A; font-size: 0.875rem; line-height: 1.7; margin-bottom: 28px; font-weight: 300; }
        .modal .actions { display: flex; gap: 10px; }
        .modal .btn-cancel { flex: 1; padding: 12px 20px; background: transparent; color: #8A7A6A; border: 1.5px solid #E8E0D8; border-radius: 11px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s ease; font-family: 'DM Sans', sans-serif; }
        .modal .btn-cancel:hover { border-color: #C9A84C; color: #2C1215; }
        .modal .btn-confirm-del { flex: 1; padding: 12px 20px; background: linear-gradient(135deg, #6B1F2A, #4A1520); color: #FFFFFF; border: none; border-radius: 11px; font-size: 13px; font-weight: 600; cursor: pointer; transition: all 0.2s ease; font-family: 'DM Sans', sans-serif; display: flex; align-items: center; justify-content: center; gap: 8px; }
        .modal .btn-confirm-del:hover { background: linear-gradient(135deg, #4A1520, #3D0F18); transform: translateY(-1px); box-shadow: 0 6px 20px rgba(107,31,42,0.2); }
        .modal .btn-confirm-del:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }

        /* ─── TOAST ─── */
        .toast { position: fixed; bottom: 28px; right: 28px; padding: 14px 22px; border-radius: 14px; font-weight: 500; box-shadow: 0 12px 40px rgba(0,0,0,0.15); z-index: 9998; display: none; font-family: 'DM Sans', sans-serif; font-size: 13px; max-width: 380px; display: none; align-items: center; gap: 10px; animation: toastIn 0.3s ease; }
        @keyframes toastIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .toast.show { display: flex; }
        .toast.success { background: #2C1215; color: #C9A84C; border: 1px solid rgba(201,168,76,0.2); }
        .toast.error { background: linear-gradient(135deg, #4A1520, #6B1F2A); color: #FFFFFF; }

        /* ─── RESPONSIVE ─── */
        @media (max-width: 1024px) {
            .admin-wrap { grid-template-columns: 1fr; }
            .admin-sidebar { display: flex; overflow-x: auto; padding: 8px 16px; gap: 2px; border-right: none; border-bottom: 1px solid rgba(201,168,76,0.08); min-height: auto; height: auto; position: static; top: 0; }
            .admin-sidebar .sidebar-brand, .admin-sidebar .sidebar-divider, .admin-sidebar .sidebar-footer { display: none; }
            .admin-sidebar a { white-space: nowrap; border-left: none; border-bottom: 3px solid transparent; padding: 10px 16px; font-size: 12px; }
            .admin-sidebar a.active { border-bottom-color: #C9A84C; border-left: none; background: transparent; }
            .admin-sidebar a.active::before { display: none; }
            .admin-content { padding: 24px 20px; }
        }
        @media (max-width: 768px) {
            .stats { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .form-card { padding: 24px 20px; }
            .form-row { grid-template-columns: 1fr; }
            .form-actions { flex-direction: column; }
            .form-actions button { width: 100%; justify-content: center; }
            .modal { padding: 28px 24px; }
            .modal .actions { flex-direction: column; }
        }
        @media (max-width: 480px) {
            .stats { grid-template-columns: 1fr; }
            .admin-header h1 { font-size: 20px; }
            .form-card { padding: 18px 16px; }
        }
    </style>
</head>
<body>

<?php include __DIR__ . '/../includes/navbar.php'; ?>

<div class="admin-wrap">

    <!-- ─── SIDEBAR ─── -->
    <?php include_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- ─── MAIN ─── -->
    <main class="admin-content">

        <div class="admin-header">
            <h1>Send Newsletter <small>· Compose and broadcast</small></h1>
            <a href="<?= url('admin/dashboard.php') ?>" class="btn-back">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
                Dashboard
            </a>
        </div>

        <!-- Stats -->
        <div class="stats">
            <div class="stat">
                <span class="number"><?= number_format($total_active) ?></span>
                <span class="label">Active Subscribers</span>
            </div>
            <div class="stat">
                <span class="number"><?= number_format($new_last_month) ?></span>
                <span class="label">New (30 Days)</span>
            </div>
            <div class="stat">
                <span class="number"><?= count($sent_newsletters) ?></span>
                <span class="label">Sent Campaigns</span>
            </div>
            <div class="stat">
                <span class="number"><?= date('M Y') ?></span>
                <span class="label">Current Month</span>
            </div>
        </div>

        <!-- Compose Form -->
        <div class="form-card">
            <div class="form-card-header">
                <div class="form-card-icon">✍️</div>
                <div>
                    <h2>Compose Newsletter</h2>
                    <p class="sub">Craft a collection update or announcement for your subscribers</p>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?= $message_type ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="newsletterForm">
                <input type="hidden" name="action" value="send">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

                <div class="form-group">
                    <label>Collection Name <span class="required">✦</span></label>
                    <input type="text" class="form-input" id="collectionName" name="collection_name"
                        placeholder="e.g., Spring Wedding Collection 2024"
                        value="<?= htmlspecialchars($_POST['collection_name'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Subject Line <span class="required">✦</span></label>
                    <input type="text" class="form-input" id="subjectLine" name="subject"
                        placeholder="e.g., ✨ New Wedding Collection Just Arrived"
                        value="<?= htmlspecialchars($_POST['subject'] ?? '') ?>" required>
                </div>

                <!-- Premium Select + Toggle row -->
                <div class="form-row">
                    <div class="form-group">
                        <label>Audience</label>
                        <!-- Hidden real select (for form POST) -->
                        <select name="send_to" id="sendToSelect" style="display:none">
                            <option value="all">all</option>
                            <option value="new">new</option>
                        </select>
                        <!-- Custom dropdown -->
                        <div class="custom-select" id="customSelect">
                            <div class="custom-select__trigger" id="selectTrigger">
                                <div class="custom-select__trigger-content">
                                    <div class="custom-select__trigger-icon">📬</div>
                                    <div class="custom-select__trigger-text">
                                        <span class="main">All Subscribers</span>
                                        <span class="sub"><?= number_format($total_active) ?> recipients</span>
                                    </div>
                                </div>
                                <svg class="custom-select__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M6 9l6 6 6-6"/></svg>
                            </div>
                            <div class="custom-select__options" id="selectOptions">
                                <div class="custom-select__option selected" data-value="all">
                                    <div class="option-icon">📬</div>
                                    <div class="option-text">
                                        <span class="main">All Subscribers</span>
                                        <span class="count"><?= number_format($total_active) ?> recipients</span>
                                    </div>
                                    <svg class="option-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                </div>
                                <div class="custom-select__option" data-value="new">
                                    <div class="option-icon">🌱</div>
                                    <div class="option-text">
                                        <span class="main">Recent Subscribers</span>
                                        <span class="count"><?= number_format($new_last_month) ?> joined last 30 days</span>
                                    </div>
                                    <svg class="option-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Visibility</label>
                        <label class="toggle-row" for="isPublic">
                            <div class="toggle-row-text">
                                <div class="title">🌐 Publish to Public Page</div>
                                <div class="desc">Visible on the newsletter archive</div>
                            </div>
                            <div class="toggle-switch">
                                <input type="checkbox" name="is_public" value="1" id="isPublic" checked>
                                <span class="toggle-track"></span>
                            </div>
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Newsletter Content <span class="required">✦</span></label>
                    <textarea class="form-input" id="newsletterContent" name="content"
                        placeholder="Write your newsletter content here… HTML formatting is supported."
                        required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                    <div class="ai-section">
                        <button type="button" class="ai-suggest-btn" id="aiSuggestBtn">
                            <span class="spinner"></span>
                            <span class="btn-text">✦ Generate with AI</span>
                        </button>
                        <div id="aiStatus" class="ai-status" style="display:none"></div>
                        <div id="aiDrafts" class="ai-drafts" style="display:none"></div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="previewNewsletter()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        Preview
                    </button>
                    <button type="submit" class="btn-gold">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                        Send Newsletter
                    </button>
                </div>
            </form>
        </div>

        <!-- Recent Newsletters -->
        <?php if (!empty($sent_newsletters)): ?>
        <div class="recent-card">
            <div class="recent-card-header">
                <h3>Recent Newsletters</h3>
                <span class="recent-count"><?= count($sent_newsletters) ?> campaigns</span>
            </div>
            <ul class="recent-list" id="recentList">
                <?php foreach ($sent_newsletters as $nl): ?>
                <li id="newsletter-<?= $nl['id'] ?>">
                    <div class="nl-info">
                        <span class="subject"><?= htmlspecialchars($nl['subject']) ?></span>
                        <div class="nl-meta">
                            <?php if ($nl['is_public']): ?>
                                <span class="badge badge-public">🌐 Public</span>
                            <?php else: ?>
                                <span class="badge badge-all">Private</span>
                            <?php endif; ?>
                            <span class="sent"><?= $nl['total_sent'] ?> sent</span>
                            <span class="date"><?= date('d M Y', strtotime($nl['sent_at'])) ?></span>
                        </div>
                    </div>
                    <button class="btn-delete"
                        data-id="<?= $nl['id'] ?>"
                        data-subject="<?= htmlspecialchars($nl['subject'], ENT_QUOTES) ?>"
                        onclick="confirmDelete(this)"
                        title="Delete">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="3 6 5 6 21 6"/>
                            <path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/>
                            <path d="M10 11v6M14 11v6"/>
                            <path d="M9 6V4a1 1 0 011-1h4a1 1 0 011 1v2"/>
                        </svg>
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

    </main>
</div>

<!-- ─── DELETE MODAL ─── -->
<div class="modal-overlay" id="deleteModal">
    <div class="modal">
        <div class="modal-badge">🗑️</div>
        <h3>Delete Newsletter?</h3>
        <p id="deleteMessage">This newsletter will be permanently removed and cannot be recovered.</p>
        <div class="actions">
            <button class="btn-cancel" onclick="closeModal()">Cancel</button>
            <button class="btn-confirm-del" id="confirmDeleteBtn" onclick="executeDelete()">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg>
                Delete
            </button>
        </div>
    </div>
</div>

<!-- ─── TOAST ─── -->
<div class="toast" id="toast"></div>

<script>
const CSRF_TOKEN = '<?= csrfToken() ?>';
let deleteId = null;

// ─── CUSTOM SELECT ───
(function() {
    const cs = document.getElementById('customSelect');
    const trigger = document.getElementById('selectTrigger');
    const options = document.querySelectorAll('.custom-select__option');
    const realSelect = document.getElementById('sendToSelect');
    if (!cs) return;

    trigger.addEventListener('click', function(e) {
        e.stopPropagation();
        cs.classList.toggle('open');
    });

    options.forEach(function(opt) {
        opt.addEventListener('click', function() {
            const val = this.dataset.value;
            const icon = this.querySelector('.option-icon').textContent;
            const main = this.querySelector('.option-text .main').textContent;
            const count = this.querySelector('.option-text .count').textContent;

            // Update trigger
            trigger.querySelector('.custom-select__trigger-icon').textContent = icon;
            trigger.querySelector('.custom-select__trigger-text .main').textContent = main;
            trigger.querySelector('.custom-select__trigger-text .sub').textContent = count;

            // Update real select
            realSelect.value = val;

            // Update selected state
            options.forEach(o => o.classList.remove('selected'));
            this.classList.add('selected');

            cs.classList.remove('open');
        });
    });

    document.addEventListener('click', function() { cs.classList.remove('open'); });
})();

// ─── AI GENERATOR ───
(function() {
    const btn = document.getElementById('aiSuggestBtn');
    const status = document.getElementById('aiStatus');
    const draftsEl = document.getElementById('aiDrafts');
    const textarea = document.getElementById('newsletterContent');
    const colName = document.getElementById('collectionName');
    const subjLine = document.getElementById('subjectLine');
    if (!btn) return;

    btn.addEventListener('click', function() {
        btn.classList.add('loading');
        btn.disabled = true;
        status.style.display = 'flex';
        status.textContent = '✦ Generating newsletter content…';
        draftsEl.style.display = 'none';
        draftsEl.innerHTML = '';

        const name = colName ? colName.value : '';
        const subject = subjLine ? subjLine.value : '';
        let occasion = 'General';
        const combined = (name + subject).toLowerCase();
        if (combined.includes('wedding')) occasion = 'Wedding';
        else if (combined.includes('festival')) occasion = 'Festival';
        else if (combined.includes('silk')) occasion = 'Silk Collection';
        else if (combined.includes('party')) occasion = 'Party';

        fetch('<?= url('ajax/ai-newsletter-draft.php') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF_TOKEN },
            body: JSON.stringify({ collection_name: name, subject, occasion, subscriber_count: <?= $total_active ?> })
        })
        .then(r => r.json())
        .then(data => {
            if (!data.success) { status.textContent = data.message || 'Could not generate.'; return; }
            status.style.display = 'none';
            draftsEl.style.display = 'flex';
            const labels = ['Editorial', 'Promotional', 'Minimal'];
            (data.drafts || []).forEach(function(draft, i) {
                const card = document.createElement('div');
                card.className = 'ai-draft';
                card.innerHTML = `<span class="draft-label">${labels[i] || 'Draft ' + (i+1)}</span>${draft}<span class="use-hint">↑ Click to use this draft</span>`;
                card.addEventListener('click', function() {
                    if (textarea) textarea.value = draft;
                    draftsEl.style.display = 'none';
                });
                draftsEl.appendChild(card);
            });
        })
        .catch(() => { status.textContent = 'Something went wrong. Try again.'; })
        .finally(() => { btn.classList.remove('loading'); btn.disabled = false; });
    });
})();

// ─── CONFIRM DELETE ───
function confirmDelete(button) {
    deleteId = button.getAttribute('data-id');
    const subject = button.getAttribute('data-subject');
    document.getElementById('deleteMessage').textContent =
        `"${subject}" will be permanently deleted and cannot be recovered.`;
    document.getElementById('deleteModal').classList.add('active');
}

function closeModal() {
    document.getElementById('deleteModal').classList.remove('active');
    deleteId = null;
}

// ─── EXECUTE DELETE ───
function executeDelete() {
    if (!deleteId) return;
    const btn = document.getElementById('confirmDeleteBtn');
    btn.disabled = true;
    btn.innerHTML = '<span style="display:inline-block;width:14px;height:14px;border:2px solid rgba(255,255,255,0.3);border-top-color:#fff;border-radius:50%;animation:spin 0.8s linear infinite"></span> Deleting…';

    const formData = new FormData();
    formData.append('action', 'delete');
    formData.append('id', deleteId);
    formData.append('csrf_token', CSRF_TOKEN);

    fetch(window.location.href, {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: formData
    })
    .then(function(r) {
        return r.text().then(function(text) {
            try {
                return JSON.parse(text);
            } catch(e) {
                console.error('Non-JSON response from server:', text.substring(0, 500));
                throw new Error('Server returned unexpected response. Check console for details.');
            }
        });
    })
    .then(function(data) {
        if (data.success) {
            const row = document.getElementById('newsletter-' + deleteId);
            if (row) {
                row.style.transition = 'all 0.35s ease';
                row.style.opacity = '0';
                row.style.transform = 'translateX(24px)';
                setTimeout(() => row.remove(), 350);
            }
            showToast('✅ Newsletter deleted', 'success');
            closeModal();
            setTimeout(() => location.reload(), 800);
        } else {
            showToast(data.message || 'Delete failed', 'error');
            btn.disabled = false;
            btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> Delete';
        }
    })
    .catch(function(err) {
        showToast(err.message || 'Delete failed. Check console.', 'error');
        btn.disabled = false;
        btn.innerHTML = '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 01-2 2H8a2 2 0 01-2-2L5 6"/></svg> Delete';
    });
}

// ─── TOAST ───
function showToast(message, type) {
    const t = document.getElementById('toast');
    t.textContent = message;
    t.className = 'toast show ' + (type || 'success');
    clearTimeout(t._t);
    t._t = setTimeout(() => { t.className = 'toast'; }, 4000);
}

// ─── PREVIEW ───
function previewNewsletter() {
    const content = document.getElementById('newsletterContent').value;
    const subject = document.getElementById('subjectLine').value;
    if (!subject || !content) { showToast('Fill in subject and content first.', 'error'); return; }
    const w = window.open('', '_blank', 'width=720,height=640');
    const escaped = content.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/\n/g,'<br>');
    w.document.write(`<!DOCTYPE html><html><head><meta charset="UTF-8"><title>Preview</title><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet"><style>body{font-family:'DM Sans',sans-serif;background:#FAF8F5;padding:48px 0;color:#2C1215}main{background:#fff;max-width:600px;margin:0 auto;border-radius:16px;overflow:hidden;box-shadow:0 8px 40px rgba(0,0,0,0.08)}.header{background:#1A0A0C;padding:32px 40px;text-align:center}.logo{font-family:'Playfair Display',serif;font-size:22px;color:#C9A84C;letter-spacing:4px}.body{padding:40px}.subject{font-family:'Playfair Display',serif;font-size:22px;color:#2C1215;margin-bottom:20px;line-height:1.4}.content{font-size:14px;line-height:1.8;color:#3A2A24}.footer{background:#F8F5F0;padding:24px 40px;text-align:center;font-size:11px;color:#A89888;letter-spacing:1px;border-top:1px solid #E8E0D8}</style></head><body><main><div class="header"><div class="logo">VASTRA</div></div><div class="body"><div class="subject">${subject.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;')}</div><div class="content">${escaped}</div></div><div class="footer">THE EDIT &nbsp;·&nbsp; VASTRA</div></main></body></html>`);
    w.document.close();
}

// ─── MODAL CLOSE ON OVERLAY ───
document.getElementById('deleteModal').addEventListener('click', function(e) { if(e.target===this) closeModal(); });
document.addEventListener('keydown', function(e) { if(e.key==='Escape') closeModal(); });
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>