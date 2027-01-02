<?php
/**
 * Send a bulk email through the Resend batch API: 100 emails, 30 second pause, next 100.
 *
 *   php scripts/bulk-email/send.php                       Preview only, sends nothing
 *   php scripts/bulk-email/send.php --test=you@mail.com   Send one test email
 *   php scripts/bulk-email/send.php --send                Send to everyone in the CSV
 *
 * Options: --csv=path  --template=path  --pause=seconds (default 30)
 *
 * .env:    RESEND_API_KEY, BULK_EMAIL_FROM="Name <you@verified-domain>", BULK_EMAIL_REPLY_TO
 * Files:   storage/app/bulk-email/contacts.csv      columns: email, first name, last name
 *          storage/app/bulk-email/unsubscribed.txt  one email per line, never emailed
 *          storage/app/bulk-email/sent-<template>.txt  written by this script; a re-run skips these
 *
 * Images: src="images/x.png" in the template is sent as IMAGE_URL + x.png. Email apps cannot open
 * local files, so copy images to public/frontend/assets/imgs/email and upload them to the website.
 *
 * The subject is the template's <title>. Use a new template file for each campaign.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

const BATCH_SIZE = 100; // Resend's maximum per request
const MAX_TRIES = 3;
// Where the template's images are online. Upload them here before sending.
const IMAGE_URL = 'https://pindersschoolwear.com/frontend/assets/imgs/email/';

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->safeLoad();

function env_value($name, $default = '') { return trim((string) ($_ENV[$name] ?? $_SERVER[$name] ?? $default)); }
function say($text) { echo '[' . date('H:i:s') . "] $text\n"; }
function stop($text) { fwrite(STDERR, "STOPPED: $text\n"); exit(1); }

function read_list($path)
{
    return is_file($path) ? array_fill_keys(array_map('strtolower', array_filter(array_map('trim', file($path)))), true) : [];
}

function read_contacts($path)
{
    $text = is_file($path) ? file_get_contents($path) : stop("CSV not found: $path");
    $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
    if (!mb_check_encoding($text, 'UTF-8')) {
        $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252'); // Excel's usual CSV format
    }
    $firstLine = strtok($text, "\r\n");
    $separator = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

    $file = fopen('php://temp', 'r+');
    fwrite($file, $text);
    rewind($file);

    // "First Name", "first_name" and "FirstName" all become "firstname"
    $columns = array_map(function ($c) { return preg_replace('/[^a-z]/', '', strtolower((string) $c)); }, fgetcsv($file, 0, $separator, '"', '') ?: []);
    $find = function ($names) use ($columns) {
        foreach ($names as $name) {
            if (($i = array_search($name, $columns, true)) !== false) return $i;
        }
        return null;
    };
    $email = $find(['email', 'emailaddress', 'emails', 'mail']);
    $first = $find(['firstname', 'fname', 'first']);
    $last = $find(['lastname', 'lname', 'last', 'surname']);
    if ($email === null) stop('The first CSV row must have column names, including "email".');
    if ($first === null) say('Warning: no "first name" column found, "Customer" will be used.');

    $rows = [];
    while (($row = fgetcsv($file, 0, $separator, '"', '')) !== false) {
        if ($row === [null]) continue;
        $rows[] = [
            'email' => strtolower(trim((string) ($row[$email] ?? ''))),
            'first_name' => $first === null ? '' : trim((string) ($row[$first] ?? '')),
            'last_name' => $last === null ? '' : trim((string) ($row[$last] ?? '')),
        ];
    }
    return $rows;
}

function build_email($contact, $template, $from, $replyTo)
{
    $values = [
        '{{first_name}}' => $contact['first_name'] !== '' ? $contact['first_name'] : 'Customer',
        '{{last_name}}' => $contact['last_name'],
        '{{email}}' => $contact['email'],
        '{{unsubscribe_email}}' => $replyTo,
        '{{unsubscribe_url}}' => "mailto:$replyTo?subject=Unsubscribe",
    ];
    $html = strtr($template, array_map(function ($v) { return htmlspecialchars($v, ENT_QUOTES, 'UTF-8'); }, $values));
    preg_match('~<title>(.*?)</title>~is', $template, $m);
    $subject = strtr(html_entity_decode($m[1] ?? '', ENT_QUOTES, 'UTF-8'), $values);
    $body = preg_replace(['~<(head|style)\b.*?</\1>~is', '~<br\s*/?>|</(p|div|h\d|li|tr)>~i'], ['', "\n"], $html);

    return [
        'from' => $from,
        'to' => [$contact['email']],
        'reply_to' => $replyTo,
        'subject' => trim(preg_replace('/\s+/', ' ', $subject)),
        'html' => $html,
        'text' => trim(preg_replace('/\s*\n\s*/', "\n\n", html_entity_decode(strip_tags($body), ENT_QUOTES, 'UTF-8'))),
        'headers' => ['List-Unsubscribe' => "<mailto:$replyTo?subject=Unsubscribe>"],
    ];
}

/** Images that are not online, so would be broken in the email. */
function missing_images($template)
{
    preg_match_all('~<img\b[^>]*?\bsrc=["\']([^"\']+)~i', $template, $m);
    $problems = [];
    foreach (array_unique($m[1]) as $url) {
        $url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
        if (!preg_match('~^https?://~i', $url)) { $problems[] = "Image needs a full web address: $url"; continue; }
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_USERAGENT => 'bulk-mailer/1.0']);
        curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $type = (string) curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
        curl_close($curl);
        if ($status !== 200 || strpos($type, 'image/') !== 0) $problems[] = "Image is not online (HTTP $status): $url";
    }
    return $problems;
}

/** Returns [index => reason] for emails Resend rejected. Stops the script if the request fails. */
function send_batch($emails, $apiKey, $retryWait)
{
    $body = json_encode($emails, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    for ($try = 1; ; $try++) {
        $curl = curl_init(env_value('RESEND_API_URL', 'https://api.resend.com/emails/batch'));
        curl_setopt_array($curl, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 90,
            CURLOPT_USERAGENT => 'bulk-mailer/1.0',
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $apiKey,
                'Content-Type: application/json',
                // The same batch sent again within 24 hours is not delivered twice
                'Idempotency-Key: bulk-' . hash('sha256', $body),
                // One bad address does not block the other 99
                'x-batch-validation: permissive',
            ],
        ]);
        $response = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error = curl_error($curl);
        curl_close($curl);

        $json = json_decode((string) $response, true);
        if ($status >= 200 && $status < 300 && isset($json['data'])) {
            return array_column($json['errors'] ?? [], 'message', 'index');
        }
        $reason = $error ?: "HTTP $status " . ($json['message'] ?? substr((string) $response, 0, 200));
        $temporary = $status === 0 || $status === 429 || $status >= 500;
        if (!$temporary || $try >= MAX_TRIES) {
            stop("Resend: $reason\nFix the problem and run the same command again within 24 hours. It continues where it stopped.");
        }
        say("Resend: $reason. Trying again in {$retryWait}s.");
        sleep($retryWait);
    }
}

// ---- Settings ----
$options = getopt('', ['send', 'test:', 'csv:', 'template:', 'pause:'], $rest);
if ($rest < $argc) stop("Unknown option: {$argv[$rest]}");
$folder = $root . '/storage/app/bulk-email';
if (!is_dir($folder)) mkdir($folder, 0755, true);
$csvPath = $options['csv'] ?? "$folder/contacts.csv";
$templatePath = $options['template'] ?? __DIR__ . '/index.html';
$pause = max(0, (int) ($options['pause'] ?? 30));
$apiKey = env_value('RESEND_API_KEY');
$from = env_value('BULK_EMAIL_FROM');
$replyTo = env_value('BULK_EMAIL_REPLY_TO');
$sending = isset($options['send']) || isset($options['test']);

$template = is_file($templatePath) ? file_get_contents($templatePath) : stop("Template not found: $templatePath");
$template = preg_replace('~(\bsrc=["\'])(?:\./)?images/~i', '${1}' . IMAGE_URL, $template);
$missing = [];
if ($apiKey === '') $missing[] = 'RESEND_API_KEY is not set in .env';
if ($from === '') $missing[] = 'BULK_EMAIL_FROM is not set in .env';
if (!filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $missing[] = 'BULK_EMAIL_REPLY_TO is not set to an email address in .env';
if (strpos($template, 'REPLACE_ME') !== false) $missing[] = 'The template still contains REPLACE_ME text';
if (!preg_match('~<title>\s*\S.*?</title>~is', $template)) $missing[] = 'The template has no <title>, which is used as the subject';
preg_match_all('/\{\{.*?\}\}/', strtr($template, array_fill_keys(['{{first_name}}', '{{last_name}}', '{{email}}', '{{unsubscribe_email}}', '{{unsubscribe_url}}'], '')), $unknown);
foreach (array_unique($unknown[0]) as $tag) $missing[] = "The template uses $tag, which this script does not fill in";
$missing = array_merge($missing, missing_images($template));
if ($sending && $missing) stop(implode("\n         ", $missing));

// ---- One test email ----
if (isset($options['test'])) {
    if (!filter_var($options['test'], FILTER_VALIDATE_EMAIL)) stop('--test needs a valid email address.');
    $rejected = send_batch([build_email(['email' => $options['test'], 'first_name' => 'Test', 'last_name' => 'Customer'], $template, $from, $replyTo)], $apiKey, 5);
    if ($rejected) stop('Resend rejected the test: ' . reset($rejected));
    say("Test email sent to {$options['test']}.");
    exit;
}

// ---- Who still needs the email ----
$sentPath = $folder . '/sent-' . preg_replace('/[^A-Za-z0-9_-]/', '-', pathinfo($templatePath, PATHINFO_FILENAME)) . '.txt';
$lock = fopen("$folder/send.lock", 'c');
if (!flock($lock, LOCK_EX | LOCK_NB)) stop('Another send is already running.');

$sent = read_list($sentPath);
$unsubscribed = read_list("$folder/unsubscribed.txt");
$count = ['invalid' => 0, 'duplicate' => 0, 'unsubscribed' => 0, 'already sent' => 0];
$pending = $seen = [];
foreach (read_contacts($csvPath) as $contact) {
    $email = $contact['email'];
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $count['invalid']++; say("Skipping invalid email: '$email'"); }
    elseif (isset($seen[$email])) $count['duplicate']++;
    elseif (isset($unsubscribed[$email])) $count['unsubscribed']++;
    elseif (isset($sent[$email])) $count['already sent']++;
    else $pending[] = $contact;
    $seen[$email] = true;
}
$batches = array_chunk($pending, BATCH_SIZE);
$total = count($batches);
foreach ($count as $reason => $n) if ($n) say("Skipped, $reason: $n");
say(count($pending) . " to send in $total batch(es), about " . ceil(max(0, $total - 1) * $pause / 60) . ' minutes.');

if (!$sending) {
    if ($pending) {
        $sample = build_email($pending[0], $template, $from, $replyTo);
        echo "\nFirst email\nTo:      {$sample['to'][0]}\nSubject: {$sample['subject']}\n\n{$sample['text']}\n\n";
    }
    foreach ($missing as $problem) say("To do before sending: $problem");
    say('Preview only, nothing was sent. Add --send to send.');
    exit;
}

// ---- Send ----
$done = $failed = 0;
foreach ($batches as $i => $batch) {
    $emails = array_map(function ($c) use ($template, $from, $replyTo) { return build_email($c, $template, $from, $replyTo); }, $batch);
    $rejected = send_batch($emails, $apiKey, 30);

    $accepted = array_column(array_diff_key($batch, $rejected), 'email');
    if ($accepted && file_put_contents($sentPath, implode("\n", $accepted) . "\n", FILE_APPEND | LOCK_EX) === false) {
        stop("Could not write $sentPath. This batch WAS sent: " . implode(', ', $accepted));
    }
    foreach ($rejected as $index => $reason) say("Rejected: {$batch[$index]['email']} - $reason");
    $done += count($accepted);
    $failed += count($rejected);
    say('Batch ' . ($i + 1) . "/$total: " . count($accepted) . ' accepted by Resend.');

    if ($i + 1 < $total) {
        say("Waiting {$pause}s.");
        sleep($pause);
    }
}
say("Finished. Accepted: $done. Rejected: $failed.");
