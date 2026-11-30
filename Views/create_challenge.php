<?php $title = 'Crea Challenge - Challenge App'; $hideNavUserMenu = true; require __DIR__ . '/layouts/header.php'; ?>
        <div class="challenge-form">
            <div class="dex-topbar">
                <div class="dex-tab dex-tab-user">
                    <?php include __DIR__ . '/layouts/account-tab.php'; ?>
                </div>
            </div>

            <h2>Crea una Nuova Challenge</h2>

            <form method="POST" action="?url=challenges/store" class="form">
                <div class="form-group">
                    <label for="title">Titolo</label>
                    <input type="text" id="title" name="title" required class="form-control" placeholder="Es. Chi è il più veloce?">
                </div>

                <div class="form-group">
                    <label for="description">Descrizione</label>
                    <textarea id="description" name="description" required class="form-control" rows="6" placeholder="Descrivi la tua challenge..."></textarea>
                </div>

                <div class="form-group">
                    <label for="pokemon_search_challenger">🔴 Scegli il tuo Pokémon</label>
                    <input type="text" id="pokemon_search_challenger" placeholder="Scrivi il nome di un pokémon..." class="form-control" autocomplete="off" style="margin-bottom: 8px;">
                    <div id="pokemon_list_challenger" style="display: none; max-height: 200px; overflow-y: auto; border: 1px solid #ddd; border-radius: 4px; padding: 8px; background: #fff;"></div>
                    <input type="hidden" id="pokemon_challenger" name="pokemon_challenger_id">
                    <div id="pokemon_selected_challenger" style="margin-top: 8px; padding: 8px; background: #ffe0e0; border-radius: 4px; display: none;"></div>
                </div>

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

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Crea Challenge</button>
                    <a href="/pokemon/lan_challenge-/public/" class="btn btn-secondary">Annulla</a>
                </div>
            </form>
        </div>

        <script>
        let pokemonCache = [];

        // Carica lista pokémon in background senza mostrare nulla finché l'utente non scrive
        async function loadPokemonList() {
            try {
                const response = await fetch('<?php echo $linkPrefix ?? "?url="; ?>api/pokemon/list&limit=1000');
                const data = await response.json();
                pokemonCache = data.pokemons || [];
            } catch (error) {
                console.error('Errore nel caricamento dei pokemon:', error);
            }
        }

        // Mostra le immagini dei pokémon SOLO quando l'utente scrive un nome nel campo
        function displayPokemonList() {
            const searchInput = document.getElementById('pokemon_search_challenger');
            const container = document.getElementById('pokemon_list_challenger');
            const searchText = searchInput.value.trim().toLowerCase();

            if (!searchText) {
                container.innerHTML = '';
                container.style.display = 'none';
                return;
            }

            const filtered = pokemonCache
                .filter(p => p.name.toLowerCase().includes(searchText))
                .slice(0, 15);

            if (filtered.length === 0) {
                container.innerHTML = '<div style="padding: 8px; color: #666; font-size: 13px;">Nessun pokémon trovato</div>';
                container.style.display = 'block';
                return;
            }

            container.innerHTML = filtered.map(pokemon => `
                <div style="padding: 8px; cursor: pointer; border-bottom: 1px solid #eee; display: flex; align-items: center; gap: 8px;" onclick="selectPokemon(${pokemon.id}, '${pokemon.name.replace(/'/g, "\\'")}', '${pokemon.image}')">
                    <img src="${pokemon.image}" alt="${pokemon.name}" style="width: 40px; height: 40px;">
                    <span>${pokemon.name}</span>
                </div>
            `).join('');
            container.style.display = 'block';
        }

        function selectPokemon(id, name, image) {
            document.getElementById('pokemon_challenger').value = id;
            document.getElementById('pokemon_search_challenger').value = name;

            const selectedDiv = document.getElementById('pokemon_selected_challenger');
            selectedDiv.innerHTML = `
                <strong>✓ Selezionato:</strong> <br>
                <img src="${image}" alt="${name}" style="width: 60px; height: 60px; margin: 8px 0;">
                <p style="margin: 0;"><strong>${name}</strong></p>
            `;
            selectedDiv.style.display = 'block';
            document.getElementById('pokemon_list_challenger').style.display = 'none';
        }

        document.getElementById('pokemon_search_challenger').addEventListener('input', function() {
            if (!this.value.trim()) {
                document.getElementById('pokemon_challenger').value = '';
                document.getElementById('pokemon_selected_challenger').style.display = 'none';
            }
            displayPokemonList();
        });

        window.addEventListener('load', loadPokemonList);
        </script>

<?php require __DIR__ . '/layouts/footer.php'; ?>
