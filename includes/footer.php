    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h4>🏥 GMAO Hospitalière</h4>
                <p>Système de Gestion de Maintenance v1.0.0</p>
                <p>© <?= date('Y') ?> - Tous droits réservés</p>
            </div>
            
            <div class="footer-section">
                <h4>📞 Contact</h4>
                <p><i class="fas fa-envelope"></i> support@gmao-hospital.ma</p>
                <p><i class="fas fa-phone"></i> +212 5 22 45 67 89</p>
            </div>
            
            <div class="footer-section">
                <h4>🔧 Assistance</h4>
                <p><a href="../users/debug.php"><i class="fas fa-bug"></i> Page de débogage</a></p>
                <p><a href="../simple_backup.php"><i class="fas fa-download"></i> Sauvegarde simple</a></p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>Conçu avec ❤️ pour les services de maintenance hospitalière</p>
            <p class="server-info">
                <?= $_SERVER['SERVER_SOFTWARE'] ?? '' ?> | 
                PHP <?= phpversion() ?> | 
                Mémoire : <?= round(memory_get_usage() / 1024 / 1024, 2) ?> MB
            </p>
        </div>
    </footer>

    <!-- Bouton de changement de thème rapide -->
    <button class="theme-toggle" id="themeToggle" title="Changer de thème">
        <i class="fas fa-moon" id="themeIcon"></i>
    </button>

    <!-- Indicateur de thème -->
    <div class="theme-indicator" id="themeIndicator">
        <span id="themeText">Mode Clair</span>
    </div>

    <!-- Scripts JavaScript -->
    <script src="../public/js/script.js?v=<?= time() ?>"></script>
    <script src="../public/js/theme-enforcer.js?v=<?= time() ?>"></script>
    <script src="../public/js/force-layout.js?v=<?= time() ?>"></script>
    
    <script>
        // Gestion du système de thèmes - VERSION SIMPLIFIÉE
        class ThemeManager {
            constructor() {
                this.currentTheme = this.getStoredTheme() || this.getSystemTheme();
                this.init();
            }

            init() {
                this.applyTheme(this.currentTheme);
                this.setupEventListeners();
                this.updateIcon();
            }

            getStoredTheme() {
                return localStorage.getItem('gmao-theme');
            }

            getSystemTheme() {
                return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }

            applyTheme(theme) {
                document.documentElement.setAttribute('data-theme', theme);
                localStorage.setItem('gmao-theme', theme);
                this.currentTheme = theme;
                this.updateIcon();
                this.showThemeIndicator();
                
                // Sauvegarder le thème côté serveur via AJAX
                this.saveThemeToServer(theme);
            }

            saveThemeToServer(theme) {
                // Construire l'URL relative correcte
                const currentPath = window.location.pathname;
                let baseUrl = '';
                
                if (currentPath.includes('/users/')) {
                    baseUrl = '';
                } else if (currentPath.includes('/dashboard/') || currentPath.includes('/equipements/') || currentPath.includes('/interventions/')) {
                    baseUrl = '../users/';
                } else {
                    baseUrl = 'users/';
                }
                
                fetch(baseUrl + 'parametres.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: `action=update_theme&theme=${theme}`
                }).then(response => {
                    if (response.ok) {
                        console.log('Thème sauvegardé avec succès');
                    } else {
                        console.log('Erreur lors de la sauvegarde du thème');
                    }
                }).catch(error => {
                    console.log('Erreur lors de la sauvegarde du thème:', error);
                });
            }

            toggleTheme() {
                const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
                this.applyTheme(newTheme);
            }

            updateIcon() {
                const icon = document.getElementById('themeIcon');
                const text = document.getElementById('themeText');
                
                if (icon && text) {
                    if (this.currentTheme === 'dark') {
                        icon.className = 'fas fa-sun';
                        text.textContent = 'Mode Sombre';
                    } else {
                        icon.className = 'fas fa-moon';
                        text.textContent = 'Mode Clair';
                    }
                }
            }

            showThemeIndicator() {
                const indicator = document.getElementById('themeIndicator');
                if (indicator) {
                    indicator.classList.add('show');
                    
                    setTimeout(() => {
                        indicator.classList.remove('show');
                    }, 2000);
                }
            }

            setupEventListeners() {
                const toggleButton = document.getElementById('themeToggle');
                if (toggleButton) {
                    toggleButton.addEventListener('click', () => this.toggleTheme());
                }

                // Écouter les changements de préférence système
                window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', (e) => {
                    if (!this.getStoredTheme()) {
                        this.applyTheme(e.matches ? 'dark' : 'light');
                    }
                });

                // Raccourci clavier Ctrl+Shift+T
                document.addEventListener('keydown', (e) => {
                    if (e.ctrlKey && e.shiftKey && e.key === 'T') {
                        e.preventDefault();
                        this.toggleTheme();
                    }
                });
            }
        }

        // Gestion des menus actifs et autres fonctionnalités
        document.addEventListener('DOMContentLoaded', function() {
            // Initialiser le gestionnaire de thèmes
            const themeManager = new ThemeManager();

            // Toggle sidebar sur mobile
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.querySelector('.sidebar');
            
            if (sidebarToggle && sidebar) {
                sidebarToggle.addEventListener('click', function() {
                    sidebar.classList.toggle('collapsed');
                });
            }
            
            // Gestion des alertes
            document.querySelectorAll('.alert .close').forEach(button => {
                button.addEventListener('click', function() {
                    this.parentElement.style.display = 'none';
                });
            });

            // Animation des cartes au survol (préserver les couleurs du thème)
            document.querySelectorAll('.stat-card, .card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-5px)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Confirmation pour les actions de suppression
            document.querySelectorAll('a[href*="supprimer"], button[onclick*="supprimer"]').forEach(element => {
                element.addEventListener('click', function(e) {
                    if (!confirm('Êtes-vous sûr de vouloir supprimer cet élément ?')) {
                        e.preventDefault();
                    }
                });
            });

            // Auto-hide des messages flash après 5 secondes
            setTimeout(() => {
                document.querySelectorAll('.alert').forEach(alert => {
                    alert.style.opacity = '0';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 300);
                });
            }, 5000);
        });
    </script>
</body>
</html>