<?php $title = 'Accetta Challenge - PokéChallenge'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $lp = $linkPrefix ?? '?url=';
    $cPokeId = (int) ($challengerPokemon['id'] ?? 0);
    $cPokeName = $challengerPokemon['nome'] ?? '';
    $cGif = $cPokeId > 0 ? "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$cPokeId}.gif" : '';
    $cArt = $cPokeId > 0 ? "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$cPokeId}.png" : '';
?>
<div class="challenge-form">
    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
        <h2 style="margin:0;">🎯 Invito alla Challenge!</h2>
        <span class="arena-mode-pill role-admin">👑 Admin: <?php echo htmlspecialchars($challengerName); ?></span>
    </div>

    <div class="pokemail-invite-card" style="margin: 12px 0 16px;">
        <div class="pokemail-invite-card-top">
            <?php if ($cPokeId > 0): ?>
                <img src="<?php echo htmlspecialchars($cGif); ?>" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($cArt); ?>';"
                     alt="<?php echo htmlspecialchars($cPokeName); ?>" class="pokemail-invite-sprite" onclick="openPokemonSheet(<?php echo $cPokeId; ?>)">
            <?php endif; ?>
            <div class="pokemail-invite-info">
                <div class="pokemail-invite-kicker">Challenge #<?php echo (int) $challenge['id']; ?></div>
                <div class="pokemail-invite-headline"><?php echo htmlspecialchars((string) $challenge['title']); ?></div>
                <div class="pokemail-invite-status-line"><?php echo nl2br(htmlspecialchars((string) $challenge['description'])); ?></div>
            </div>
        </div>
    </div>

    <form method="POST" action="<?php echo $lp; ?>challenges/join&token=<?php echo urlencode($token); ?>" class="form" id="joinChallengeForm">
        <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">

        <div class="form-group">
            <label for="guest_name">Il tuo nome Allenatore (Guest)</label>
            <input type="text" id="guest_name" name="guest_name" value="<?php echo htmlspecialchars($defaultGuestName); ?>" required class="form-control">
        </div>

        <div class="form-group">
            <label for="ch_join_poke_search">🔵 Scegli il tuo Pokémon per la Challenge <span style="font-weight:400;color:#64748b;">(opzionale)</span></label>
            <input type="text" id="ch_join_poke_search" placeholder="Es. Pikachu, Mewtwo, Blastoise, Lucario..." class="form-control" autocomplete="off" style="margin-bottom:8px;">
            <div id="ch_join_poke_list" class="poke-search-dropdown" style="display:none;"></div>
            <input type="hidden" id="ch_join_poke_id" name="pokemon_challenged_id">
            <div id="ch_join_preview" class="poke-preview-card poke-preview-p2" style="display:none;"></div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" style="width:100%;">🎯 Accetta e Accedi alla Challenge!</button>
        </div>
    </form>
</div>

<script>
const apiPrefix = '<?php echo $lp; ?>';
let worldPokemons = [];
fetch(apiPrefix + 'api/pokemon/list&limit=1025').then(r => r.json()).then(d => { worldPokemons = d.pokemons || []; }).catch(() => {});

const inp = document.getElementById('ch_join_poke_search');
const listEl = document.getElementById('ch_join_poke_list');
const hiddenEl = document.getElementById('ch_join_poke_id');
const prevEl = document.getElementById('ch_join_preview');

inp.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    if (!q) { hiddenEl.value = ''; listEl.style.display = 'none'; prevEl.style.display = 'none'; return; }
    const hits = worldPokemons.filter(p => p.name.toLowerCase().includes(q)).slice(0, 15);
    if (!hits.length) { listEl.innerHTML = '<div style="padding:8px;color:#64748b;font-size:13px;">Nessun Pokémon trovato</div>'; listEl.style.display = 'block'; return; }
    listEl.innerHTML = hits.map(p => `
        <div class="poke-search-row" onclick="pickChPoke(${p.id}, '${p.name.replace(/'/g, "\\'")}', '${p.gif}', '${p.fallback}')">
            <img src="${p.gif}" onerror="this.onerror=null;this.src='${p.fallback}';" class="poke-search-gif" alt="${p.name}">
            <strong>${p.name}</strong>
        </div>
    `).join('');
    listEl.style.display = 'block';
});

window.pickChPoke = function (id, name, gif, fb) {
    hiddenEl.value = id;
    inp.value = name;
    listEl.style.display = 'none';
    prevEl.innerHTML = `<div style="display:flex;align-items:center;gap:12px;"><img src="${gif}" onerror="this.onerror=null;this.src='${fb}';" style="width:60px;height:60px;object-fit:contain;"><strong>✓ ${name}</strong></div>`;
    prevEl.style.display = 'block';
};
</script>
<?php require __DIR__ . '/layouts/footer.php'; ?>
