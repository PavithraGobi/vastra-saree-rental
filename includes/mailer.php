<?php
/**
 * includes/mailer.php
 *
 * Shared email helper. `sendSecureMail()` was already being called from
 * contact.php and admin/contact-messages.php but was never defined
 * anywhere in the codebase — any real submission through those flows
 * hit "Call to undefined function sendSecureMail()", a fatal PHP Error
 * (not caught by the surrounding `catch (PDOException $e)` blocks, since
 * that only catches DB exceptions). This file defines it.
 *
 * Uses PHP's built-in mail() — no external library / Composer dependency,
 * consistent with the rest of this project ("no framework, no build step").
 * On a typical local XAMPP/WAMP setup mail() is usually not configured to
 * actually deliver anything; that's expected. Failures are logged via
 * error_log() and swallowed (return false) rather than thrown, so a
 * missing/broken local mail server never breaks the page — the DB save
 * (contact message, order, etc.) already succeeded before this runs.
 */

if (!function_exists('sendSecureMail')) {
    /**
     * @param string      $to       Recipient email address
     * @param string      $subject  Email subject
     * @param string      $body     Plain-text email body
     * @param string|null $replyTo  Optional Reply-To address (e.g. the customer's
     *                              own email, so admin can hit "reply" directly)
     * @return bool True if handed off to mail() successfully, false otherwise
     */
    function sendSecureMail(string $to, string $subject, string $body, ?string $replyTo = null): bool {
        // Basic validation — refuse obviously-bad addresses rather than
        // letting them reach mail() / headers.
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            error_log("sendSecureMail: invalid recipient address rejected: {$to}");
            return false;
        }

        // Strip CR/LF from anything that ends up in a header line — the
        // standard defence against email header injection via subject
        // or reply-to.
        $sanitizeHeaderValue = static function (string $value): string {
            return trim(preg_replace('/[\r\n]+/', ' ', $value));
        };

        $subject = $sanitizeHeaderValue($subject);

        $fromAddress = defined('SUPPORT_EMAIL') ? SUPPORT_EMAIL : 'no-reply@vastra.example';
        $fromName    = defined('SITE_NAME') ? SITE_NAME : 'VASTRA';

        $headers   = [];
        $headers[] = 'From: ' . $sanitizeHeaderValue($fromName) . ' <' . $fromAddress . '>';
        $headers[] = 'MIME-Version: 1.0';
        $headers[] = 'Content-Type: text/plain; charset=UTF-8';

        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $sanitizeHeaderValue($replyTo);
        }

        try {
            $sent = @mail($to, $subject, $body, implode("\r\n", $headers));
            if (!$sent) {
                error_log("sendSecureMail: mail() returned false for recipient {$to}, subject \"{$subject}\"");
            }
            return $sent;
        } catch (\Throwable $e) {
            error_log('sendSecureMail: exception — ' . $e->getMessage());
            return false;
        }
    }
}
