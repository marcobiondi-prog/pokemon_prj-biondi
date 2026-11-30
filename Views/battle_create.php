<?php $title = 'Nuova Battaglia Pokémon - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
<?php
    $pokemonsJson = json_encode(array_map(function ($p) {
        $id = (int) $p['id'];
        return [
            'id'              => $id,
            'nome'            => $p['nome'],
            'tipo_primario'   => $p['tipo_primario'],
            'tipo_secondario' => $p['tipo_secondario'] ?? '',
            'hp'              => (int) $p['hp'],
            'attacco'         => (int) $p['attacco'],
            'difesa'          => (int) $p['difesa'],
            'sp_attacco'      => (int) $p['sp_attacco'],
            'sp_difesa'       => (int) $p['sp_difesa'],
            'velocita'        => (int) $p['velocita'],
            'image'           => "https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/pokemon/other/official-artwork/{$id}.png",
        ];
    }, $pokemons), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
        <div class="challenge-form">
            <div class="dex-topbar">
                <div class="dex-tab dex-tab-user">
                    <?php include __DIR__ . '/layouts/account-tab.php'; ?>
                </div>
            </div>

            <h2>⚔️ Nuova Battaglia Pokémon</h2>

            <?php if (!empty($_SESSION['error'])): ?>
                <div class="alert alert-danger" style="margin-bottom: 1.5cqw;">
                    <?php echo htmlspecialchars($_SESSION['error']); unset($_SESSION['error']); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="?url=battle/store" class="form" id="battleCreateForm">
                <input type="hidden" name="challenger_id" value="<?php echo (int) $user['id']; ?>">

                <div class="form-group">
                    <label for="challenged_id">Chi vuoi sfidare?</label>
                    <select id="challenged_id" name="challenged_id" required class="form-control">
                        <option value="">Seleziona un avversario</option>
                        <?php foreach ($opponents as $opponent): ?>
                            <option value="<?php echo (int) $opponent['id']; ?>">
                                <?php echo htmlspecialchars(trim(($opponent['name'] ?? '') . ' ' . ($opponent['cognome'] ?? ''))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="pokemon_search_battle">🔴 Scegli il tuo Pokémon</label>
                    <input type="text" id="pokemon_search_battle" placeholder="Scrivi il nome di un pokémon (es. Charizard, Squirtle...)" class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_battle" style="display: none; max-height: 220px; overflow-y: auto; border: 1px solid #ddd; border-radius: 6px; padding: 6px; background: #fff;"></div>
                    <input type="hidden" id="pokemon_challenger_id" name="pokemon_challenger_id" required>
                    <div id="preview_challenger" style="margin-top: 8px; padding: 10px; background: #ffebee; border: 2px solid #ff6b6b; border-radius: 8px; display: none; font-size: 13px;"></div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">⚔️ Inizia Battaglia</button>
                    <a href="/pokemon/lan_challenge-/public/" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>

        <script>
        const dbPokemons = <?php echo $pokemonsJson; ?>;

        function displayBattlePokemonList() {
            const input = document.getElementById('pokemon_search_battle');
            const container = document.getElementById('pokemon_list_battle');
            const query = input.value.trim().toLowerCase();

            // Mostra le immagini SOLO quando l'utente scrive nel campo
            if (!query) {
                container.innerHTML = '';
                container.style.display = 'none';
                return;
            }

            const filtered = dbPokemons.filter(p => p.nome.toLowerCase().includes(query));

            if (filtered.length === 0) {
                container.innerHTML = '<div style="padding: 8px; color: #666; font-size: 13px;">Nessun pokémon trovato nel database</div>';
                container.style.display = 'block';
                return;
            }

            container.innerHTML = filtered.map(p => `
                <div style="padding: 8px; cursor: pointer; border-bottom: 1px solid #eee; display: flex; align-items: center; gap: 10px;" onclick="selectBattlePokemon(${p.id})">
                    <img src="${p.image}" alt="${p.nome}" style="width: 44px; height: 44px; object-fit: contain;">
                    <div>
                        <strong>${p.nome}</strong>
                        <div style="font-size: 11px; color: #555;">
                            ${p.tipo_primario}${p.tipo_secondario ? ' / ' + p.tipo_secondario : ''} · HP ${p.hp} · ATK ${p.attacco} · SP.ATK ${p.sp_attacco}
                        </div>
                    </div>
                </div>
            `).join('');
            container.style.display = 'block';
        }

        function selectBattlePokemon(id) {
            const p = dbPokemons.find(item => item.id === id);
            if (!p) return;

            document.getElementById('pokemon_challenger_id').value = p.id;
            document.getElementById('pokemon_search_battle').value = p.nome;
            document.getElementById('pokemon_list_battle').style.display = 'none';

            const preview = document.getElementById('preview_challenger');
            const tipo = p.tipo_primario + (p.tipo_secondario ? ' / ' + p.tipo_secondario : '');
            preview.innerHTML = `
                <div style="display: flex; align-items: center; gap: 12px;">
                    <img src="${p.image}" alt="${p.nome}" style="width: 64px; height: 64px; object-fit: contain;">
                    <div>
                        <strong>✓ ${p.nome}</strong> — <em>${tipo}</em><br>
                        HP: <strong>${p.hp}</strong> |
                        ATK: <strong>${p.attacco}</strong> |
                        DEF: <strong>${p.difesa}</strong> |
                        SP.ATK: <strong>${p.sp_attacco}</strong> |
                        SPD: <strong>${p.velocita}</strong>
                    </div>
                </div>
            `;
            preview.style.display = 'block';
        }

        document.getElementById('pokemon_search_battle').addEventListener('input', function () {
            if (!this.value.trim()) {
                document.getElementById('pokemon_challenger_id').value = '';
                document.getElementById('preview_challenger').style.display = 'none';
            }
            displayBattlePokemonList();
        });

        document.getElementById('battleCreateForm').addEventListener('submit', function (e) {
            if (!document.getElementById('pokemon_challenger_id').value) {
                e.preventDefault();
                alert('Scrivi e seleziona il tuo Pokémon prima di iniziare la battaglia!');
            }
        });
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
