<?php
$navUser = function_exists('getCurrentUser') ? getCurrentUser() : null;
$currentUrl = $_GET['url'] ?? '';
$currentTab = $_GET['tab'] ?? 'challenges';
$isSubdir = str_contains($_SERVER['REQUEST_URI'] ?? '', '/pokemon/public');
$linkPrefix = $isSubdir ? '/pokemon/public/?url=' : '?url=';
$homeUrl = $isSubdir ? '/pokemon/public/' : './?url=dashboard';
$manifestUrl = $isSubdir ? '/pokemon/public/manifest.json' : './manifest.json';
$swUrl = $isSubdir ? '/pokemon/public/sw.js' : './sw.js';
$assetPrefix = $isSubdir ? '/pokemon/' : './';
$unreadMailCount = 0;
if ($navUser && !empty($navUser['email'])) {
    try {
        $headerMailModel = new \App\Models\MailModel();
        $unreadMailCount = $headerMailModel->countUnread((string) $navUser['email'], (int) ($navUser['id'] ?? 0));
    } catch (\Throwable $e) {
        $unreadMailCount = 0;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, viewport-fit=cover">

    <!-- PWA & Mobile Web App Settings -->
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="PokéChallenge">
    <meta name="application-name" content="PokéChallenge">
    <meta name="theme-color" content="#141b2d">
    <meta name="format-detection" content="telephone=no">
    <meta name="description" content="PokéChallenge Arena - Web App per sfide e battaglie Pokémon.">

    <title><?php echo htmlspecialchars($title ?? 'PokéChallenge — Pokédex Arena'); ?></title>

    <!-- Web App Manifest & Icons -->
    <link rel="manifest" href="<?php echo $manifestUrl; ?>">
    <link rel="icon" type="image/svg+xml" href="<?php echo $assetPrefix; ?>assets/img/icon.svg">
    <link rel="icon" type="image/png" sizes="192x192" href="<?php echo $assetPrefix; ?>assets/img/icon-192.png">
    <link rel="apple-touch-icon" href="<?php echo $assetPrefix; ?>assets/img/icon-192.png">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="/pokemon/assets/css/style.css?v=82">
</head>
<body>
    <div class="pokedex-frame">
        <div class="pokedex-shell">
            <!-- Hardware Top-Left Lens & 3 LEDs + Centered Title (Proposal 1) -->
            <div class="pokedex-hardware-top" aria-hidden="true">
                <span class="pokedex-lens"></span>
                <div class="pokedex-leds">
                    <span class="pokedex-led red"></span>
                    <span class="pokedex-led yellow"></span>
                    <span class="pokedex-led green"></span>
                </div>
            </div>
            <div class="pokedex-shell-title">POKÉDEX ARENA SYSTEM</div>

            <!-- Hardware Side Grips (Proposal 1) -->
            <span class="pokedex-grip pokedex-grip-left" aria-hidden="true"></span>
            <span class="pokedex-grip pokedex-grip-right" aria-hidden="true"></span>

            <!-- Metallic Bezel + Inner Minimalist Studio Screen (Proposal 3) -->
            <div class="pokedex-bezel">
                <div class="pokedex-screen">
                    <header class="studio-topbar">
                        <a href="<?php echo $homeUrl; ?>" class="studio-brand">
                            <svg class="studio-pokeball" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="16" cy="16" r="14" fill="#FFFFFF" stroke="#141B2D" stroke-width="2.5"/>
                                <path d="M2 16C2 8.268 8.268 2 16 2C23.732 2 30 8.268 30 16H2Z" fill="#EF4444" stroke="#141B2D" stroke-width="2.5"/>
                                <line x1="2" y1="16" x2="30" y2="16" stroke="#141B2D" stroke-width="2.5"/>
                                <circle cx="16" cy="16" r="4.5" fill="#FFFFFF" stroke="#141B2D" stroke-width="2.5"/>
                            </svg>
                            <span>PokéChallenge</span>
                        </a>

                        <?php if ($navUser): ?>
                            <nav class="studio-nav-pills" aria-label="Navigazione principale">
                                <a href="<?php echo $homeUrl; ?>" class="studio-nav-link <?php echo ($currentUrl === '' || $currentUrl === 'dashboard') ? 'is-active' : ''; ?>">
                                    Dashboard
                                </a>
                                <a href="<?php echo $linkPrefix; ?>challenges/create" class="studio-nav-link <?php echo str_starts_with($currentUrl, 'challenges') ? 'is-active' : ''; ?>">
                                    Crea Challenge
                                </a>
                                <a href="<?php echo $linkPrefix; ?>battle/play" class="studio-nav-link <?php echo str_starts_with($currentUrl, 'battle') ? 'is-active' : ''; ?>">
                                    Battaglia
                                </a>
                                <a href="<?php echo $linkPrefix; ?>mail" class="studio-nav-link studio-nav-mail <?php echo str_starts_with($currentUrl, 'mail') ? 'is-active' : ''; ?>">
                                    Posta
                                    <span id="nav-mail-badge" class="mail-unread-badge" style="<?php echo $unreadMailCount > 0 ? '' : 'display:none;'; ?>"><?php echo (int) $unreadMailCount; ?></span>
                                </a>
                            </nav>

                            <div class="user-menu">
                                <button type="button" class="user-menu-toggle" aria-expanded="false" aria-haspopup="true">
                                    <?php if (!empty($navUser['avatar'])): ?>
                                        <img src="<?php echo htmlspecialchars($navUser['avatar']); ?>" alt="Avatar" referrerpolicy="no-referrer" class="user-avatar" style="object-fit: cover; padding: 0;">
                                    <?php else: ?>
                                        <span class="user-avatar"><?php echo htmlspecialchars(strtoupper(substr($navUser['name'] ?? 'U', 0, 1))); ?></span>
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($navUser['name'] ?? 'Trainer'); ?></span>
                                    <svg class="caret" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                </button>
                                <div class="user-menu-dropdown">
                                    <a href="<?php echo $homeUrl; ?>" class="user-menu-item">
                                        <span class="user-menu-item-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20a8 8 0 1 0-8-8"></path><path d="M12 12 8 10"></path><path d="M12 12V6"></path></svg>
                                        </span>
                                        Dashboard
                                    </a>
                                    <a href="<?php echo $linkPrefix; ?>challenges/create" class="user-menu-item">
                                        <span class="user-menu-item-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 8v8"></path><path d="M8 12h8"></path></svg>
                                        </span>
                                        Crea Challenge
                                    </a>
                                    <a href="<?php echo $linkPrefix; ?>battle/play" class="user-menu-item">
                                        <span class="user-menu-item-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                                        </span>
                                        Battaglia Pokémon
                                    </a>
                                    <a href="<?php echo $linkPrefix; ?>mail" class="user-menu-item">
                                        <span class="user-menu-item-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                                        </span>
                                        PokéMail<?php if ($unreadMailCount > 0): ?> (<?php echo (int) $unreadMailCount; ?>)<?php endif; ?>
                                    </a>
                                    <a href="<?php echo $linkPrefix; ?>user/profile" class="user-menu-item">
                                        <span class="user-menu-item-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                        </span>
                                        Il Mio Profilo
                                    </a>
                                    <div class="user-menu-divider"></div>
                                    <a href="<?php echo $linkPrefix; ?>logout" class="user-menu-item logout">
                                        <span class="user-menu-item-icon">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
                                        </span>
                                        Esci
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </header>

                    <main class="studio-main">
                        <!-- PWA Install Banner (disponibile su Mobile, Tablet, Surface Pro 9 e Desktop 2K+) -->
                        <div id="pwa-install-banner" class="pwa-install-banner" style="display: none;" role="banner">
                            <div class="pwa-install-content">
                                <img src="<?php echo $assetPrefix; ?>assets/img/icon-192.png" alt="PokéChallenge App Icon" class="pwa-install-icon">
                                <div class="pwa-install-text">
                                    <strong>Installa PokéChallenge</strong>
                                    <span>Usa l'app come Web App dedicata con accesso rapido</span>
                                </div>
                            </div>
                            <div class="pwa-install-actions">
                                <button type="button" id="pwa-install-btn" class="pwa-btn-install">Installa App</button>
                                <button type="button" id="pwa-dismiss-btn" class="pwa-btn-dismiss" aria-label="Chiudi avviso">✕</button>
                            </div>
                        </div>
