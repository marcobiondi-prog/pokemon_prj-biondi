<?php $title = 'Accetta Sfida Remota - PokéChallenge'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $cPokeId = (int) ($challengerPokemon['id'] ?? 6);
    $cPokeName = $challengerPokemon['nome'] ?? 'Pokémon';
    $cGif = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/showdown/{$cPokeId}.gif";
    $cArt = "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$cPokeId}.png";
    $defaultTrainerName = $inviteEmail ? ucfirst(explode('@', $inviteEmail)[0]) : 'Sfidante';
?>
        <div class="challenge-form">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
                <h2 style="margin:0;">🎮 Partecipa come Guest</h2>
                <span class="arena-mode-pill role-admin">👑 Admin: <?php echo htmlspecialchars($challengerName ?? 'Admin'); ?></span>
            </div>
            <p style="font-size: 13.5px; color: #475569; margin-bottom: 16px;">
                L'Admin <strong><?php echo htmlspecialchars($challengerName ?? 'Un allenatore'); ?></strong> ti ha invitato via <strong>PokéMail</strong> alla Stanza #<?php echo (int) ($battleId ?? 0); ?> su PokéChallenge Arena!
            </p>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 14px;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <div class="remote-challenger-card">
                <img src="<?php echo htmlspecialchars($cGif); ?>" onerror="this.onerror=null;this.src='<?php echo htmlspecialchars($cArt); ?>';" alt="<?php echo htmlspecialchars($cPokeName); ?>" class="remote-challenger-gif" onclick="openPokemonSheet(<?php echo $cPokeId; ?>)">
                <div style="flex: 1;">
                    <div style="font-size: 11px; font-weight: 700; color: #ef4444; text-transform: uppercase;">👑 Pokémon dell'Admin</div>
                    <strong style="font-size: 18px;"><?php echo htmlspecialchars($cPokeName); ?></strong>
                    <div style="font-size: 12px; color: #64748b;">
                        <?php echo htmlspecialchars($challengerPokemon['tipo_primario'] ?? ''); ?>
                        <?php if (!empty($challengerPokemon['tipo_secondario'])): ?> / <?php echo htmlspecialchars($challengerPokemon['tipo_secondario']); ?><?php endif; ?>
                        · HP <?php echo (int) ($challengerPokemon['hp'] ?? 80); ?>
                    </div>
                </div>
                <button type="button" class="dex-action-btn" onclick="openPokemonSheet(<?php echo $cPokeId; ?>)">📋 Scheda</button>
            </div>

            <?php if (!empty($isSelfAdmin)): ?>
                <div class="alert alert-info" style="margin-top: 16px;">
                    <strong>👑 Sei l'Admin di questa stanza!</strong><br>
                    Per testare o giocare, accedi con l'account del Guest (es. <code><?php echo htmlspecialchars($inviteEmail ?: 'test@test.com'); ?></code>) e apri la sua <strong>PokéMail</strong>.
                </div>
                <div class="form-actions" style="margin-top: 12px;">
                    <a href="<?php echo $linkPrefix ?? '?url='; ?>battle/play&id=<?php echo (int) ($battleId ?? 0); ?>" class="btn btn-primary">👑 Torna alla tua Stanza Admin</a>
                </div>
            <?php else: ?>
            <form method="POST" action="<?php echo $linkPrefix ?? '?url='; ?>battle/join&token=<?php echo htmlspecialchars($inviteToken ?? ''); ?>" class="form" id="joinBattleForm" style="margin-top: 18px;">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($inviteToken ?? ''); ?>">
                <input type="hidden" name="battle_id" value="<?php echo (int) ($battleId ?? 0); ?>">

                <div class="form-group">
                    <label for="opponent_name">Il tuo nome Allenatore (Guest)</label>
                    <input type="text" id="opponent_name" name="opponent_name" value="<?php echo htmlspecialchars(!empty($currentUser['name']) ? $currentUser['name'] : $defaultTrainerName); ?>" required class="form-control">
                </div>

                <div class="form-group">
                    <label for="join_pokemon_search">🔵 Scegli il tuo Pokémon per la lotta</label>
                    <input type="text" id="join_pokemon_search" placeholder="Scrivi il nome (es. Mewtwo, Lucario, Blastoise, Gengar...)" class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="join_pokemon_list" class="poke-search-dropdown" style="display: none;"></div>
                    <input type="hidden" id="join_pokemon_id" name="pokemon_challenged_id" required>
                    <div id="join_preview" class="poke-preview-card poke-preview-p2" style="display: none;"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">⚔️ Accetta come Guest ed Entra in Arena!</button>
                </div>
            </form>
            <?php endif; ?>
        </div>

        <script>
        const apiPrefix = '<?php echo $linkPrefix ?? "?url="; ?>';
        let worldPokemons = [];

        async function loadWorldList() {
            try {
                const res = await fetch(apiPrefix + 'api/pokemon/list&limit=1025');
                const data = await res.json();
                worldPokemons = data.pokemons || [];
            } catch (e) {}
        }

        const input = document.getElementById('join_pokemon_search');
        const listEl = document.getElementById('join_pokemon_list');
        const hiddenEl = document.getElementById('join_pokemon_id');
        const previewEl = document.getElementById('join_preview');

        if (input) {
        input.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            if (!q) {
                hiddenEl.value = '';
                listEl.style.display = 'none';
                previewEl.style.display = 'none';
                return;
            }
            const filtered = worldPokemons.filter(p => p.name.toLowerCase().includes(q)).slice(0, 20);
            if (!filtered.length) {
                listEl.innerHTML = '<div style="padding: 10px; color: #64748b; font-size: 13px;">Nessun Pokémon trovato</div>';
                listEl.style.display = 'block';
                return;
            }
            listEl.innerHTML = filtered.map(p => `
                <div class="poke-search-row" onclick="pickJoinPoke(${p.id}, '${p.name.replace(/'/g, "\\'")}', '${p.gif}', '${p.fallback}')">
                    <img src="${p.gif}" onerror="this.onerror=null;this.src='${p.fallback}';" alt="${p.name}" class="poke-search-gif">
                    <strong>${p.name}</strong>
                </div>
            `).join('');
            listEl.style.display = 'block';
        });
        }

        window.pickJoinPoke = function(id, name, gif, fallback) {
            hiddenEl.value = id;
            input.value = name;
            listEl.style.display = 'none';
            previewEl.innerHTML = `
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <img src="${gif}" onerror="this.onerror=null;this.src='${fallback}';" alt="${name}" style="width: 68px; height: 68px; object-fit: contain; cursor: pointer;" onclick="openPokemonSheet(${id})">
                    <div style="flex: 1;">
                        <strong>✓ ${name}</strong>
                        <div style="font-size: 12px; color: #64748b;">Pronto ad affrontare <?php echo htmlspecialchars($cPokeName, ENT_QUOTES); ?>!</div>
                    </div>
                    <button type="button" class="dex-action-btn" onclick="openPokemonSheet(${id})">📋 Scheda</button>
                </div>
            `;
            previewEl.style.display = 'block';
        };

        const joinForm = document.getElementById('joinBattleForm');
        if (joinForm) {
            joinForm.addEventListener('submit', function(e) {
                if (!hiddenEl.value && input && input.value.trim()) {
                    const q = input.value.trim().toLowerCase();
                    const exact = worldPokemons.find(p => p.name.toLowerCase() === q)
                               || worldPokemons.find(p => p.name.toLowerCase().includes(q));
                    if (exact) hiddenEl.value = exact.id;
                }
                if (!hiddenEl.value) {
                    e.preventDefault();
                    if (typeof window.pokedexAlert === 'function') {
                        window.pokedexAlert('🔵 Scegli un Pokémon', 'Seleziona il tuo Pokémon prima di entrare in arena!');
                    }
                }
            });
        }

        window.addEventListener('load', loadWorldList);
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
