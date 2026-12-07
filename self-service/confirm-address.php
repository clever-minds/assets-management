<?php
/**
 * Self-service: confirm another email address (GitHub #308).
 *
 * Opened from the link emailed to an address a person added under My account -> Your email
 * addresses. Opening it proves they can read that mailbox, so the address is linked to their
 * account: mail from it files under them and shows in their portal. It never signs anybody in
 * (linked addresses are for mail only), so this page needs no session - the token is the proof.
 * Single use, 24 hours, stored hashed (user_email_claims).
 *
 * Only the mailbox's owner reaches this page, so telling them an address could not be linked
 * (it is another account's) reveals nothing to anyone else.
 *
 * @wiki Linked-Email-Addresses-Developer-Guide
 */
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/user_emails.php';

$heading = 'Link invalid or expired';
$message = 'This confirmation link is no longer valid. Add the address again under My account to get a fresh one.';

$token = (string)($_GET['token'] ?? '');
if ($token !== '' && preg_match('/^[0-9a-f]{64}$/i', $token)) {
    try {
        $conn = connectToDatabase();
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        if (userEmailsReady($conn)) {
            $st = $conn->prepare("SELECT id, user_id, email FROM user_email_claims WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()");
            $st->execute([hash('sha256', strtolower($token))]);
            $claim = $st->fetch(PDO::FETCH_ASSOC);
            if ($claim) {
                // Single use, whatever happens next.
                $conn->prepare("DELETE FROM user_email_claims WHERE id = ?")->execute([(int)$claim['id']]);
                $r = userLinkEmail($conn, null, (int)$claim['user_id'], (string)$claim['email'], 'portal');
                if ($r['ok'] || ($r['reason'] ?? '') === 'already_yours') {
                    $heading = 'Address confirmed';
                    $message = 'Emails you send from ' . $claim['email'] . ' are now filed under your account and show in your portal. Replies still go to the address you wrote from. You still sign in with your main address.';
                } else {
                    $heading = 'This address could not be added';
                    $message = 'It already belongs to another account here. If both are yours, ask the service desk to join them.';
                }
            }
        }
    } catch (Throwable $e) {
        error_log('confirm-address: ' . $e->getMessage());
        $message = 'Something went wrong confirming this address. Please try again from My account.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/svg+xml" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm your address - FreeITSM</title>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, -apple-system, BlinkMacSystemFont, 'SF Pro Text', system-ui, sans-serif;
            background:
                radial-gradient(900px 520px at 18% 12%, rgba(5, 150, 105, 0.28), transparent 60%),
                radial-gradient(760px 500px at 85% 88%, rgba(12, 86, 121, 0.28), transparent 58%),
                linear-gradient(135deg, #09131c 0%, #0d2633 55%, #0c3b3c 100%);
            color: #0f172a;
            display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0;
        }
        .card {
            background: #fff; border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 24px 60px rgba(3, 7, 18, 0.45), 0 4px 16px rgba(3, 7, 18, 0.25);
            max-width: 440px; width: 90%; padding: 40px 34px; text-align: center;
        }
        h1 { font-size: 1.4rem; font-weight: 700; letter-spacing: -0.02em; margin: 0 0 10px; color: #0f172a; }
        p { color: #475569; line-height: 1.6; margin: 0 0 22px; }
        a.btn {
            display: inline-block;
            background: linear-gradient(135deg, #059669 0%, #0c5679 100%);
            color: #fff; text-decoration: none;
            padding: 11px 24px; border-radius: 9px; font-weight: 600;
            box-shadow: 0 4px 14px rgba(5, 150, 105, 0.26);
        }
    </style>
</head>
<body>
    <div class="card">
        <h1><?php echo htmlspecialchars($heading); ?></h1>
        <p><?php echo htmlspecialchars($message); ?></p>
        <a class="btn" href="index.php">Go to the portal</a>
    </div>
</body>
</html>
