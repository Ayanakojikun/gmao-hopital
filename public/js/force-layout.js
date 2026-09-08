/**
 * FORCE LAYOUT - Forcer l'ordre correct des éléments et éviter les chevauchements
 */

(function() {
    'use strict';
    
    console.log('🔧 Force Layout - Démarrage...');
    
    // Fonction pour ajuster les espacements et éviter les chevauchements
    function fixSpacingAndOverlap() {
        const sidebar = document.querySelector('.sidebar');
        const header = document.querySelector('.header');
        const main = document.querySelector('main');
        const footer = document.querySelector('.footer');
        
        if (sidebar && header && main) {
            // Forcer la sidebar en position fixe
            sidebar.style.position = 'fixed';
            sidebar.style.top = '0';
            sidebar.style.left = '0';
            sidebar.style.width = '250px';
            sidebar.style.height = '100vh';
            sidebar.style.zIndex = '1000';
            sidebar.style.overflowY = 'auto';
            
            // Forcer le header à commencer après la sidebar
            header.style.position = 'fixed';
            header.style.top = '0';
            header.style.left = '250px';
            header.style.width = 'calc(100% - 250px)';
            header.style.height = '80px';
            header.style.zIndex = '999';
            
            // Forcer le contenu principal avec les bonnes marges
            main.style.marginLeft = '250px';
            main.style.width = 'calc(100% - 250px)';
            main.style.paddingTop = '100px'; // Espace pour le header
            main.style.paddingLeft = '20px';
            main.style.paddingRight = '20px';
            main.style.paddingBottom = '20px';
            main.style.minHeight = 'calc(100vh - 80px)';
            main.style.boxSizing = 'border-box';
            
            // Ajuster le footer si présent
            if (footer) {
                footer.style.marginLeft = '250px';
                footer.style.width = 'calc(100% - 250px)';
            }
            
            console.log('✅ Espacements et chevauchements corrigés');
        }
    }
    
    // Fonction pour forcer l'ordre des éléments dans la page des alertes
    function forceAlertsOrder() {
        const main = document.querySelector('main');
        if (!main) return;
        
        // Identifier les éléments
        const header = main.querySelector('.d-flex.justify-content-between');
        const tableCard = main.querySelector('.card:has(.table), .card .table-responsive');
        const statsRow = main.querySelector('.row:has(.bg-danger), .row .bg-danger');
        
        if (header && tableCard && statsRow) {
            // Forcer l'ordre avec des styles
            header.style.order = '-100';
            tableCard.closest('.card').style.order = '-50';
            statsRow.closest('.row').style.order = '50';
            
            // Ajouter des marges pour séparer
            tableCard.closest('.card').style.marginBottom = '2rem';
            statsRow.closest('.row').style.marginTop = '2rem';
            
            console.log('✅ Ordre des alertes forcé');
        }
    }
    
    // Fonction pour forcer l'ordre des éléments dans la page des utilisateurs
    function forceUsersOrder() {
        const main = document.querySelector('main');
        if (!main) return;
        
        // Identifier les éléments
        const header = main.querySelector('.d-flex.justify-content-between');
        const tableCard = main.querySelector('.card:has(.table), .card .table-responsive');
        
        if (header && tableCard) {
            // Forcer l'ordre avec des styles
            header.style.order = '-100';
            tableCard.style.order = '-50';
            
            // Ajouter des marges
            tableCard.style.marginTop = '1rem';
            
            console.log('✅ Ordre des utilisateurs forcé');
        }
    }
    
    // Fonction pour forcer l'affichage en flex-column
    function forceFlexLayout() {
        const main = document.querySelector('main');
        if (main) {
            main.style.display = 'flex';
            main.style.flexDirection = 'column';
            
            // Forcer tous les enfants directs à être en position relative
            const children = main.children;
            for (let i = 0; i < children.length; i++) {
                children[i].style.position = 'relative';
                children[i].style.width = '100%';
                children[i].style.marginLeft = '0';
                children[i].style.marginRight = '0';
            }
        }
    }
    
    // Fonction pour gérer le responsive
    function handleResponsive() {
        const sidebar = document.querySelector('.sidebar');
        const header = document.querySelector('.header');
        const main = document.querySelector('main');
        const footer = document.querySelector('.footer');
        
        if (window.innerWidth <= 767) {
            // Mode mobile
            if (sidebar) {
                sidebar.style.position = 'relative';
                sidebar.style.width = '100%';
                sidebar.style.height = 'auto';
            }
            if (header) {
                header.style.position = 'relative';
                header.style.left = '0';
                header.style.width = '100%';
                header.style.height = 'auto';
            }
            if (main) {
                main.style.marginLeft = '0';
                main.style.width = '100%';
                main.style.paddingTop = '20px';
            }
            if (footer) {
                footer.style.marginLeft = '0';
                footer.style.width = '100%';
            }
        } else {
            // Mode desktop
            fixSpacingAndOverlap();
        }
    }
    
    // Fonction pour détecter la page actuelle et appliquer les corrections
    function detectPageAndFix() {
        const url = window.location.pathname;
        
        // Appliquer les corrections d'espacement d'abord
        fixSpacingAndOverlap();
        
        if (url.includes('alertes.php')) {
            console.log('📄 Page des alertes détectée');
            forceAlertsOrder();
        } else if (url.includes('users/index.php')) {
            console.log('📄 Page des utilisateurs détectée');
            forceUsersOrder();
        }
        
        // Appliquer les corrections générales
        forceFlexLayout();
        
        // Gérer le responsive
        handleResponsive();
    }
    
    // Fonction pour réorganiser physiquement les éléments DOM
    function reorderDOMElements() {
        const main = document.querySelector('main');
        if (!main) return;
        
        const url = window.location.pathname;
        
        if (url.includes('alertes.php')) {
            // Page des alertes
            const header = main.querySelector('.d-flex.justify-content-between');
            const tableCard = main.querySelector('.card');
            const statsRow = main.querySelector('.row:last-child');
            
            if (header && tableCard && statsRow) {
                // Réorganiser physiquement les éléments
                main.appendChild(header);
                main.appendChild(tableCard);
                main.appendChild(statsRow);
                
                console.log('🔄 Éléments des alertes réorganisés dans le DOM');
            }
        } else if (url.includes('users/index.php')) {
            // Page des utilisateurs
            const header = main.querySelector('.d-flex.justify-content-between');
            const tableCard = main.querySelector('.card');
            
            if (header && tableCard) {
                // Réorganiser physiquement les éléments
                main.appendChild(header);
                main.appendChild(tableCard);
                
                console.log('🔄 Éléments des utilisateurs réorganisés dans le DOM');
            }
        }
    }
    
    // Fonction d'initialisation
    function init() {
        console.log('🚀 Initialisation Force Layout');
        
        // Appliquer immédiatement
        detectPageAndFix();
        
        // Réorganiser le DOM après un court délai
        setTimeout(reorderDOMElements, 100);
        
        // Observer les changements DOM
        const observer = new MutationObserver(() => {
            setTimeout(detectPageAndFix, 50);
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
        
        // Écouter les changements de taille de fenêtre
        window.addEventListener('resize', handleResponsive);
        
        console.log('✅ Force Layout configuré');
    }
    
    // Démarrage
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
    
    // Démarrage après chargement complet
    window.addEventListener('load', () => {
        setTimeout(init, 200);
    });
    
    // Rendre accessible globalement
    window.ForceLayout = {
        init: init,
        forceAlertsOrder: forceAlertsOrder,
        forceUsersOrder: forceUsersOrder,
        fixSpacing: fixSpacingAndOverlap,
        handleResponsive: handleResponsive
    };
    
})();