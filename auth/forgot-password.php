<?php
/**
 * Forgot Password page
 * Accepts username or email and sends a password reset link via the configured mailbox.
 */
session_start();

// BASE_URL: this page is reachable as /forgot-password and as /auth/forgot-password.php,
// so every link it emits has to be absolute. config.php is what defines it (#74).
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/i18n_guarded.php';
i18nGuardedInit('auth');

// Already logged in
if (isset($_SESSION['analyst_id'])) {
    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/') . 'index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="<?= trLocale() ?>">
<head>
    <link rel="icon" type="image/svg+xml" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(pageTitle(null, tr('forgot_title', 'Forgot Password'))); ?></title>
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

        .container {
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
            max-width: 416px;
        }
        /* On a phone the 40px padding leaves the fields a narrow column. */
        @media (max-width: 480px) {
            .container { padding: var(--space-6, 24px) var(--space-5, 20px); }
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
        }

        .header .icon {
            width: 46px;
            height: 46px;
            padding: 10px;
            border-radius: 12px;
            background: #e6f2f7;
            color: #0c5679;
            margin-bottom: 14px;
        }

        .header h1 {
            color: #0f172a;
            font-size: var(--font-size-4xl, 24px);
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 8px;
        }

        .header p {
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
            line-height: 1.5;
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

        .back-link {
            display: block;
            text-align: center;
            margin-top: 16px;
            color: #64748b;
            text-decoration: none;
            font-size: var(--font-size-md, 13px);
        }

        .back-link:hover { color: #0f172a; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <svg class="icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
            <h1><?= trh('forgot_title', 'Forgot Password') ?></h1>
            <p><?= trh('forgot_intro', "Enter your username or email address and we'll send you a link to reset your password.") ?></p>
        </div>

        <div id="msg" class="msg"></div>

        <div id="formFields">
            <div class="form-group">
                <label for="identifier"><?= trh('forgot_identifier', 'Username or Email') ?></label>
                <input type="text" id="identifier" autofocus autocomplete="username">
            </div>

            <button type="button" class="submit-btn" id="submitBtn" onclick="requestReset()"><?= trh('forgot_submit', 'Send Reset Link') ?></button>
        </div>

        <a href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>auth/login.php" class="back-link"><?= trh('back_to_login', 'Back to login') ?></a>
    </div>

    <script>
    document.getElementById('identifier').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') requestReset();
    });

    async function requestReset() {
        const identifier = document.getElementById('identifier').value.trim();
        const msgEl = document.getElementById('msg');
        const btn = document.getElementById('submitBtn');

        msgEl.className = 'msg';
        // No inline display here: it would beat the .msg.error / .msg.success rules, and no message could show again.

        if (!identifier) {
            msgEl.className = 'msg error';
            msgEl.textContent = <?= trj('forgot_err_missing', 'Please enter your username or email address.') ?>;
            return;
        }

        btn.disabled = true;
        btn.textContent = <?= trj('forgot_sending', 'Sending...') ?>;

        try {
            const resp = await fetch('<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>api/auth/request_password_reset.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ identifier: identifier })
            });
            const data = await resp.json();

            if (data.success) {
                msgEl.className = 'msg success';
                msgEl.textContent = data.message;
                document.getElementById('formFields').style.display = 'none';
            } else {
                msgEl.className = 'msg error';
                msgEl.textContent = data.error;
                btn.disabled = false;
                btn.textContent = <?= trj('forgot_submit', 'Send Reset Link') ?>;
            }
        } catch (e) {
            msgEl.className = 'msg error';
            msgEl.textContent = <?= trj('err_generic', 'Something went wrong. Please try again.') ?>;
            btn.disabled = false;
            btn.textContent = <?= trj('forgot_submit', 'Send Reset Link') ?>;
        }
    }
    </script>
</body>
</html>
