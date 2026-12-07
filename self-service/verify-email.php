<?php
/**
 * Self-service email verification landing page.
 *
 * Opened from the confirmation link in a registration email. Validates the
 * token, then applies the parked password to the user (creating the users row
 * if this was a brand-new email), signs them in, and sends them to the portal.
 * This is the ONLY place a self-service password gets set from registration.
 */
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/tenancy.php';
require_once __DIR__ . '/../includes/users.php';   // userSignsInElsewhere()

$ok = false;
$heading = 'Link invalid or expired';
$message = 'This confirmation link is no longer valid. Please register again to get a fresh one.';

$token = (string)($_GET['token'] ?? '');
if ($token !== '' && preg_match('/^[0-9a-f]{64}$/i', $token)) {
    try {
        $conn = connectToDatabase();
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $tokenHash = hash('sha256', $token);

        $stmt = $conn->prepare(
            "SELECT id, email, password_hash, display_name
             FROM user_verification_tokens
             WHERE token_hash = ? AND expires_at > UTC_TIMESTAMP()"
        );
        $stmt->execute([$tokenHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $email = strtolower(trim($row['email']));

            // Guard against a race: if a real (password-set) account appeared in
            // the meantime, don't overwrite it.
            $u = $conn->prepare("SELECT id, password_hash, auth_provider_id FROM users WHERE email = ?");
            $u->execute([$email]);
            $existing = $u->fetch(PDO::FETCH_ASSOC);

            if ($existing && !empty($existing['password_hash'])) {
                $heading = 'Already confirmed';
                $message = 'This account is already set up. Please sign in.';
            } elseif (!$existing && (function () use ($conn, $email) {
                require_once __DIR__ . '/../includes/user_emails.php';
                $o = userEmailOwner($conn, $email);
                return $o && $o['kind'] === 'linked';
            })()) {
                // GH #308: the address is linked to an existing account, as one of its OTHER
                // addresses - it cannot become a second account of its own (one owner per
                // address). Only the mailbox's owner reaches this page, so saying so reveals
                // nothing to anyone else. Linked addresses never sign in (mail only).
                $conn->prepare("DELETE FROM user_verification_tokens WHERE email = ?")->execute([$email]);
                $heading = 'Use your main account';
                $message = 'This address is already linked to an account here as one of its other addresses. Please sign in with that account\'s main address.';
            } elseif ($existing && userSignsInElsewhere($conn, $existing['auth_provider_id'] ?? 0)) {
                // The same guard register.php applies, repeated here because the
                // token may have been issued BEFORE the account was linked to a
                // directory — a token minted yesterday must not be able to plant
                // a local password on an account that is now directory-backed.
                $heading = 'Use your work account';
                $message = 'This account now signs in with your work details. Please use those on the sign-in page.';
            } else {
                // Work out their company from the confirmed address. On the claim
                // path we only FILL A BLANK — an admin who has already filed this
                // person by hand outranks anything we can infer from a domain.
                $newTenantId = resolveTenantForNewUser($conn, $email);

                if ($existing) {
                    $conn->prepare("UPDATE users SET password_hash = ?, display_name = COALESCE(NULLIF(?, ''), display_name) WHERE id = ?")
                         ->execute([$row['password_hash'], $row['display_name'], $existing['id']]);
                    $userId = (int)$existing['id'];
                    if ($newTenantId !== null) {
                        $conn->prepare("UPDATE users SET tenant_id = ? WHERE id = ? AND tenant_id IS NULL")
                             ->execute([$newTenantId, $userId]);
                    }
                } else {
                    $conn->prepare("INSERT INTO users (email, display_name, password_hash, tenant_id, created_at) VALUES (?, ?, ?, ?, UTC_TIMESTAMP())")
                         ->execute([$email, $row['display_name'], $row['password_hash'], $newTenantId]);
                    $userId = (int)$conn->lastInsertId();
                }

                // Consume every pending token for this email.
                $conn->prepare("DELETE FROM user_verification_tokens WHERE email = ?")->execute([$email]);

                // Sign them in (same session shape as login/register).
                sessionPromoteToAuthenticated();   // rotate the session id — see includes/session_security.php
                $_SESSION['ss_user_id']    = $userId;
                $_SESSION['ss_user_email'] = $email;
                $_SESSION['ss_user_name']  = $row['display_name'] ?: $email;

                header('Location: index.php');
                exit;
            }
        }
    } catch (Exception $e) {
        error_log('verify-email error: ' . $e->getMessage());
        $message = 'Something went wrong confirming your account. Please try registering again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <link rel="icon" type="image/svg+xml" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm your account - FreeITSM</title>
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
        <a class="btn" href="login.php">Go to sign in</a>
    </div>
</body>
</html>
