<aside class="app-sidebar">
    <a class="sidebar-brand" href="index.php"><span class="brand-mark">!</span><span>KeepBuilding</span></a>
    <nav class="sidebar-nav" aria-label="Navigation principale">
        <a class="<?= ($pageActive ?? '') === 'projets' ? 'active' : '' ?>" href="mes_projets.php"><span>Mes projets</span></a>
        <a class="<?= ($pageActive ?? '') === 'chat' ? 'active' : '' ?>" href="chat.php"><span>Chat</span></a>
        <a class="<?= ($pageActive ?? '') === 'ressources' ? 'active' : '' ?>" href="ressources.php"><span>Ressources</span></a>
        <a class="<?= ($pageActive ?? '') === 'historique' ? 'active' : '' ?>" href="historique.php"><span>Historique</span></a>
        <a class="<?= ($pageActive ?? '') === 'parametres' ? 'active' : '' ?>" href="parametres.php"><span>Paramètres</span></a>
    </nav>
    <a class="sidebar-logout" href="logout.php"><span>Se déconnecter</span></a>
</aside>
