<?php if (isset($user_id)): ?>
<aside class="sidebar">
    <div class="sidebar-header">
        <h3>📋 Menu</h3>
        <button class="sidebar-toggle" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
    </div>
    
    <nav class="sidebar-nav">
        <ul>
            <?php foreach ($menu_items as $item): 
                $current_page = basename($_SERVER['PHP_SELF']);
                $item_page = basename($item['url']);
                $is_active = ($current_page === $item_page) || 
                            (isset($page_title) && $page_title === $item['label']);
            ?>
            <li class="nav-item <?= $is_active ? 'active' : '' ?>">
                <a href="<?= $item['url'] ?>" class="nav-link">
                    <span class="nav-icon"><?= $item['icon'] ?></span>
                    <span class="nav-text"><?= $item['label'] ?></span>
                    <?php if ($is_active): ?>
                    <span class="nav-indicator"></span>
                    <?php endif; ?>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
    
    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar">
                <?= strtoupper(substr($user_prenom, 0, 1) . substr($user_nom, 0, 1)) ?>
            </div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($user_prenom . ' ' . $user_nom) ?></div>
                <div class="user-role">
                    <?php
                    $role_emojis = [
                        'admin' => '👑', 'responsable' => '📋', 'ingenieur' => '⚙️', 
                        'technicien' => '🔧', 'financier' => '💰', 'medecin' => '👨‍⚕️', 'infirmier' => '👩‍⚕️'
                    ];
                    echo ($role_emojis[$user_role] ?? '👤') . ' ' . htmlspecialchars($user_role);
                    ?>
                </div>
            </div>
        </div>
    </div>
</aside>
<?php endif; ?>