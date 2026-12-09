<?php
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/google_auth.php';

if (empty($_GET['code']) || empty($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    header('Location: login.php?error=google_auth_failed');
    exit;
}
unset($_SESSION['oauth_state']);

// 1. Exchange authorization code for access token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $_GET['code'],
        'client_id'     => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri'  => GOOGLE_REDIRECT_URI,
        'grant_type'    => 'authorization_code',
    ]),
]);
$tokenData = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($tokenData['access_token'])) {
    header('Location: login.php?error=token_failed');
    exit;
}

// 2. Fetch Google user profile
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $tokenData['access_token']],
]);
$user = json_decode(curl_exec($ch), true);
curl_close($ch);

if (empty($user['email']) || empty($user['id'])) {
    header('Location: login.php?error=profile_failed');
    exit;
}

$googleId = $user['id'];
$email    = $user['email'];
$fullName = $user['name'] ?? explode('@', $email)[0];

// 3. Match existing customer by google_id or email
$stmt = $conn->prepare('SELECT id, full_name, email FROM customers WHERE google_id = ? OR email = ? LIMIT 1');
$stmt->bind_param('ss', $googleId, $email);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    $customerId = (int) $existing['id'];
    $fullName   = $existing['full_name'] ?: $fullName;
    $email      = $existing['email'] ?: $email;

    $upd = $conn->prepare("UPDATE customers SET google_id = ?, auth_provider = 'google' WHERE id = ? AND google_id IS NULL");
    $upd->bind_param('si', $googleId, $customerId);
    $upd->execute();
    $upd->close();
} else {
    $ins = $conn->prepare("INSERT INTO customers (full_name, email, google_id, auth_provider) VALUES (?, ?, ?, 'google')");
    $ins->bind_param('sss', $fullName, $email, $googleId);
    $ins->execute();
    $customerId = (int) $conn->insert_id;
    $ins->close();
}

// 4. Set customer session
session_regenerate_id(true);
$_SESSION['customer_id']    = $customerId;
$_SESSION['customer_name']  = $fullName;
$_SESSION['customer_email'] = $email;

header('Location: menu.php');
exit;