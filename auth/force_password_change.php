<?php
/**
 * Force Password Change
 * Shown when a user's password has expired per the password policy
 */
session_start();
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n_guarded.php';
i18nGuardedInit('auth');

// Must be logged in with expired password flag
if (!isset($_SESSION['analyst_id']) || empty($_SESSION['password_expired'])) {
    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/') . 'auth/login.php');
    exit;
}

$analyst_name = $_SESSION['analyst_name'] ?? 'Analyst';

// Once the password is changed: the page that sent them to sign in, or the landing page.
require_once __DIR__ . '/../includes/base_url.php';
require_once __DIR__ . '/../includes/login_return.php';
// Peeked, not used up, so reloading this page keeps it.
$afterChange = loginReturnPeek() ?? ((defined('BASE_URL') ? BASE_URL : '/') . 'index.php');
?>
<!DOCTYPE html>
<html lang="<?= trLocale() ?>">
<head>
    <?php require_once __DIR__ . '/../includes/csrf.php'; echo csrfHeadTags(); /* S4: this page skips functions.php */ ?>
    <link rel="icon" type="image/svg+xml" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(pageTitle(null, tr('expired_title', 'Change Password'))); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, -apple-system, BlinkMacSystemFont, 'SF Pro Text', system-ui, sans-serif;
            background:
                radial-gradient(900px 520px at 18% 12%, rgba(14, 116, 144, 0.34), transparent 60%),
                radial-gradient(760px 500px at 85% 88%, rgba(15, 118, 110, 0.24), transparent 58%),
                linear-gradient(135deg, #09111e 0%, #0f273c 55%, #0c3d4f 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            position: relative;
        }
        body::after {
            content: '';
            position: fixed;
            inset: 0;
            background-image: radial-gradient(rgba(255, 255, 255, 0.06) 1px, transparent 1px);
            background-size: 28px 28px;
            pointer-events: none;
            z-index: 0;
        }

        .change-container {
            position: relative;
            z-index: 1;
            background: var(--surface, #fff);
            padding: 38px 36px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 24px 60px rgba(3, 7, 18, 0.45), 0 4px 16px rgba(3, 7, 18, 0.25);
            /* Full width less a margin each side, so on a phone the card never
               touches the screen edges. */
            width: calc(100% - 2 * var(--space-5, 20px));
            max-width: 420px;
        }
        /* On a phone the 40px padding leaves the fields a narrow column. */
        @media (max-width: 480px) {
            .change-container { padding: var(--space-6, 24px) var(--space-5, 20px); }
        }

        .change-header {
            text-align: center;
            margin-bottom: 24px;
        }

        .change-header .icon {
            width: 46px;
            height: 46px;
            padding: 10px;
            border-radius: 12px;
            background: #fef3c7;
            color: #d97706;
            margin-bottom: 14px;
        }

        .change-header h1 {
            color: #0f172a;
            font-size: var(--font-size-4xl, 24px);
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 8px;
        }

        .change-header p {
            color: #475569;
            font-size: var(--font-size-lg, 14px);
            line-height: 1.5;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #334155;
            font-weight: 600;
            font-size: var(--font-size-md, 13px);
        }

        .form-group input {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #d5dde7;
            border-radius: 9px;
            background: #f8fafc;
            color: #0f172a;
            font-family: inherit;
            font-size: var(--font-size-lg, 14px);
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }

        .form-group input:focus {
            outline: none;
            background: #ffffff;
            border-color: #0c5679;
            box-shadow: 0 0 0 3px rgba(12, 86, 121, 0.14);
        }

        .msg {
            padding: 10px 14px;
            border-radius: 9px;
            margin-bottom: 16px;
            font-size: var(--font-size-md, 13px);
            display: none;
        }

        .msg.error {
            display: block;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
        }

        .msg.success {
            display: block;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            border-left: 4px solid #059669;
        }

        .submit-btn {
            width: 100%;
            padding: 12px 16px;
            background: linear-gradient(135deg, #0c5679 0%, #0f766e 100%);
            color: white;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(12, 86, 121, 0.26);
            transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
        }

        .submit-btn:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(12, 86, 121, 0.34); filter: brightness(1.05); }
        .submit-btn:active { transform: translateY(0); }
        .submit-btn:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

        .logout-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #64748b;
            text-decoration: none;
            font-size: var(--font-size-md, 13px);
        }

        .logout-link:hover { color: #0f172a; }
    </style>
</head>
<body>
    <div class="change-container">
        <div class="change-header">
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
                <line x1="12" y1="9" x2="12" y2="13"></line>
                <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
            <h1><?= trh('expired_heading', 'Password Expired') ?></h1>
            <p><?= trh('expired_intro', 'Your password has expired and must be changed before you can continue.') ?></p>
        </div>

        <div id="msg" class="msg"></div>

        <div class="form-group">
            <label for="currentPw"><?= trh('expired_current_pw', 'Current Password') ?></label>
            <input type="password" id="currentPw" autocomplete="current-password" autofocus>
        </div>

        <div class="form-group">
            <label for="newPw"><?= trh('new_password', 'New Password') ?></label>
            <input type="password" id="newPw" autocomplete="new-password">
        </div>

        <div class="form-group">
            <label for="confirmPw"><?= trh('expired_confirm_pw', 'Confirm New Password') ?></label>
            <input type="password" id="confirmPw" autocomplete="new-password">
        </div>

        <button type="button" class="submit-btn" id="submitBtn" onclick="changePassword()"><?= trh('expired_submit', 'Change Password') ?></button>
        <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>auth/analyst_logout.php" class="logout-link"><?= trh('expired_logout', 'Logout instead') ?></a>
    </div>

    <script>
    async function changePassword() {
        const msgEl = document.getElementById('msg');
        const btn = document.getElementById('submitBtn');
        msgEl.className = 'msg';
        // No inline display here: it would beat the .msg.error / .msg.success rules, and no message could show again.

        const current = document.getElementById('currentPw').value;
        const newPw = document.getElementById('newPw').value;
        const confirm = document.getElementById('confirmPw').value;

        if (!current || !newPw || !confirm) {
            msgEl.className = 'msg error';
            msgEl.textContent = <?= trj('expired_err_all', 'All fields are required') ?>;
            return;
        }

        btn.disabled = true;
        btn.textContent = <?= trj('expired_working', 'Changing...') ?>;

        try {
            const resp = await fetch('<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>api/myaccount/change_password.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    current_password: current,
                    new_password: newPw,
                    confirm_password: confirm
                })
            });
            const data = await resp.json();

            if (data.success) {
                msgEl.className = 'msg success';
                msgEl.textContent = <?= trj('expired_success', 'Password changed successfully. Redirecting...') ?>;
                setTimeout(() => { window.location.href = <?php echo json_encode($afterChange, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES); ?>; }, 1500);
            } else {
                msgEl.className = 'msg error';
                msgEl.textContent = data.error;
                btn.disabled = false;
                btn.textContent = <?= trj('expired_submit', 'Change Password') ?>;
            }
        } catch (e) {
            msgEl.className = 'msg error';
            msgEl.textContent = <?= trj('expired_err_failed', 'Failed to change password. Please try again.') ?>;
            btn.disabled = false;
            btn.textContent = <?= trj('expired_submit', 'Change Password') ?>;
        }
    }

    // Enter key submits
    document.querySelectorAll('input').forEach(input => {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') changePassword();
        });
    });
    </script>
</body>
</html>
