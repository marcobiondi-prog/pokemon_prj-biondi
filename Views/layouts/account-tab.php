<?php
$isSubdir = str_contains($_SERVER['REQUEST_URI'] ?? '', '/pokemon/lan_challenge-/public');
$linkPrefix = $linkPrefix ?? ($isSubdir ? '/pokemon/lan_challenge-/public/?url=' : '?url=');
$homeUrl = $homeUrl ?? ($isSubdir ? '/pokemon/lan_challenge-/public/' : './?url=dashboard');
?>
<div class="user-menu">
    <button type="button" class="user-menu-toggle" aria-expanded="false" aria-haspopup="true">
        <span class="user-avatar"><?php echo htmlspecialchars(strtoupper(substr($user['name'] ?? 'U', 0, 1))); ?></span>
        <span><?php echo htmlspecialchars($user['name'] ?? 'Utente'); ?></span>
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
