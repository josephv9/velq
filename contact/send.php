<?php
declare(strict_types=1);

// Contact submissions only; no marketing subscription or customer data persistence.
const VELQ_CONTACT_TO = 'hello@velqnutrition.com';
const VELQ_CONTACT_TOPICS = ['Order or shipping', 'Product question', 'Wholesale or partnerships', 'Other'];

function contact_reply(int $code, bool $ok, string $message): void {
    http_response_code($code);
    header('Cache-Control: no-store, private');
    header('X-Content-Type-Options: nosniff');
    header('X-Robots-Tag: noindex');
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        $heading = $ok ? 'Message sent' : 'Message not sent';
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $heading . ' | Velq</title><link rel="stylesheet" href="/assets/velq-simple-pages-20261031.css"></head><body><main><h1>' . $heading . '</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p><a class="btn" href="/contact/">Back to contact</a></main></body></html>';
    }
    exit;
}

function contact_field(string $field): string {
    $value = $_POST[$field] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Persist just short-lived timestamps and hashed IPs outside the document root.
function contact_allow(): bool {
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . '/velq-contact-' . substr(hash('sha256', __DIR__), 0, 24);
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) {
        throw new RuntimeException('rate directory unavailable');
    }
    if (is_link($dir) || !is_dir($dir)) throw new RuntimeException('invalid rate directory');
    $handle = @fopen($dir . '/rate.json', 'c+');
    if (!$handle) throw new RuntimeException('rate file unavailable');
    try {
        if (!flock($handle, LOCK_EX)) throw new RuntimeException('rate lock unavailable');
        $now = time();
        $ip = hash('sha256', __DIR__ . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        $stored = json_decode(stream_get_contents($handle) ?: '[]', true);
        $rows = is_array($stored) ? array_values(array_filter($stored, static fn($r) =>
            is_array($r) && isset($r['time'], $r['ip']) && is_int($r['time']) && is_string($r['ip']) && $r['time'] > $now - 86400
        )) : [];
        $recent = 0;
        $personal = 0;
        foreach ($rows as $r) {
            if ($r['time'] > $now - 60) $recent++;
            if ($r['ip'] === $ip && $r['time'] > $now - 600) $personal++;
        }
        if (count($rows) >= 80 || $recent >= 8 || $personal >= 3) return false;
        $rows[] = ['time' => $now, 'ip' => $ip];
        rewind($handle);
        if (!ftruncate($handle, 0) || fwrite($handle, json_encode($rows)) === false || !fflush($handle)) {
            throw new RuntimeException('rate state unavailable');
        }
        return true;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    contact_reply(405, false, 'Please submit a message from the Contact us page.');
}
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 18000) contact_reply(413, false, 'Your message is too long.');
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$fetchSite = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
if (($origin !== '' && $origin !== 'https://velqnutrition.com') ||
    ($fetchSite !== '' && $fetchSite !== 'same-origin' && $fetchSite !== 'none')) {
    contact_reply(403, false, 'Please submit from the Velq website.');
}
if (contact_field('website') !== '') contact_reply(400, false, 'Please submit the form again.');
$name = contact_field('name');
$email = contact_field('email');
$topic = contact_field('topic');
$message = contact_field('message');
if ($name === '' || strlen($name) > 360 || preg_match('/[\x00-\x1f\x7f]/', $name) ||
    strlen($email) > 254 || preg_match('/[\r\n]/', $email) || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !in_array($topic, VELQ_CONTACT_TOPICS, true) ||
    $message === '' || strlen($message) > 12000 || strpos($message, "\0") !== false ||
    !preg_match('//u', $name . $message)) {
    contact_reply(422, false, 'Please check your name, email, topic and message, then try again.');
}
try {
    if (!contact_allow()) {
        header('Retry-After: 600');
        contact_reply(429, false, 'Too many messages at the moment. Please try again later or email hello@velqnutrition.com.');
    }
    $body = "New contact form submission from velqnutrition.com\n\nName: " . $name
        . "\nEmail: " . $email . "\nTopic: " . $topic . "\n\nMessage:\n" . $message . "\n";
    $headers = [
        'From' => 'Velq Website <' . VELQ_CONTACT_TO . '>',
        'Reply-To' => $email,
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/plain; charset=UTF-8',
        'Content-Transfer-Encoding' => 'quoted-printable',
    ];
    if (!mail(VELQ_CONTACT_TO, '[Velq Contact] ' . $topic, quoted_printable_encode($body), $headers)) {
        throw new RuntimeException('mail rejected');
    }
} catch (Throwable $error) {
    error_log('Velq contact form: delivery or rate limiter unavailable');
    contact_reply(503, false, 'We could not send your message. Please try again or email hello@velqnutrition.com directly.');
}

contact_reply(200, true, 'Thank you! Your message has been sent.');
