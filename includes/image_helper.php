<?php
// includes/image_helper.php
//
// Shared image-upload helpers for the admin product form
// (admin/add-product.php). Three functions, used together:
//
//   validateImageUrl()   — sanity-checks a user-submitted image URL before
//                           we let the server fetch it (SSRF guard).
//   downloadRemoteImage()— fetches that URL into a local temp file with
//                           strict size/time limits.
//   saveReencodedImage() — the actual security boundary: never trust an
//                           uploaded/downloaded file as-is. Decode it with
//                           GD and re-encode a brand new image from the
//                           pixel data, which strips EXIF/metadata and any
//                           polyglot payload appended after the real image
//                           data (a classic image-upload attack). If GD
//                           can't decode it as a genuine image, the file
//                           is rejected outright.
//
// All three return false on any failure rather than throwing, so callers
// in add-product.php can keep using their existing if/else error handling.

if (!function_exists('validateImageUrl')) {
    function validateImageUrl(string $url): bool {
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        if (!in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return false;
        }

        $host = $parts['host'];

        // Resolve the host and block anything that isn't a public IP, to
        // stop this endpoint being used to probe internal services
        // (SSRF) — e.g. http://localhost/, http://169.254.169.254/,
        // http://192.168.1.1/, or a DNS name that resolves to one of those.
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $records = @dns_get_record($host, DNS_A + DNS_AAAA);
            if ($records) {
                foreach ($records as $r) {
                    if (!empty($r['ip']))  $ips[] = $r['ip'];
                    if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
                }
            }
        }
        if (!$ips) {
            return false; // couldn't resolve — treat as invalid rather than risk it
        }

        foreach ($ips as $ip) {
            $isPrivate = !filter_var(
                $ip,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            );
            if ($isPrivate) {
                return false;
            }
        }

        return true;
    }
}

if (!function_exists('downloadRemoteImage')) {
    function downloadRemoteImage(string $url, string $destTmpPath): bool {
        $ch = curl_init($url);
        $fp = @fopen($destTmpPath, 'wb');
        if (!$fp) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_FILE            => $fp,
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 3,
            CURLOPT_CONNECTTIMEOUT  => 5,
            CURLOPT_TIMEOUT         => 10,
            CURLOPT_PROTOCOLS       => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            // 5MB cap, matches the local-upload limit in add-product.php
            CURLOPT_BUFFERSIZE      => 16384,
            CURLOPT_NOPROGRESS      => false,
            CURLOPT_PROGRESSFUNCTION => function ($res, $expectDl, $dl, $expectUl, $ul) {
                return ($dl > 5 * 1024 * 1024) ? 1 : 0; // non-zero return aborts the transfer
            },
            CURLOPT_USERAGENT       => 'VastraImageFetcher/1.0',
        ]);

        $ok = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);

        if (!$ok || $httpCode !== 200) {
            @unlink($destTmpPath);
            return false;
        }
        if (!file_exists($destTmpPath) || filesize($destTmpPath) === 0) {
            @unlink($destTmpPath);
            return false;
        }

        return true;
    }
}

if (!function_exists('saveReencodedImage')) {
    function saveReencodedImage(string $srcPath, string $destPath, string $mimeType): bool {
        $image = match ($mimeType) {
            'image/jpeg' => @imagecreatefromjpeg($srcPath),
            'image/png'  => @imagecreatefrompng($srcPath),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($srcPath) : false,
            default      => false,
        };

        if (!$image) {
            return false; // not a genuine, decodable image of the claimed type
        }

        // Cap dimensions so a crafted huge image can't be used to exhaust
        // memory/disk; downscale proportionally if needed.
        $maxDim = 2000;
        $width  = imagesx($image);
        $height = imagesy($image);
        if ($width > $maxDim || $height > $maxDim) {
            $scale     = min($maxDim / $width, $maxDim / $height);
            $newWidth  = max(1, (int)round($width * $scale));
            $newHeight = max(1, (int)round($height * $scale));
            $resized   = imagecreatetruecolor($newWidth, $newHeight);

            if ($mimeType === 'image/png' || $mimeType === 'image/webp') {
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
            }

            imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($image);
            $image = $resized;
        }

        $saved = match ($mimeType) {
            'image/jpeg' => imagejpeg($image, $destPath, 85),
            'image/png'  => imagepng($image, $destPath, 6),
            'image/webp' => function_exists('imagewebp') ? imagewebp($image, $destPath, 85) : false,
            default      => false,
        };

        imagedestroy($image);

        return $saved && file_exists($destPath);
    }
}
