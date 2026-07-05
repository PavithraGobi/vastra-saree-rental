<?php
/**
 * includes/ai_helper.php
 * ============================================================================
 * NEW FILE — added as part of the VASTRA AI feature pass.
 *
 * Contains two small, self-contained, rule-based "AI-ish" helpers:
 *
 *   1. aiParseSearchQuery($text)
 *      Turns a free-text query like "red silk saree under 1500 for wedding"
 *      into structured filters (occasion / fabric / color / max_price /
 *      keywords) that can be plugged straight into the same kind of
 *      prepared-statement WHERE clause browse.php already uses.
 *
 *   2. aiGenerateDescriptionDrafts($name, $occasion, $fabric, $color, $price)
 *      Produces 2-3 template-based draft descriptions for the admin
 *      "Add Saree" form, so an admin can pick/edit one instead of writing
 *      from scratch.
 *
 * Design notes:
 *   - No external AI/LLM API is called. Both functions are deterministic,
 *     local, and free to run. This matches the project's "mock before you
 *     integrate a real API" instruction — there is no API key configured
 *     anywhere in settings.env/config/app.php, so nothing here depends on one.
 *   - Pure functions only. No session/auth/redirect logic, no top-level
 *     executable code — see the documented incident in AGENTS.md about
 *     includes/validation.php for why that rule matters in this codebase.
 *   - No new SQL tables or columns. Nothing here touches the database at all;
 *     callers (the new ajax/ endpoints) run their own prepared statements
 *     against the existing `sarees` table.
 *   - Vocabulary lists below are the union of the lists already used in
 *     browse.php and admin/add-product.php, so parsed filters line up with
 *     values that actually exist in the `sarees` table.
 * ============================================================================
 */

if (!function_exists('aiParseSearchQuery')) {
    /**
     * Parse a free-text saree search query into structured filters.
     *
     * @param string $text Raw user query, e.g. "red silk saree under 1500 for wedding"
     * @return array{
     *   occasion: ?string,
     *   fabric: ?string,
     *   color: ?string,
     *   max_price: ?int,
     *   keywords: string
     * }
     */
    function aiParseSearchQuery(string $text): array {
        $text = trim($text);
        $lower = mb_strtolower($text);

        // Union of occasion/fabric/color vocab already used in browse.php
        // and admin/add-product.php, so matches map onto real column values.
        $occasions = ['Wedding', 'Festival', 'Party', 'Casual', 'Reception', 'Sangeet', 'Pooja'];
        $fabrics   = ['Silk', 'Cotton', 'Georgette', 'Chanderi', 'Chiffon', 'Banarasi', 'Kanjivaram', 'Patola'];
        $colors    = ['Red', 'Maroon', 'Blue', 'Green', 'Pink', 'Yellow', 'Purple', 'Gold', 'White', 'Orange', 'Black'];

        $found = [
            'occasion'  => null,
            'fabric'    => null,
            'color'     => null,
            'max_price' => null,
            'keywords'  => $text,
        ];

        foreach ($occasions as $o) {
            if (str_contains($lower, mb_strtolower($o))) {
                $found['occasion'] = $o;
                break;
            }
        }
        foreach ($fabrics as $f) {
            if (str_contains($lower, mb_strtolower($f))) {
                $found['fabric'] = $f;
                break;
            }
        }
        foreach ($colors as $c) {
            if (str_contains($lower, mb_strtolower($c))) {
                $found['color'] = $c;
                break;
            }
        }

        // Price ceiling: "under 1500", "below ₹1200", "under rs 2000", "<1000"
        if (preg_match('/(?:under|below|less than|<)\s*₹?\s*(\d{2,6})/i', $text, $m)) {
            $found['max_price'] = (int) $m[1];
        } elseif (preg_match('/₹\s*(\d{2,6})/', $text, $m)) {
            // A bare "₹1500" with no explicit "under" is treated as a ceiling too —
            // it's the most useful interpretation for a rental search box.
            $found['max_price'] = (int) $m[1];
        }

        return $found;
    }
}

if (!function_exists('aiGenerateDescriptionDrafts')) {
    /**
     * Generate 2-3 template-based draft descriptions for the admin add/edit
     * saree form. Purely local string templating — no external API call.
     *
     * @param string $name      Saree name, e.g. "Kanjivaram Silk Saree"
     * @param string $occasion  e.g. "Wedding"
     * @param string $fabric    e.g. "Silk"
     * @param string $color     e.g. "Maroon"
     * @param int|float $price  Price per day, used only for tone (premium vs casual)
     * @return string[] Array of 2-3 draft description strings
     */
    function aiGenerateDescriptionDrafts(string $name, string $occasion, string $fabric, string $color, $price = 0): array {
        $name     = trim($name) ?: 'This saree';
        $occasion = trim($occasion);
        $fabric   = trim($fabric);
        $color    = trim($color);
        $price    = (float) $price;

        $colorPhrase   = $color !== '' ? mb_strtolower($color) . ' ' : '';
        $fabricPhrase  = $fabric !== '' ? $fabric : 'premium fabric';
        $occasionLower = $occasion !== '' ? mb_strtolower($occasion) : 'special occasions';
        $isPremium     = $price >= 1500;

        $drafts = [];

        // Draft 1 — elegant/classic tone
        $drafts[] = sprintf(
            "Drape yourself in elegance with this %s%s saree, thoughtfully crafted for %s. " .
            "The rich texture and graceful fall of the %s make it a standout choice that " .
            "turns heads while keeping you comfortable all day.",
            $colorPhrase,
            $fabricPhrase,
            $occasionLower,
            $fabricPhrase
        );

        // Draft 2 — practical/feature-led tone
        $drafts[] = sprintf(
            "A beautiful %s saree in %s%s, perfect for %s. Lightweight yet luxurious, " .
            "it pairs easily with traditional or contemporary blouses and is finished with " .
            "intricate detailing that photographs beautifully.",
            $fabricPhrase,
            $colorPhrase !== '' ? $colorPhrase : 'a versatile shade',
            '',
            $occasionLower
        );

        // Draft 3 — short & punchy, for premium pieces gets a slightly richer tone
        if ($isPremium) {
            $drafts[] = sprintf(
                "An heirloom-worthy %s%s saree for %s — refined, statement-making, and " .
                "rented at a fraction of retail. A favorite for guests who want a luxe look " .
                "without the long-term price tag.",
                $colorPhrase,
                $fabricPhrase,
                $occasionLower
            );
        } else {
            $drafts[] = sprintf(
                "Effortless and elegant — this %s%s saree is an easy pick for %s, " .
                "offering timeless style at a price that makes renting a no-brainer.",
                $colorPhrase,
                $fabricPhrase,
                $occasionLower
            );
        }

        // Clean up any double-spaces left by optional phrase substitutions above.
        return array_map(static function (string $d): string {
            return trim(preg_replace('/\s+/', ' ', $d));
        }, $drafts);
    }
}
