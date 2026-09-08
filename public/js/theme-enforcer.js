/**
 * THEME ENFORCER - Force les styles en mode sombre
 */

(function() {
    'use strict';
    
    console.log('🎨 Theme Enforcer - Démarrage...');
    
    // Fonction pour détecter si le mode sombre est actif
    function isDarkMode() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ||
               localStorage.getItem('gmao-theme') === 'dark';
    }
    
    // Fonction pour forcer les styles de la sidebar
    function forceSidebarStyles() {
        if (!isDarkMode()) return;
        
        const sidebar = document.querySelector('.sidebar');
        if (sidebar) {
            // Forcer le fond sombre de la sidebar
            sidebar.style.setProperty('background-color', '#2d2d2d', 'important');
            sidebar.style.setProperty('background', '#2d2d2d', 'important');
            sidebar.style.setProperty('border-right', '1px solid #404040', 'important');
            
            // Forcer tous les éléments de la sidebar à avoir du texte blanc
            const sidebarElements = sidebar.querySelectorAll('*');
            sidebarElements.forEach(el => {
                if (!el.classList.contains('user-avatar')) {
                    el.style.setProperty('color', '#ffffff', 'important');
                }
            });
            
            // Forcer spécifiquement les liens de navigation
            const navLinks = sidebar.querySelectorAll('.nav-link');
            navLinks.forEach(link => {
                link.style.setProperty('color', '#ffffff', 'important');
                link.addEventListener('mouseenter', function() {
                    this.style.setProperty('background-color', '#404040', 'important');
                });
                link.addEventListener('mouseleave', function() {
                    if (!this.closest('.nav-item').classList.contains('active')) {
                        this.style.setProperty('background-color', 'transparent', 'important');
                    }
                });
            });
            
            // Forcer les liens actifs
            const activeLinks = sidebar.querySelectorAll('.nav-item.active .nav-link');
            activeLinks.forEach(link => {
                link.style.setProperty('background-color', '#3498db', 'important');
                link.style.setProperty('color', '#ffffff', 'important');
            });
            
            console.log('✅ Sidebar styles forcés');
        }
    }
    
    // Fonction pour forcer les styles des cartes colorées
    function forceColoredCardStyles() {
        if (!isDarkMode()) return;
        
        const coloredCards = document.querySelectorAll('.bg-primary, .bg-success, .bg-danger, .bg-warning, .bg-info, .card.text-white');
        coloredCards.forEach(card => {
            // Forcer le fond blanc et le texte noir
            card.style.setProperty('background-color', '#ffffff', 'important');
            card.style.setProperty('color', '#212529', 'important');
            
            // Forcer tous les éléments enfants
            const cardElements = card.querySelectorAll('*');
            cardElements.forEach(el => {
                el.style.setProperty('color', '#212529', 'important');
                if (!el.classList.contains('btn')) {
                    el.style.setProperty('background-color', 'transparent', 'important');
                }
            });
        });
        
        console.log('✅ Cartes colorées styles forcés');
    }
    
    // Fonction pour forcer les styles du header
    function forceHeaderStyles() {
        if (!isDarkMode()) return;
        
        const header = document.querySelector('.header');
        if (header) {
            header.style.setProperty('background', 'linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%)', 'important');
            
            const headerElements = header.querySelectorAll('*');
            headerElements.forEach(el => {
                el.style.setProperty('color', '#ffffff', 'important');
            });
            
            console.log('✅ Header styles forcés');
        }
    }
    
    // Fonction pour forcer les styles du footer
    function forceFooterStyles() {
        if (!isDarkMode()) return;
        
        const footer = document.querySelector('.footer');
        if (footer) {
            footer.style.setProperty('background-color', '#2d2d2d', 'important');
            footer.style.setProperty('border-top', '1px solid #404040', 'important');
            
            const footerElements = footer.querySelectorAll('*');
            footerElements.forEach(el => {
                el.style.setProperty('color', '#ffffff', 'important');
            });
            
            console.log('✅ Footer styles forcés');
        }
    }
    
    // Fonction principale d'application des styles
    function applyForcedStyles() {
        if (!isDarkMode()) return;
        
        console.log('🌙 Mode sombre détecté - Application des styles forcés');
        
        forceSidebarStyles();
        forceColoredCardStyles();
        forceHeaderStyles();
        forceFooterStyles();
    }
    
    // Observer les changements DOM
    function setupObserver() {
        const observer = new MutationObserver((mutations) => {
            let shouldUpdate = false;
            mutations.forEach((mutation) => {
                if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    shouldUpdate = true;
                }
                if (mutation.type === 'attributes' && mutation.attributeName === 'data-theme') {
                    shouldUpdate = true;
                }
            });
            
            if (shouldUpdate && isDarkMode()) {
                setTimeout(applyForcedStyles, 100);
            }
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true,
            attributes: true,
            attributeFilter: ['data-theme', 'class']
        });
    }
    
    // Fonction d'initialisation
    function init() {
        // Appliquer immédiatement
        applyForcedStyles();
        
        // Configurer l'observateur
        setupObserver();
        
        // Réappliquer périodiquement
        setInterval(() => {
            if (isDarkMode()) {
                applyForcedStyles();
            }
        }, 2000);
        
        // Écouter les changements de thème
        window.addEventListener('storage', (e) => {
            if (e.key === 'gmao-theme' && e.newValue === 'dark') {
                setTimeout(applyForcedStyles, 100);
            }
        });
        
        // Écouter les clics sur le bouton de changement de thème
        document.addEventListener('click', (e) => {
            if (e.target.id === 'themeToggle' || e.target.closest('#themeToggle')) {
                setTimeout(applyForcedStyles, 200);
            }
        });
        
        console.log('🚀 Theme Enforcer configuré');
    }
    
    // Démarrage
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    // Démarrage après chargement complet
    window.addEventListener('load', () => {
        setTimeout(init, 500);
    });
    
    // Rendre accessible globalement
    window.ThemeEnforcer = {
        apply: applyForcedStyles,
        isDark: isDarkMode,
        init: init
    };
    
})();