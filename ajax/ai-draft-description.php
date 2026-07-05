<?php
/**
 * ajax/ai-draft-description.php
 * ============================================================================
 * NEW FILE — added as part of the VASTRA AI feature pass.
 *
 * Purpose: backs the "✨ Suggest description" button on
 * admin/add-product.php. Takes the name/occasion/fabric/color/price fields
 * the admin has already filled in and returns 2-3 draft descriptions from
 * the local aiGenerateDescriptionDrafts() helper, so the admin can pick one
 * and edit it instead of writing from scratch.
 *
 * Notes:
 *   - No external AI/LLM API call — see includes/ai_helper.php.
 *   - Admin-only (requireAdmin()) and CSRF-protected, consistent with every
 *     other admin-area mutating/assistive endpoint in this app.
 *   - Read-only: does not touch the `sarees` table or any other table.
 *     No schema change.
 * ============================================================================
 */

require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/csrf.php';
require_once '../includes/ai_helper.php';

header('Content-Type: application/json');

requireAdmin();
csrfVerifyAjax();

$data = json_decode(file_get_contents('php://input'), true) ?: [];

$name     = trim((string) ($data['name'] ?? ''));
$occasion = trim((string) ($data['occasion'] ?? ''));
$fabric   = trim((string) ($data['fabric'] ?? ''));
$color    = trim((string) ($data['color'] ?? ''));
$price    = (float) ($data['price_per_day'] ?? 0);

if ($occasion === '' && $fabric === '') {
    echo json_encode(['success' => false, 'message' => 'Pick at least an occasion or fabric first, then try again.']);
    exit;
}

$drafts = aiGenerateDescriptionDrafts($name, $occasion, $fabric, $color, $price);

echo json_encode([
    'success' => true,
    'drafts'  => $drafts,
]);
