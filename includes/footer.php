    </main>
    <?php if (isset($isAuthArea) && $isAuthArea): ?>
        </div>
    </div>
    <?php endif; ?>
    <?php if (empty($boletaStandaloneView)): ?>
    <script src="<?= e(assetUrl('assets/js/app.js')) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($pageScript)): ?>
    <script src="<?= e(assetUrl($pageScript)) ?>"></script>
    <?php endif; ?>
    <?php if (!empty($pageScriptsExtra)): ?>
        <?php foreach ($pageScriptsExtra as $extraScript): ?>
    <script src="<?= e(assetUrl($extraScript)) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>
