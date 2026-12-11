<?php
header('Content-Type: application/json; charset=utf-8');
date_default_timezone_set('Asia/Kolkata');

$to   = 'cravingjar123@gmail.com';        // orders ALWAYS arrive here
$from = 'noreply@cravingjar.com';         // address on your own domain

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Invalid request']);
    exit;
}
if (!empty($_POST['website'])) {          // spam trap filled -> pretend success
    echo json_encode(['ok' => true]);
    exit;
}

function clean($v) { return trim(str_replace(["\r", "\n"], ' ', strip_tags((string)$v))); }

$name    = clean($_POST['name']  ?? '');
$phone   = clean($_POST['phone'] ?? '');
$email   = clean($_POST['email'] ?? '');
$size    = clean($_POST['size']  ?? '');
$message = trim(strip_tags($_POST['message'] ?? ''));
$pickles = array_map('clean', (array)($_POST['pickle'] ?? []));

if ($name === '' || $phone === '' || count($pickles) === 0) {
    echo json_encode(['ok' => false, 'error' => 'Please enter your name, phone and choose at least one pickle.']);
    exit;
}
$validEmail = filter_var($email, FILTER_VALIDATE_EMAIL);

$list = '';
foreach ($pickles as $i => $p) { $list .= '  ' . ($i + 1) . '. ' . $p . "\n"; }

/* ---------- 1) Order request to Craving Jar ---------- */
$body  = "ORDER REQUEST - Craving Jar Website\n";
$body .= "Received: " . date('d M Y, h:i A') . "\n";
$body .= "------------------------------------------\n\n";
$body .= "CUSTOMER DETAILS\n";
$body .= "  Name:               $name\n";
$body .= "  Phone / WhatsApp:   $phone\n";
$body .= "  Email:              " . ($validEmail ? $email : 'Not given') . "\n\n";
$body .= "ORDER REQUESTED\n";
$body .= $list;
$body .= "  Pack size:          " . ($size ?: 'Not selected') . "\n\n";
$body .= "CUSTOMER NOTE\n";
$body .= "  " . ($message ?: 'No additional note') . "\n\n";
$body .= "------------------------------------------\n";
$body .= "Please contact the customer to confirm availability, price and delivery.\n";

$headers  = "From: Craving Jar Website <$from>\r\n";
if ($validEmail) $headers .= "Reply-To: $name <$email>\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$subject = mb_encode_mimeheader("Order Request: $name (" . count($pickles) . " item" . (count($pickles) > 1 ? 's' : '') . ")", 'UTF-8');
$sent = mail($to, $subject, $body, $headers);

/* ---------- 2) Confirmation copy to the customer ---------- */
if ($sent && $validEmail) {
    $copy  = "Hi $name,\n\n";
    $copy .= "Thank you for choosing Craving Jar! We have received your order request:\n\n";
    $copy .= $list;
    $copy .= "  Pack size: " . ($size ?: 'Not selected') . "\n";
    if ($message !== '') $copy .= "  Your note: $message\n";
    $copy .= "\nOur team will contact you shortly on $phone to confirm availability, price and delivery.\n\n";
    $copy .= "Open the Jar. Unleash the Craving.\n";
    $copy .= "Craving Jar, West Chalakudy, Thrissur, Kerala\n";
    $copy .= "+91 80860 90274  |  cravingjar123@gmail.com\n";

    $copyHeaders  = "From: Craving Jar <$from>\r\n";
    $copyHeaders .= "Reply-To: $to\r\n";
    $copyHeaders .= "Content-Type: text/plain; charset=UTF-8\r\n";

    mail($email, mb_encode_mimeheader('We received your Craving Jar order request', 'UTF-8'), $copy, $copyHeaders);
}

/* ---------- Reply to the web page (only ONE echo) ---------- */
echo json_encode($sent
    ? ['ok' => true]
    : ['ok' => false, 'error' => 'Sorry, the request could not be sent. Please call or WhatsApp us on +91 80860 90274.']);