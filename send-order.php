<?php
header('Content-Type: application/json; charset=utf-8');

$to   = 'haimakombath8@gmail.com';        // where orders arrive
$from = 'haimakombath8@gmail.com';          // MUST be an address on your own domain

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

$body  = "New order from the Craving Jar website\n\n";
$body .= "Name:  $name\nPhone: $phone\n";
if ($validEmail) $body .= "Email: $email\n";
$body .= "Pack size: " . ($size ?: 'not selected') . "\n\n";
$body .= "Pickles:\n - " . implode("\n - ", $pickles) . "\n\n";
$body .= "Message:\n" . ($message ?: '-') . "\n";

$headers  = "From: Craving Jar <$from>\r\n";
if ($validEmail) $headers .= "Reply-To: $email\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$subject = mb_encode_mimeheader("New order from $name", 'UTF-8');
$sent = mail($to, $subject, $body, $headers);

// confirmation copy to the customer
if ($sent && $validEmail) {
    $copy  = "Hi $name,\n\nThank you for your order request at Craving Jar. We will contact you shortly on $phone.\n\n";
    $copy .= "Your request:\n - " . implode("\n - ", $pickles) . "\nPack size: " . ($size ?: 'not selected') . "\n\n";
    $copy .= "Small Jar. Big Cravings.\nCraving Jar, West Chalakudy\n+91 80860 90274";
    mail($email, mb_encode_mimeheader('Your Craving Jar order request', 'UTF-8'), $copy,
         "From: Craving Jar <$from>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
}

echo json_encode($sent
    ? ['ok' => true]
    : ['ok' => false, 'error' => 'Sorry, the message could not be sent. Please call or WhatsApp us.']);