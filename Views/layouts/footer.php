        <div class="pokedex-controls">
            <span class="knob"></span>
            <span class="pill-group">
                <button type="button" class="pill" onclick="history.back()" aria-label="Torna indietro" title="Torna indietro">Indietro</button>
                <button type="button" class="pill" onclick="history.forward()" aria-label="Vai avanti" title="Vai avanti">Avanti</button>
            </span>
            <span class="dpad"></span>
            <span class="dot"></span>
            <span class="indicator"></span>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p>POKEDEX System</p>
        </div>
    </footer>

    <div id="copyright"> <style>#copyright { margin-top: 0px; }</style>
       <p style="top: 40px;"> <style>#copyright p { text-align: center; }</style>© 2026 Challenge App. All rights reserved.</p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/pokemon/lan_challenge-/assets/js/user-menu.js?v=2"></script>
    <?php if (!empty($pageScript)) { echo $pageScript; } ?>
</body>
</html>
