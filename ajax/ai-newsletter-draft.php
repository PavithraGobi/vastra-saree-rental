<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

header('Content-Type: application/json');

// Get input
$input = json_decode(file_get_contents('php://input'), true);
$collection_name = $input['collection_name'] ?? '';
$subject = $input['subject'] ?? '';
$occasion = $input['occasion'] ?? 'General';
$subscriber_count = $input['subscriber_count'] ?? 0;

// Generate newsletter drafts
$drafts = [];

// Draft 1: Editorial / Storytelling
$drafts[] = "Dear VASTRA Community,\n\nWe are thrilled to introduce our latest collection: {$collection_name}. Curated with the modern woman in mind, this edit brings together timeless tradition and contemporary elegance.\n\n✨ What's New:\n• Exquisite handwoven sarees in rich silk and cotton blends\n• Festive colors inspired by the season\n• Premium fabrics sourced from the finest weavers\n\nVisit our collection today and find your perfect look.\n\nWith love,\nThe VASTRA Team";

// Draft 2: Promotional / Urgent
$drafts[] = "🌟 EXCLUSIVE DROP: {$collection_name} 🌟\n\nHello VASTRA Insider,\n\nYou're among the first to experience our newest collection. These carefully curated pieces are designed to make every moment special.\n\n🛍️ What's Inside:\n• Limited edition sarees\n• Handpicked for the discerning woman\n• Perfect for weddings, festivals, and celebrations\n\nShop now before they're gone!\n\nWarm regards,\nVASTRA";

// Draft 3: Minimal / Clean
$drafts[] = "Introducing {$collection_name}\n\nDear Subscriber,\n\nWe're delighted to share our latest curation with you. Each piece in this collection has been thoughtfully selected to bring you the best of Indian craftsmanship.\n\nHighlights:\n• Premium quality fabrics\n• Timeless designs\n• Perfect for every occasion\n\nExplore the collection today.\n\nThe VASTRA Team";

// Add some variety based on occasion
if ($occasion === 'Wedding') {
    $drafts[0] = "Dear VASTRA Community,\n\nWe are honored to present our Bridal Edit: {$collection_name}. For the bride who seeks elegance and tradition, this collection is a celebration of timeless beauty.\n\n✨ Bridal Highlights:\n• Kanjivaram and Banarasi silks\n• Intricate zari work\n• Colors that tell a story\n\nFind your dream saree for the most special day.\n\nWith love,\nThe VASTRA Team";
} elseif ($occasion === 'Festival') {
    $drafts[0] = "Dear VASTRA Community,\n\nCelebrate the season with our Festival Collection: {$collection_name}. Bright, vibrant, and full of joy — just like the festivities ahead.\n\n✨ Festival Favorites:\n• Rich colors and patterns\n• Lightweight fabrics for comfort\n• Perfect for every celebration\n\nMake this festival unforgettable.\n\nWarmly,\nThe VASTRA Team";
} elseif ($occasion === 'Silk Collection') {
    $drafts[0] = "Dear VASTRA Community,\n\nWe are proud to present our Silk Collection: {$collection_name}. Each piece is a masterpiece of craftsmanship, woven with the finest threads and the richest traditions.\n\n✨ Silk Highlights:\n• Pure silk fabrics\n• Intricate weaving techniques\n• Timeless elegance\n\nExperience the luxury of pure silk.\n\nThe VASTRA Team";
}

echo json_encode([
    'success' => true,
    'drafts' => $drafts,
    'message' => 'Generated ' . count($drafts) . ' drafts'
]);
?>