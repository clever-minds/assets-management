<?php
/**
 * Self-Service Portal Registration Page
 */
session_start();

if (isset($_SESSION['ss_user_id'])) {
    header('Location: index.php');
    exit;
}

require_once '../config.php';
require_once '../includes/functions.php';
require_once '../includes/branding.php';   // the organisation's logo (GH #87)
require_once '../includes/self_service.php';
require_once '../includes/i18n.php';
I18n::initFromSession();

// If self-registration isn't enabled, there's no page to show — send them to login.
try {
    if (!selfServiceRegistrationEnabled(connectToDatabase())) {
        header('Location: login.php');
        exit;
    }
} catch (Exception $e) {
    header('Location: login.php');
    exit;
}

$translationNamespaces = ['common', 'self-service'];
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(I18n::getLocale()); ?>">
<head>
    <link rel="icon" type="image/svg+xml" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(t('self-service.register.title')); ?></title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', 'Inter', ui-sans-serif, -apple-system, BlinkMacSystemFont, 'SF Pro Text', system-ui, sans-serif;
            background:
                radial-gradient(900px 520px at 18% 12%, rgba(5, 150, 105, 0.28), transparent 60%),
                radial-gradient(760px 500px at 85% 88%, rgba(12, 86, 121, 0.28), transparent 58%),
                linear-gradient(135deg, #09131c 0%, #0d2633 55%, #0c3b3c 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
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
        .login-container {
            position: relative;
            z-index: 1;
            background: #ffffff;
            padding: 38px 36px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 24px 60px rgba(3, 7, 18, 0.45), 0 4px 16px rgba(3, 7, 18, 0.25);
            width: 100%;
            max-width: 416px;
        }
        .login-header {
            text-align: center;
            margin-bottom: 28px;
        }
        .login-header img {
            width: 250px;
            max-width: 100%;
            height: auto;
            margin-bottom: 22px;
        }
        .login-header h1 {
            color: #0f172a;
            font-size: var(--font-size-4xl, 24px);
            font-weight: 700;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }
        .login-header p {
            color: #475569;
            font-size: var(--font-size-lg, 14px);
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            margin-bottom: 6px;
            color: #334155;
            font-size: 13px;
            font-weight: 600;
        }
        .form-group input {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #d5dde7;
            border-radius: 9px;
            background: #f8fafc;
            color: #0f172a;
            font-family: inherit;
            font-size: var(--font-size-xl, 16px);
            transition: border-color 0.2s, box-shadow 0.2s, background-color 0.2s;
        }
        .form-group input:focus {
            outline: none;
            background: #ffffff;
            border-color: #059669;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.14);
        }
        .form-hint {
            font-size: var(--font-size-sm, 12px);
            color: #64748b;
            margin-top: 4px;
        }
        .error-message {
            background: #fef2f2;
            color: #991b1b;
            padding: 11px 13px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: var(--font-size-lg, 14px);
            border: 1px solid #fecaca;
            border-left: 4px solid #dc2626;
            display: none;
        }
        .success-message {
            background: #ecfdf5;
            color: #065f46;
            padding: 11px 13px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: var(--font-size-lg, 14px);
            border: 1px solid #a7f3d0;
            border-left: 4px solid #059669;
            display: none;
        }
        .login-button {
            width: 100%;
            padding: 12px 16px;
            background: linear-gradient(135deg, #059669 0%, #0c5679 100%);
            color: white;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(5, 150, 105, 0.26);
            transition: transform 0.16s ease, box-shadow 0.16s ease, filter 0.16s ease;
        }
        .login-button:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(5, 150, 105, 0.34); filter: brightness(1.05); }
        .login-button:active { transform: translateY(0); }
        .login-button:disabled { opacity: 0.7; cursor: not-allowed; transform: none; }
        .login-links {
            text-align: center;
            margin-top: 20px;
            font-size: var(--font-size-lg, 14px);
        }
        .login-links a {
            color: #059669;
            font-weight: 500;
            text-decoration: none;
        }
        .login-links a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <img src="<?php echo htmlspecialchars(brandingLogoUrl()); ?>" alt="Company Logo">
            <h1><?php echo htmlspecialchars(t('self-service.register.heading')); ?></h1>
            <p><?php echo htmlspecialchars(t('self-service.register.subtitle')); ?></p>
        </div>

        <div class="error-message" id="errorMsg"></div>
        <div class="success-message" id="successMsg"></div>

        <form id="registerForm" onsubmit="return handleRegister(event)">
            <div class="form-group">
                <label for="email"><?php echo htmlspecialchars(t('self-service.register.email')); ?></label>
                <input type="email" id="email" required autofocus autocomplete="email">
            </div>
            <div class="form-group">
                <label for="displayName"><?php echo htmlspecialchars(t('self-service.register.full_name')); ?></label>
                <input type="text" id="displayName" required autocomplete="name">
            </div>
            <div class="form-group">
                <label for="password"><?php echo htmlspecialchars(t('self-service.register.password')); ?></label>
                <input type="password" id="password" required minlength="8" autocomplete="new-password">
                <div class="form-hint"><?php echo htmlspecialchars(t('self-service.register.password_hint')); ?></div>
            </div>
            <div class="form-group">
                <label for="confirmPassword"><?php echo htmlspecialchars(t('self-service.register.confirm_password')); ?></label>
                <input type="password" id="confirmPassword" required minlength="8" autocomplete="new-password">
            </div>
            <button type="submit" class="login-button" id="registerBtn"><?php echo htmlspecialchars(t('self-service.register.submit')); ?></button>
        </form>

        <div class="login-links">
            <a href="login.php"><?php echo htmlspecialchars(t('self-service.register.have_account')); ?></a>
        </div>
    </div>

    <script>window.translations = <?php echo json_encode(I18n::exportForJs($translationNamespaces), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;</script>
    <script src="../assets/js/i18n.js?v=4"></script>
    <script>
    async function handleRegister(e) {
        e.preventDefault();
        const btn = document.getElementById('registerBtn');
        const errEl = document.getElementById('errorMsg');
        const successEl = document.getElementById('successMsg');
        errEl.style.display = 'none';
        successEl.style.display = 'none';

        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirmPassword').value;

        if (password !== confirmPassword) {
            errEl.textContent = t('self-service.register.passwords_mismatch');
            errEl.style.display = 'block';
            return;
        }

        btn.disabled = true;
        btn.textContent = t('self-service.register.creating');

        try {
            const resp = await fetch('../api/self-service/register.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    email: document.getElementById('email').value.trim(),
                    display_name: document.getElementById('displayName').value.trim(),
                    password: password,
                    confirm_password: confirmPassword
                })
            });
            const data = await resp.json();
            if (data.success && data.pending) {
                // Verification required — email sent. Show the message, hide the form.
                document.getElementById('registerForm').style.display = 'none';
                successEl.textContent = data.message || 'Check your inbox to confirm your account.';
                successEl.style.display = 'block';
            } else if (data.success) {
                window.location.href = 'index.php';
            } else {
                errEl.textContent = data.error;
                errEl.style.display = 'block';
                btn.disabled = false;
                btn.textContent = t('self-service.register.submit');
            }
        } catch (err) {
            errEl.textContent = t('self-service.register.register_failed');
            errEl.style.display = 'block';
            btn.disabled = false;
            btn.textContent = t('self-service.register.submit');
        }
    }
    </script>
</body>
</html>
