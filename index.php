<?php
/**
 * Index - ITSM Module Selection
 * Landing page showing available modules when logged in
 */
session_start();
require_once 'config.php';
require_once 'includes/functions.php';
require_once 'includes/branding.php';   // the organisation's logo (GH #87)

/* The landing page's appearance. Same rules as the two sign-in screens.
   ⚠️ This one defaults to `bg_style = theme`, meaning it emits NO background
   and the page keeps its own — which has a dark-mode variant. Overriding
   that by default would have broken dark mode for every install as a side
   effect of adding a setting. */
$brandNone    = isset($_GET['nobranding']);
$brandPreview = isset($_GET['preview']) && !empty($_SESSION['is_admin']);
$brand        = $brandNone ? null : brandingLoginDesign(null, 'home'); // sessionIsAdmin() — gates the System card below
require_once 'includes/landing.php';   // where an unauthenticated visitor goes (discussion #63)

// Check if user is logged in
if (!isset($_SESSION['analyst_id'])) {
    // Which front door? An analyst's own preference (cached in a cookie, because
    // there is no session to read it from yet) beats the install-wide default.
    // Both login URLs still work when typed directly — this only decides where
    // "/" sends somebody who has expressed no opinion by choosing a URL.
    try {
        $target = landingResolve(connectToDatabase());
    } catch (Exception $e) {
        // Never let a database blip lock people out. The real path, not the rewritten
        // one: this is the branch that runs when the database is unreachable, which is
        // exactly the state a brand new install is in before db_config.php is filled
        // in — so it must not depend on a rewrite rule being read. (#68)
        $target = 'auth/login.php';
    }
    header('Location: ' . $target);
    exit;
}

// Signed in on the way to an emailed report's download link (5.3.0): the link set
// this cookie before sending them to sign in, so take them back to it. Only a
// 64-hex token is accepted, and the destination is fixed - the cookie cannot send
// anyone anywhere else. The link itself still checks it is theirs.
if (isset($_COOKIE['freeitsm_report_return'])) {
    $reportReturn = (string)$_COOKIE['freeitsm_report_return'];
    setcookie('freeitsm_report_return', '', ['expires' => time() - 3600, 'path' => defined('BASE_URL') ? BASE_URL : '/']);
    if (preg_match('/^[0-9a-f]{64}$/', $reportReturn)) {
        header('Location: ' . (defined('BASE_URL') ? BASE_URL : '/') . 'api/system/report_download.php?t=' . $reportReturn);
        exit;
    }
}

require_once 'includes/waffle-menu.php';

$analyst_name = $_SESSION['analyst_name'] ?? 'Analyst';
$allowed_modules = $_SESSION['allowed_modules'] ?? null;

// This page is already translated server-side, but it was the ONE page that
// never shipped the client-side half — so window.t did not exist here, and the
// notification bell (rendered from renderHeaderRight on every page, this one
// included) threw on its first line and never made its request. GH #78.
// 'common' is what the shared header needs; the page's own strings live there too.
$translationNamespaces = ['common'];
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars(I18n::getLocale()); ?>" data-theme="<?php echo htmlspecialchars(Theme::active()); ?>" data-theme-mode="<?php echo htmlspecialchars(Theme::mode()); ?>">
<head>
    <link rel="icon" type="image/svg+xml" href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>favicon.svg">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(pageTitle()); ?></title>
    <script>window.translations = <?php echo json_encode(I18n::exportForJs($translationNamespaces), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;</script>
    <script src="assets/js/i18n.js?v=4"></script>
    <link rel="stylesheet" href="assets/css/theme.css?v=29">
    <link rel="stylesheet" href="assets/css/inbox.css?v=97">
    <style>
        body {
            background: var(--login-bg,
                radial-gradient(1200px 520px at 15% -10%, rgba(12, 86, 121, 0.10), transparent 60%),
                radial-gradient(900px 480px at 88% 8%, rgba(15, 118, 110, 0.08), transparent 55%),
                linear-gradient(180deg, #f3f5f8 0%, #eaeff5 100%));
            min-height: 100vh;
            height: auto;
            overflow: auto;
            display: flex;
            flex-direction: column;
        }

        /* Dark palettes: deep obsidian canvas with subtle atmospheric depth. */
        [data-theme-mode="dark"] body {
            background: var(--login-bg,
                radial-gradient(1000px 500px at 15% -10%, rgba(56, 152, 196, 0.14), transparent 60%),
                radial-gradient(900px 460px at 88% 8%, rgba(15, 118, 110, 0.10), transparent 55%),
                linear-gradient(180deg, var(--app-bg, #0c1017) 0%, #101722 100%));
        }

        .landing-header {
            background:
                radial-gradient(circle at 8% -45%, rgba(56, 152, 196, 0.25), transparent 46%),
                linear-gradient(125deg, #0b1b2b 0%, #0c4461 65%, #0e596e 100%);
            color: #ffffff;
            padding: 14px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.10);
            box-shadow: 0 4px 18px rgba(15, 23, 42, 0.12);
            position: relative;
            z-index: 2;
        }

        [data-theme="dark"] .landing-header {
            box-shadow: inset 0 0 0 2000px rgba(0, 0, 0, 0.35), 0 4px 16px rgba(0, 0, 0, 0.4);
        }

        .landing-header h1 {
            font-size: var(--font-size-2xl, 18px);
            font-weight: 600;
            letter-spacing: -0.015em;
            margin: 0;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .landing-brand-dot {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            background: linear-gradient(135deg, #34d399, #38bdf8);
            box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.14);
            flex-shrink: 0;
        }
        /* ---- branding designer hooks (#1427) ----
           ⚠️ `--login-bg` is NOT set on this page unless an administrator has
           chosen a background, so the theme-aware default below — including its
           dark-mode variant — is what renders out of the box. */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, var(--login-dim, 0));
            pointer-events: none;
            z-index: 0;
        }
        .login-strip {
            position: fixed;
            left: 0;
            right: 0;
            z-index: 5;
            padding: 10px 16px;
            text-align: center;
            font-size: var(--font-size-lg, 14px);
            line-height: 1.4;
        }
        .login-strip-banner { background: var(--login-banner-bg, #111827); color: var(--login-banner-fg, #fff); font-weight: 600; }
        .login-strip-banner[data-at="top"]    { top: 0; }
        .login-strip-banner[data-at="bottom"] { bottom: 0; }
        .login-strip-footer {
            bottom: 0;
            color: var(--login-footer-fg, #fff);
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.45);
            font-size: var(--font-size-md, 13px);
        }
        body:has(.login-strip-banner[data-at="bottom"]) .login-strip-footer { bottom: 42px; }
        body[data-logo-pos="hidden"] .company-logo { display: none; }
        /* 🔴 These were TWO rules, and the second one — a plain `width: 300px`
           that predates the designer — sat after the first with the same
           specificity, so it won every time and the logo size setting did
           NOTHING on this screen. One rule now, so there is nothing left to
           override it. Found while adding the height setting.
           Both settings are MAXIMA and the logo keeps its own proportions. */
        .company-logo {
            width: auto;
            height: auto;
            max-width: min(var(--login-logo-size, 300px), 100%);
            max-height: var(--login-logo-height, none);
            margin-bottom: 30px;
        }

        .header-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .landing-container {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 36px 24px;
            position: relative;
            z-index: 1;
        }

        .welcome-text {
            text-align: center;
            margin-bottom: 24px;
        }

        .welcome-text h2 {
            font-size: 30px;
            font-weight: 600;
            letter-spacing: -0.025em;
            color: var(--text, #0f172a);
            margin: 0 0 8px 0;
        }

        .welcome-text p {
            font-size: var(--font-size-lg, 14px);
            color: var(--text-muted, #475569);
            margin: 0;
        }

        .home-filter-wrap {
            position: relative;
            width: 100%;
            max-width: 380px;
            margin: 0 auto 28px;
        }
        .home-filter-wrap svg {
            position: absolute;
            left: 13px;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            color: var(--text-faint, #94a3b8);
            pointer-events: none;
        }
        .home-filter-input {
            width: 100%;
            box-sizing: border-box;
            padding: 10px 36px 10px 38px;
            border: 1px solid var(--border, #dde3ec);
            border-radius: 999px;
            background: var(--surface, #fff);
            color: var(--text, #0f172a);
            font-family: inherit;
            font-size: var(--font-size-md, 13px);
            box-shadow: var(--shadow-1);
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .home-filter-input:focus {
            outline: none;
            border-color: var(--accent, #0c5679);
            box-shadow: 0 0 0 3px color-mix(in srgb, var(--accent, #0c5679) 16%, transparent), var(--shadow-1);
        }
        .home-filter-kbd {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            font-size: var(--font-size-xs, 11px);
            font-family: var(--font-mono, monospace);
            color: var(--text-faint, #94a3b8);
            background: var(--surface-3, #f1f4f9);
            border: 1px solid var(--border, #dde3ec);
            border-radius: 5px;
            padding: 1px 6px;
            pointer-events: none;
        }

        .modules-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 14px;
            max-width: 1200px;
            width: 100%;
            justify-content: center;
        }

        .module-card {
            position: relative;
            background: var(--surface, #fff);
            border-radius: 14px;
            padding: 18px 10px 16px;
            text-align: center;
            text-decoration: none;
            color: var(--text, #0f172a);
            box-shadow: var(--shadow-1, 0 1px 3px rgba(15, 23, 42, 0.06));
            transition: transform 0.18s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.18s ease, border-color 0.18s ease;
            border: 1px solid var(--border, #dde3ec);
            overflow: hidden;
        }
        .module-card::after {
            content: '';
            position: absolute;
            left: 16px;
            right: 16px;
            bottom: 0;
            height: 3px;
            border-radius: 3px 3px 0 0;
            background: var(--card-accent, var(--accent, #0c5679));
            opacity: 0;
            transform: scaleX(0.4);
            transition: opacity 0.18s ease, transform 0.18s ease;
        }

        .module-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-2, 0 8px 24px rgba(15, 23, 42, 0.1));
        }
        .module-card:hover::after {
            opacity: 1;
            transform: scaleX(1);
        }

        <?php foreach (getModuleColors() as $key => $c): ?>
        .module-card.<?php echo $key; ?> { --card-accent: <?php echo $c[0]; ?>; }
        .module-card.<?php echo $key; ?>:hover { border-color: color-mix(in srgb, <?php echo $c[0]; ?> 65%, var(--border, #dde3ec)); }
        <?php endforeach; ?>

        .module-icon {
            width: 48px;
            height: 48px;
            border-radius: 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 10px;
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.28), 0 4px 10px rgba(15, 23, 42, 0.12);
            transition: transform 0.18s cubic-bezier(0.34, 1.4, 0.64, 1);
        }
        .module-card:hover .module-icon {
            transform: scale(1.06);
        }

        .module-icon svg {
            width: 23px;
            height: 23px;
            color: white;
        }

        <?php foreach (getModuleColors() as $key => $c): ?>
        .module-icon.<?php echo $key; ?> { background: linear-gradient(145deg, <?php echo $c[0]; ?>, <?php echo $c[1]; ?>); }
        <?php endforeach; ?>

        .module-name {
            font-size: var(--font-size-md, 13px);
            font-weight: 600;
            letter-spacing: -0.01em;
            line-height: 1.3;
        }

        .footer {
            text-align: center;
            padding: 20px;
            color: var(--text-faint, #999);
            font-size: var(--font-size-sm, 12px);
        }

        /* ====================================================================
           Mobile (on-the-go analyst) — landing page reflow.
           Self-contained @media block rather than linking assets/css/mobile.css:
           that file carries tickets-inbox body/pane rules (body{height:100dvh},
           .main-container{overflow:hidden}) that would clip this scrolling page.
           Above 768px nothing here applies, so the desktop render is unchanged.
           ==================================================================== */
        @media (max-width: 768px) {
            .landing-header { padding: 12px 14px; }
            .landing-header h1 { font-size: var(--font-size-xl, 16px); }

            .landing-container { padding: 24px 14px 32px; justify-content: flex-start; }

            /* A cap, not a size — setting `width` here would override the
               administrator's choice AND fix a dimension the logo needs free to
               keep its shape. */
            .company-logo { max-width: min(220px, 70%); margin-bottom: 20px; }

            .welcome-text { margin-bottom: 28px; }
            .welcome-text h2 { font-size: var(--font-size-4xl, 24px); }
            .welcome-text p { font-size: var(--font-size-lg, 14px); }

            /* Fixed 7 columns → an adaptive icon grid that fits any phone width
               (~3 across on a 360px screen, 4 on a larger phone). */
            .modules-grid {
                grid-template-columns: repeat(auto-fill, minmax(88px, 1fr));
                gap: 10px;
            }
            .module-card { padding: 14px 6px; border-radius: 12px; }
            .module-icon { width: 42px; height: 42px; margin-bottom: 8px; }
            .module-name { font-size: var(--font-size-sm, 12px); line-height: 1.25; }

            /* Keep the account dropdown from overflowing off a narrow screen. */
            .user-menu { right: 8px; max-width: calc(100vw - 16px); }
        }
    </style>
</head>
<body<?php if ($brand): ?> data-logo-pos="<?php echo htmlspecialchars($brand['logo_position']); ?>" style="<?php echo htmlspecialchars(brandingLoginCss($brand)); ?>"<?php endif; ?>>
<?php if ($brand && $brand['banner_position'] !== 'off' && $brand['banner_text'] !== ''): ?>
    <div class="login-strip login-strip-banner" data-at="<?php echo htmlspecialchars($brand['banner_position']); ?>"><?php echo htmlspecialchars($brand['banner_text']); ?></div>
<?php endif; ?>
    <div class="landing-header">
        <h1><span class="landing-brand-dot" aria-hidden="true"></span><?php echo htmlspecialchars(t('common.home.header_title')); ?></h1>
        <?php renderHeaderRight($analyst_name, ''); ?>
    </div>
    <script>function closeWaffleMenu() {}</script>

    <div class="landing-container">
        <img src="<?php echo htmlspecialchars(brandingLogoUrl()); ?>" alt="Company Logo" class="company-logo">
        <div class="welcome-text">
            <h2><?php echo htmlspecialchars($brand && $brand['heading'] !== '' ? $brand['heading'] : t('common.home.welcome_heading')); ?></h2>
            <p data-tagline="1" data-default="<?php echo htmlspecialchars(t('common.home.welcome_subtitle')); ?>"><?php echo htmlspecialchars($brand && $brand['subheading'] !== '' ? $brand['subheading'] : t('common.home.welcome_subtitle')); ?></p>
        </div>

        <div class="home-filter-wrap">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>
            </svg>
            <input type="search" id="homeModuleFilter" class="home-filter-input" placeholder="Filter modules..." aria-label="Filter modules" autocomplete="off">
            <span class="home-filter-kbd" aria-hidden="true">/</span>
        </div>

        <div class="modules-grid" id="homeModulesGrid">
            <?php
            // Every module this analyst may open, in their own order (Preferences,
            // GH #187) - the same list, filter and order as the waffle menu, so a new
            // module appears here without this page being edited. This grid used to
            // be 27 hand-written blocks that each repeated the waffle's icon and link.
            foreach (analystVisibleModules($modules) as $key => $module): ?>
            <a href="<?php echo htmlspecialchars($module['path']); ?>" class="module-card <?php echo htmlspecialchars($key); ?>" title="<?php echo htmlspecialchars(t('common.modules.' . $key . '.description')); ?>">
                <div class="module-icon <?php echo htmlspecialchars($key); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <?php echo $module['icon']; ?>
                    </svg>
                </div>
                <div class="module-name"><?php echo htmlspecialchars($module['name']); ?></div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="footer">
        <?php echo htmlspecialchars(t('common.home.footer')); ?>
    </div>

    <!-- The landing page draws the header-right user menu (renderHeaderRight) but
         not the waffle-menu JS, so it must load the shared toast/confirm helpers
         itself — the logout button relies on showConfirm. (Both self-guard against
         double-loading.) -->
    <script src="assets/js/toast.js"></script>
    <script src="assets/js/confirm.js?v=7"></script>
    <script>
    (function () {
        var inp = document.getElementById('homeModuleFilter');
        var grid = document.getElementById('homeModulesGrid');
        if (!inp || !grid) return;
        var cards = Array.prototype.slice.call(grid.querySelectorAll('.module-card'));
        inp.addEventListener('input', function () {
            var q = inp.value.trim().toLowerCase();
            cards.forEach(function (c) {
                var txt = (c.textContent + ' ' + (c.getAttribute('title') || '')).toLowerCase();
                c.style.display = (!q || txt.indexOf(q) !== -1) ? '' : 'none';
            });
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === '/' && document.activeElement !== inp && !/INPUT|TEXTAREA|SELECT/.test((document.activeElement || {}).tagName || '')) {
                e.preventDefault();
                inp.focus();
            } else if (e.key === 'Escape' && document.activeElement === inp) {
                inp.value = '';
                inp.dispatchEvent(new Event('input'));
                inp.blur();
            }
        });
    })();
    </script>
    <?php renderSectionMemory();   // GH #376: the module cards reopen each module's last section, when that preference is on ?>
<?php if ($brand && $brand['footer_text'] !== ''): ?>
    <div class="login-strip login-strip-footer"><?php echo htmlspecialchars($brand['footer_text']); ?></div>
<?php endif; ?>
<?php if ($brandPreview) { $previewDefaultHeading = t('common.home.welcome_heading'); require __DIR__ . '/includes/branding_preview.php'; } ?>
</body>
</html>
