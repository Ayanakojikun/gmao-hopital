// public/js/script.js
// GMAO Hospitalière - Scripts JavaScript

document.addEventListener('DOMContentLoaded', function() {
    console.log('✅ GMAO Hospitalière - JavaScript chargé');
    
    // ==================== FONCTIONS GÉNÉRALES ====================
    
    /**
     * Afficher un message de notification
     * @param {string} message - Le message à afficher
     * @param {string} type - 'success', 'error', 'warning', 'info'
     * @param {number} duration - Durée en millisecondes (0 = permanent)
     */
    function showNotification(message, type = 'info', duration = 3000) {
        // Créer la notification
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-icon">${getNotificationIcon(type)}</span>
                <span class="notification-message">${message}</span>
                <button class="notification-close">&times;</button>
            </div>
        `;
        
        // Ajouter au DOM
        const container = document.getElementById('notification-container') || createNotificationContainer();
        container.appendChild(notification);
        
        // Animation d'entrée
        setTimeout(() => {
            notification.classList.add('show');
        }, 10);
        
        // Fermeture
        const closeBtn = notification.querySelector('.notification-close');
        closeBtn.addEventListener('click', () => {
            closeNotification(notification);
        });
        
        // Fermeture automatique
        if (duration > 0) {
            setTimeout(() => {
                closeNotification(notification);
            }, duration);
        }
    }
    
    function getNotificationIcon(type) {
        const icons = {
            'success': '✅',
            'error': '❌',
            'warning': '⚠️',
            'info': 'ℹ️'
        };
        return icons[type] || 'ℹ️';
    }
    
    function closeNotification(notification) {
        notification.classList.remove('show');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
    
    function createNotificationContainer() {
        const container = document.createElement('div');
        container.id = 'notification-container';
        container.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            max-width: 400px;
        `;
        document.body.appendChild(container);
        return container;
    }
    
    /**
     * Confirmer une action
     * @param {string} message - Message de confirmation
     * @param {function} onConfirm - Fonction à exécuter si confirmé
     */
    function confirmAction(message, onConfirm) {
        if (window.confirm(message)) {
            onConfirm();
        }
    }
    
    /**
     * Formater une date
     */
    function formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    }
    
    /**
     * Charger des données via AJAX
     */
    function fetchData(url, options = {}) {
        return fetch(url, {
            headers: {
                'Content-Type': 'application/json',
                ...options.headers
            },
            ...options
        })
        .then(response => {
            if (!response.ok) {
                throw new Error(`Erreur HTTP: ${response.status}`);
            }
            return response.json();
        });
    }
    
    // ==================== GESTION DES MODALS ====================
    
    // Ouvrir/fermer les modals
    document.querySelectorAll('[data-modal-open]').forEach(button => {
        button.addEventListener('click', function() {
            const modalId = this.getAttribute('data-modal-open');
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'flex';
                document.body.style.overflow = 'hidden';
            }
        });
    });
    
    document.querySelectorAll('[data-modal-close]').forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.modal') || document.getElementById('modal');
            if (modal) {
                modal.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // Fermer modal en cliquant à l'extérieur
    document.querySelectorAll('.modal').forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === this) {
                this.style.display = 'none';
                document.body.style.overflow = 'auto';
            }
        });
    });
    
    // ==================== VALIDATION DES FORMULAIRES ====================
    
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!validateForm(this)) {
                e.preventDefault();
                showNotification('Veuillez corriger les erreurs dans le formulaire', 'error');
            }
        });
    });
    
    function validateForm(form) {
        let isValid = true;
        
        // Réinitialiser les erreurs
        form.querySelectorAll('.error-message').forEach(el => el.remove());
        form.querySelectorAll('.form-group').forEach(el => el.classList.remove('has-error'));
        
        // Valider chaque champ requis
        form.querySelectorAll('[required]').forEach(input => {
            if (!input.value.trim()) {
                markFieldAsError(input, 'Ce champ est obligatoire');
                isValid = false;
            }
            
            // Validation spécifique par type
            if (input.type === 'email' && input.value) {
                if (!isValidEmail(input.value)) {
                    markFieldAsError(input, 'Email invalide');
                    isValid = false;
                }
            }
            
            if (input.type === 'tel' && input.value) {
                if (!isValidPhone(input.value)) {
                    markFieldAsError(input, 'Numéro de téléphone invalide');
                    isValid = false;
                }
            }
            
            if (input.type === 'number' && input.min) {
                if (parseFloat(input.value) < parseFloat(input.min)) {
                    markFieldAsError(input, `La valeur doit être au moins ${input.min}`);
                    isValid = false;
                }
            }
        });
        
        return isValid;
    }
    
    function markFieldAsError(input, message) {
        const formGroup = input.closest('.form-group');
        if (formGroup) {
            formGroup.classList.add('has-error');
            const error = document.createElement('div');
            error.className = 'error-message';
            error.textContent = message;
            error.style.cssText = 'color: #dc3545; font-size: 14px; margin-top: 5px;';
            formGroup.appendChild(error);
        }
    }
    
    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }
    
    function isValidPhone(phone) {
        return /^[0-9+\-\s()]{10,}$/.test(phone);
    }
    
    // ==================== TABLEAU DE BORD - CHARTS ====================
    
    function initDashboardCharts() {
        // Vérifier si on est sur le dashboard
        if (!document.querySelector('.dashboard-stats')) return;
        
        // Chart.js est requis - vérifier s'il est chargé
        if (typeof Chart === 'undefined') {
            console.warn('Chart.js non chargé - les graphiques seront désactivés');
            return;
        }
        
        // Graphique des interventions par statut
        const statusCtx = document.getElementById('interventionsByStatusChart');
        if (statusCtx) {
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Planifié', 'En cours', 'Terminé', 'Annulé'],
                    datasets: [{
                        data: [12, 8, 20, 3],
                        backgroundColor: [
                            '#17a2b8',
                            '#ffc107', 
                            '#28a745',
                            '#dc3545'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });
        }
        
        // Graphique des interventions par mois
        const monthlyCtx = document.getElementById('interventionsMonthlyChart');
        if (monthlyCtx) {
            new Chart(monthlyCtx, {
                type: 'line',
                data: {
                    labels: ['Jan', 'Fév', 'Mar', 'Avr', 'Mai', 'Jun', 'Jul', 'Aoû', 'Sep', 'Oct', 'Nov', 'Déc'],
                    datasets: [{
                        label: 'Interventions',
                        data: [5, 8, 12, 9, 15, 18, 22, 20, 16, 12, 8, 6],
                        borderColor: '#1a2980',
                        backgroundColor: 'rgba(26, 41, 128, 0.1)',
                        fill: true,
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }
    
    // ==================== GESTION DES DATATABLES ====================
    
    function initDataTables() {
        const tables = document.querySelectorAll('table[data-datatable]');
        
        tables.forEach(table => {
            // Ajouter des fonctionnalités de tri basiques
            const headers = table.querySelectorAll('th[data-sortable]');
            
            headers.forEach(header => {
                header.style.cursor = 'pointer';
                header.addEventListener('click', function() {
                    sortTable(table, this.cellIndex);
                });
            });
            
            // Ajouter recherche
            const searchContainer = document.createElement('div');
            searchContainer.className = 'table-search';
            searchContainer.innerHTML = `
                <input type="text" placeholder="Rechercher..." class="search-input">
                <button class="search-clear">×</button>
            `;
            
            table.parentNode.insertBefore(searchContainer, table);
            
            const searchInput = searchContainer.querySelector('.search-input');
            const searchClear = searchContainer.querySelector('.search-clear');
            
            searchInput.addEventListener('input', function() {
                filterTable(table, this.value);
            });
            
            searchClear.addEventListener('click', function() {
                searchInput.value = '';
                filterTable(table, '');
            });
        });
    }
    
    function sortTable(table, columnIndex) {
        const tbody = table.querySelector('tbody');
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const isNumeric = table.querySelector(`th:nth-child(${columnIndex + 1})`).getAttribute('data-sort') === 'numeric';
        
        rows.sort((a, b) => {
            const aValue = a.cells[columnIndex].textContent.trim();
            const bValue = b.cells[columnIndex].textContent.trim();
            
            if (isNumeric) {
                return parseFloat(aValue) - parseFloat(bValue);
            } else {
                return aValue.localeCompare(bValue, 'fr');
            }
        });
        
        // Inverser l'ordre si déjà trié
        if (tbody.getAttribute('data-sorted') === columnIndex) {
            rows.reverse();
            tbody.removeAttribute('data-sorted');
        } else {
            tbody.setAttribute('data-sorted', columnIndex);
        }
        
        // Réappliquer les lignes
        rows.forEach(row => tbody.appendChild(row));
    }
    
    function filterTable(table, searchTerm) {
        const tbody = table.querySelector('tbody');
        const rows = tbody.querySelectorAll('tr');
        
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            if (text.includes(searchTerm.toLowerCase())) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }
    
    // ==================== AUTO-COMPLÉTION ====================
    
    function initAutocomplete() {
        document.querySelectorAll('[data-autocomplete]').forEach(input => {
            const sourceUrl = input.getAttribute('data-autocomplete');
            
            input.addEventListener('input', debounce(function() {
                const query = this.value.trim();
                if (query.length < 2) return;
                
                fetchData(`${sourceUrl}?q=${encodeURIComponent(query)}`)
                    .then(data => {
                        showAutocompleteSuggestions(this, data);
                    })
                    .catch(error => {
                        console.error('Erreur autocomplete:', error);
                    });
            }, 300));
        });
    }
    
    function showAutocompleteSuggestions(input, suggestions) {
        // Supprimer les anciennes suggestions
        const existingList = input.nextElementSibling;
        if (existingList && existingList.classList.contains('autocomplete-list')) {
            existingList.remove();
        }
        
        if (suggestions.length === 0) return;
        
        // Créer la liste
        const list = document.createElement('ul');
        list.className = 'autocomplete-list';
        list.style.cssText = `
            position: absolute;
            background: white;
            border: 1px solid #ddd;
            max-height: 200px;
            overflow-y: auto;
            z-index: 1000;
            width: ${input.offsetWidth}px;
            margin: 0;
            padding: 0;
            list-style: none;
        `;
        
        suggestions.forEach(item => {
            const li = document.createElement('li');
            li.textContent = item.name || item;
            li.style.cssText = 'padding: 8px; cursor: pointer; border-bottom: 1px solid #eee;';
            
            li.addEventListener('click', function() {
                input.value = item.value || item.name || item;
                list.remove();
                
                // Déclencher un événement de changement
                input.dispatchEvent(new Event('change'));
            });
            
            list.appendChild(li);
        });
        
        input.parentNode.appendChild(list);
    }
    
    // ==================== UPLOAD DE FICHIERS ====================
    
    function initFileUpload() {
        document.querySelectorAll('.file-upload').forEach(container => {
            const input = container.querySelector('input[type="file"]');
            const label = container.querySelector('.file-upload-label');
            const preview = container.querySelector('.file-preview');
            
            if (!input || !label) return;
            
            input.addEventListener('change', function() {
                if (this.files.length > 0) {
                    const fileName = this.files[0].name;
                    label.textContent = fileName;
                    
                    // Afficher un aperçu pour les images
                    if (preview && this.files[0].type.startsWith('image/')) {
                        const reader = new FileReader();
                        reader.onload = function(e) {
                            preview.innerHTML = `<img src="${e.target.result}" style="max-width: 100px; max-height: 100px;">`;
                        };
                        reader.readAsDataURL(this.files[0]);
                    }
                } else {
                    label.textContent = 'Choisir un fichier';
                    if (preview) preview.innerHTML = '';
                }
            });
        });
    }
    
    // ==================== UTILITAIRES ====================
    
    // Debounce pour limiter les appels fréquents
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    // Copier dans le presse-papier
    document.querySelectorAll('[data-copy]').forEach(button => {
        button.addEventListener('click', function() {
            const text = this.getAttribute('data-copy');
            navigator.clipboard.writeText(text).then(() => {
                showNotification('Copié dans le presse-papier', 'success');
            }).catch(err => {
                showNotification('Erreur lors de la copie', 'error');
            });
        });
    });
    
    // Affichage/masquage de mot de passe
    document.querySelectorAll('.toggle-password').forEach(button => {
        button.addEventListener('click', function() {
            const input = this.previousElementSibling;
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            this.textContent = type === 'password' ? '👁️' : '👁️‍🗨️';
        });
    });
    
    // ==================== INITIALISATION ====================
    
    // Initialiser tous les composants
    function initAll() {
        console.log('Initialisation des composants JavaScript...');
        
        // Notifications
        window.showNotification = showNotification;
        window.confirmAction = confirmAction;
        
        // Initialiser les composants
        initDashboardCharts();
        initDataTables();
        initAutocomplete();
        initFileUpload();
        
        // Style pour les notifications
        addNotificationStyles();
        
        // Vérifier les sessions expirées
        checkSession();
        
        // Auto-save pour les formulaires longs
        initAutoSave();
        
        console.log('✅ Composants JavaScript initialisés');
    }
    
    function addNotificationStyles() {
        const style = document.createElement('style');
        style.textContent = `
            .notification {
                background: white;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                margin-bottom: 10px;
                transform: translateX(100%);
                opacity: 0;
                transition: all 0.3s ease;
                overflow: hidden;
            }
            
            .notification.show {
                transform: translateX(0);
                opacity: 1;
            }
            
            .notification-content {
                display: flex;
                align-items: center;
                padding: 15px 20px;
                border-left: 4px solid #666;
            }
            
            .notification-success .notification-content {
                border-left-color: #28a745;
                background: #d4edda;
            }
            
            .notification-error .notification-content {
                border-left-color: #dc3545;
                background: #f8d7da;
            }
            
            .notification-warning .notification-content {
                border-left-color: #ffc107;
                background: #fff3cd;
            }
            
            .notification-info .notification-content {
                border-left-color: #17a2b8;
                background: #d1ecf1;
            }
            
            .notification-icon {
                margin-right: 12px;
                font-size: 20px;
            }
            
            .notification-message {
                flex: 1;
                font-size: 14px;
            }
            
            .notification-close {
                background: none;
                border: none;
                font-size: 24px;
                cursor: pointer;
                color: #666;
                padding: 0;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-left: 10px;
            }
            
            .notification-close:hover {
                color: #000;
            }
            
            /* Autocomplete */
            .autocomplete-list li:hover {
                background-color: #f8f9fa;
            }
            
            /* Form errors */
            .has-error input,
            .has-error select,
            .has-error textarea {
                border-color: #dc3545 !important;
            }
            
            /* Table search */
            .table-search {
                margin-bottom: 15px;
                position: relative;
                max-width: 300px;
            }
            
            .search-input {
                width: 100%;
                padding: 8px 35px 8px 12px;
                border: 1px solid #ddd;
                border-radius: 4px;
            }
            
            .search-clear {
                position: absolute;
                right: 8px;
                top: 50%;
                transform: translateY(-50%);
                background: none;
                border: none;
                font-size: 20px;
                cursor: pointer;
                color: #999;
            }
            
            .search-clear:hover {
                color: #666;
            }
        `;
        document.head.appendChild(style);
    }
    
    function checkSession() {
        // Vérifier l'expiration de session toutes les 5 minutes
        setInterval(() => {
            fetch('../auth/check_session.php')
                .then(response => response.json())
                .then(data => {
                    if (!data.valid) {
                        showNotification('Votre session va expirer bientôt', 'warning', 0);
                    }
                })
                .catch(() => {
                    // Ignorer les erreurs
                });
        }, 5 * 60 * 1000);
    }
    
    function initAutoSave() {
        document.querySelectorAll('form[data-autosave]').forEach(form => {
            const formId = form.id || 'form_' + Math.random().toString(36).substr(2, 9);
            
            form.querySelectorAll('input, select, textarea').forEach(input => {
                input.addEventListener('input', debounce(function() {
                    saveFormState(form, formId);
                }, 1000));
            });
            
            // Restaurer l'état au chargement
            restoreFormState(form, formId);
        });
    }
    
    function saveFormState(form, formId) {
        const formData = new FormData(form);
        const data = {};
        formData.forEach((value, key) => {
            data[key] = value;
        });
        
        localStorage.setItem(`autosave_${formId}`, JSON.stringify(data));
        localStorage.setItem(`autosave_time_${formId}`, new Date().toISOString());
    }
    
    function restoreFormState(form, formId) {
        const savedData = localStorage.getItem(`autosave_${formId}`);
        const savedTime = localStorage.getItem(`autosave_time_${formId}`);
        
        if (savedData && savedTime) {
            const data = JSON.parse(savedData);
            const time = new Date(savedTime);
            const now = new Date();
            const hoursDiff = (now - time) / (1000 * 60 * 60);
            
            // Ne restaurer que si < 24h
            if (hoursDiff < 24) {
                Object.keys(data).forEach(key => {
                    const input = form.querySelector(`[name="${key}"]`);
                    if (input) {
                        input.value = data[key];
                    }
                });
                
                showNotification('Données restaurées depuis la sauvegarde automatique', 'info');
            } else {
                // Supprimer les données expirées
                localStorage.removeItem(`autosave_${formId}`);
                localStorage.removeItem(`autosave_time_${formId}`);
            }
        }
    }
    
    // ==================== ÉVÉNEMENTS GLOBAUX ====================
    
    // Gérer les liens avec confirmation
    document.querySelectorAll('a[data-confirm]').forEach(link => {
        link.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Êtes-vous sûr ?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
    
    // Mettre à jour l'heure en temps réel
    function updateClock() {
        const clockElements = document.querySelectorAll('.live-clock');
        if (clockElements.length > 0) {
            const now = new Date();
            const timeString = now.toLocaleTimeString('fr-FR', {
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit'
            });
            
            clockElements.forEach(clock => {
                clock.textContent = timeString;
            });
        }
    }
    
    setInterval(updateClock, 1000);
    updateClock();
    
    // ==================== LANCER L'INITIALISATION ====================
    
    // Attendre que tout soit chargé
    setTimeout(initAll, 100);
});

// Exporter des fonctions pour utilisation globale
window.GMAO = {
    showNotification: function(message, type, duration) {
        // La fonction sera définie après DOMContentLoaded
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type, duration);
        }
    },
    
    confirmAction: function(message, callback) {
        if (window.confirm(message)) {
            callback();
        }
    },
    
    formatDate: function(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('fr-FR');
    },
    
    // Fonction pour charger du contenu dynamiquement
    loadContent: function(url, containerId) {
        fetch(url)
            .then(response => response.text())
            .then(html => {
                document.getElementById(containerId).innerHTML = html;
                // Réinitialiser les événements
                setTimeout(() => {
                    document.dispatchEvent(new Event('DOMContentLoaded'));
                }, 100);
            })
            .catch(error => {
                console.error('Erreur chargement contenu:', error);
                this.showNotification('Erreur lors du chargement', 'error');
            });
    }
};

// ==================== GESTION AVANCÉE DES THÈMES ====================

/**
 * Gestionnaire de thèmes amélioré pour une meilleure visibilité
 */
class ThemeManager {
    constructor() {
        this.currentTheme = this.getCurrentTheme();
        this.init();
    }
    
    init() {
        // Appliquer le thème au chargement
        this.applyTheme(this.currentTheme);
        
        // Écouter les changements de thème
        this.setupThemeListeners();
        
        // Observer les changements DOM pour appliquer le thème aux nouveaux éléments
        this.setupMutationObserver();
        
        console.log('✅ ThemeManager initialisé avec le thème:', this.currentTheme);
    }
    
    getCurrentTheme() {
        // Priorité: localStorage > attribut HTML > défaut
        return localStorage.getItem('theme') || 
               document.documentElement.getAttribute('data-theme') || 
               'light';
    }
    
    applyTheme(theme) {
        this.currentTheme = theme;
        
        // Appliquer à l'élément HTML
        document.documentElement.setAttribute('data-theme', theme);
        document.body.setAttribute('data-theme', theme);
        
        // Sauvegarder dans localStorage
        localStorage.setItem('theme', theme);
        
        // Appliquer les styles spécifiques
        this.applyThemeStyles(theme);
        
        // Mettre à jour tous les éléments existants
        this.updateAllElements(theme);
        
        // Déclencher un événement personnalisé
        document.dispatchEvent(new CustomEvent('themeChanged', { 
            detail: { theme: theme } 
        }));
    }
    
    applyThemeStyles(theme) {
        // Supprimer l'ancien style dynamique
        const existingStyle = document.getElementById('dynamic-theme-style');
        if (existingStyle) {
            existingStyle.remove();
        }
        
        // Créer un nouveau style dynamique
        const style = document.createElement('style');
        style.id = 'dynamic-theme-style';
        
        if (theme === 'dark') {
            style.textContent = `
                /* Corrections spécifiques pour le mode sombre */
                * {
                    color-scheme: dark;
                }
                
                body, html {
                    background-color: #1a1a1a !important;
                    color: #ffffff !important;
                }
                
                /* Tous les conteneurs */
                .container, .container-fluid, .main-content, .content {
                    background-color: #1a1a1a !important;
                    color: #ffffff !important;
                }
                
                /* Cartes et panneaux */
                .card, .panel, .box, .widget {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                /* Headers de cartes */
                .card-header, .panel-header {
                    background-color: #404040 !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                /* Tableaux */
                table, .table {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                }
                
                th, td, .table th, .table td {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                .table-dark th {
                    background-color: #1a1a1a !important;
                    color: #ffffff !important;
                }
                
                /* Formulaires */
                input, textarea, select, .form-control, .form-select {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                input:focus, textarea:focus, select:focus {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #3498db !important;
                    box-shadow: 0 0 0 0.2rem rgba(52, 152, 219, 0.25) !important;
                }
                
                /* Labels et textes */
                label, .form-label, h1, h2, h3, h4, h5, h6, p, span, div, a {
                    color: #ffffff !important;
                }
                
                /* Liens spéciaux */
                a:hover {
                    color: #3498db !important;
                }
                
                /* Modals */
                .modal-content {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                }
                
                .modal-header, .modal-body, .modal-footer {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                /* Alertes Bootstrap */
                .alert {
                    color: #ffffff !important;
                }
                
                /* Boutons */
                .btn-outline-primary, .btn-outline-secondary {
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                .btn-outline-primary:hover {
                    background-color: #3498db !important;
                    color: #ffffff !important;
                }
                
                /* Navigation */
                .nav-link {
                    color: #ffffff !important;
                }
                
                /* Bordures */
                .border, .border-top, .border-bottom, .border-left, .border-right {
                    border-color: #404040 !important;
                }
                
                /* Backgrounds spéciaux */
                .bg-light {
                    background-color: #2d2d2d !important;
                }
                
                .bg-white {
                    background-color: #2d2d2d !important;
                }
                
                /* Texte en couleur spécifique */
                .text-muted {
                    color: #b0b0b0 !important;
                }
                
                .text-dark {
                    color: #ffffff !important;
                }
                
                /* Corrections pour les alertes personnalisées */
                .alert-item {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                .alert-unread {
                    background-color: #3d2d2d !important;
                    border-left-color: #e74c3c !important;
                }
                
                .alert-read {
                    background-color: #2d3d2d !important;
                    border-left-color: #27ae60 !important;
                }
                
                /* Corrections pour les statistiques */
                .stat-card {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                }
                
                .stat-number {
                    color: #ffffff !important;
                }
                
                /* Corrections pour les activités récentes */
                .recent-activity {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                }
                
                .data-table th, .data-table td {
                    background-color: #2d2d2d !important;
                    color: #ffffff !important;
                    border-color: #404040 !important;
                }
                
                .data-table tr:hover {
                    background-color: rgba(255,255,255,0.1) !important;
                }
            `;
        } else {
            // Mode clair - styles par défaut
            style.textContent = `
                * {
                    color-scheme: light;
                }
                
                body, html {
                    background-color: #ffffff !important;
                    color: #2c3e50 !important;
                }
            `;
        }
        
        document.head.appendChild(style);
    }
    
    updateAllElements(theme) {
        // Mettre à jour tous les éléments avec des attributs data-theme
        document.querySelectorAll('*').forEach(element => {
            element.setAttribute('data-theme', theme);
        });
        
        // Forcer la mise à jour des styles inline
        if (theme === 'dark') {
            this.forceDarkModeStyles();
        } else {
            this.forceLightModeStyles();
        }
    }
    
    forceDarkModeStyles() {
        // Appliquer les styles sombres aux éléments critiques
        const criticalElements = [
            'body', 'html', '.container', '.container-fluid', '.main-content',
            '.card', '.table', 'input', 'textarea', 'select', '.modal-content'
        ];
        
        criticalElements.forEach(selector => {
            document.querySelectorAll(selector).forEach(element => {
                if (selector === 'body' || selector === 'html' || selector.includes('container') || selector.includes('main-content')) {
                    element.style.backgroundColor = '#1a1a1a';
                    element.style.color = '#ffffff';
                } else {
                    element.style.backgroundColor = '#2d2d2d';
                    element.style.color = '#ffffff';
                    element.style.borderColor = '#404040';
                }
            });
        });
    }
    
    forceLightModeStyles() {
        // Réinitialiser les styles pour le mode clair
        document.querySelectorAll('*').forEach(element => {
            // Supprimer les styles inline forcés
            element.style.removeProperty('background-color');
            element.style.removeProperty('color');
            element.style.removeProperty('border-color');
        });
    }
    
    setupThemeListeners() {
        // Écouter les clics sur les boutons de changement de thème
        document.addEventListener('click', (e) => {
            if (e.target.matches('.theme-toggle, [data-theme-toggle]')) {
                e.preventDefault();
                this.toggleTheme();
            }
        });
        
        // Écouter les changements de thème depuis d'autres onglets
        window.addEventListener('storage', (e) => {
            if (e.key === 'theme') {
                this.applyTheme(e.newValue || 'light');
            }
        });
    }
    
    setupMutationObserver() {
        // Observer les changements DOM pour appliquer le thème aux nouveaux éléments
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                mutation.addedNodes.forEach((node) => {
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        node.setAttribute('data-theme', this.currentTheme);
                        
                        // Appliquer les styles aux nouveaux éléments
                        if (this.currentTheme === 'dark') {
                            this.applyDarkModeToElement(node);
                        }
                    }
                });
            });
        });
        
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
    }
    
    applyDarkModeToElement(element) {
        // Appliquer le mode sombre à un élément spécifique
        const darkStyles = {
            backgroundColor: '#2d2d2d',
            color: '#ffffff',
            borderColor: '#404040'
        };
        
        if (element.matches('body, html, .container, .container-fluid, .main-content')) {
            element.style.backgroundColor = '#1a1a1a';
            element.style.color = '#ffffff';
        } else if (element.matches('.card, .table, input, textarea, select, .modal-content')) {
            Object.assign(element.style, darkStyles);
        }
        
        // Appliquer aux enfants
        element.querySelectorAll('*').forEach(child => {
            child.setAttribute('data-theme', 'dark');
        });
    }
    
    toggleTheme() {
        const newTheme = this.currentTheme === 'light' ? 'dark' : 'light';
        this.applyTheme(newTheme);
        
        // Sauvegarder sur le serveur si possible
        this.saveThemeToServer(newTheme);
        
        // Notification
        if (typeof window.showNotification === 'function') {
            window.showNotification(
                `Thème ${newTheme === 'dark' ? 'sombre' : 'clair'} activé`, 
                'success', 
                2000
            );
        }
    }
    
    saveThemeToServer(theme) {
        // Sauvegarder le thème sur le serveur
        fetch('../users/parametres.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `action=change_theme&theme=${theme}`
        }).catch(error => {
            console.warn('Impossible de sauvegarder le thème sur le serveur:', error);
        });
    }
    
    getTheme() {
        return this.currentTheme;
    }
    
    setTheme(theme) {
        if (['light', 'dark'].includes(theme)) {
            this.applyTheme(theme);
        }
    }
}

// Initialiser le gestionnaire de thèmes
let themeManager;

document.addEventListener('DOMContentLoaded', function() {
    // Initialiser le gestionnaire de thèmes
    themeManager = new ThemeManager();
    
    // Rendre le gestionnaire accessible globalement
    window.ThemeManager = themeManager;
    
    // Forcer l'application du thème après un court délai
    setTimeout(() => {
        themeManager.applyTheme(themeManager.getCurrentTheme());
    }, 100);
    
    // Réappliquer le thème périodiquement pour les éléments dynamiques
    setInterval(() => {
        if (themeManager.currentTheme === 'dark') {
            themeManager.forceDarkModeStyles();
        }
    }, 2000);
});

// ==================== CORRECTIONS SPÉCIFIQUES POUR LES ALERTES ====================

/**
 * Redimensionner automatiquement les alertes pour l'écran
 */
function optimizeAlertsForScreen() {
    const alertsContainer = document.querySelector('.alerts-container');
    if (!alertsContainer) return;
    
    const screenWidth = window.innerWidth;
    const screenHeight = window.innerHeight;
    
    // Ajuster la taille des alertes selon la taille d'écran
    if (screenWidth < 768) {
        // Mobile
        alertsContainer.style.fontSize = '0.8rem';
        alertsContainer.style.maxHeight = '60vh';
    } else if (screenWidth < 1200) {
        // Tablette
        alertsContainer.style.fontSize = '0.85rem';
        alertsContainer.style.maxHeight = '70vh';
    } else {
        // Desktop
        alertsContainer.style.fontSize = '0.9rem';
        alertsContainer.style.maxHeight = '80vh';
    }
    
    // Ajouter un scroll si nécessaire
    alertsContainer.style.overflowY = 'auto';
    
    // Optimiser chaque alerte
    document.querySelectorAll('.alert-item').forEach(alert => {
        // Limiter la hauteur des alertes
        alert.style.maxHeight = '120px';
        alert.style.overflow = 'hidden';
        
        // Ajouter un bouton "Voir plus" si le contenu est tronqué
        const content = alert.querySelector('.alert-content p');
        if (content && content.scrollHeight > content.clientHeight) {
            const expandBtn = document.createElement('button');
            expandBtn.textContent = '...';
            expandBtn.className = 'btn-expand-alert';
            expandBtn.style.cssText = `
                background: none;
                border: none;
                color: #3498db;
                cursor: pointer;
                font-size: 0.8rem;
                padding: 2px 4px;
                margin-left: 5px;
            `;
            
            expandBtn.addEventListener('click', function() {
                if (alert.style.maxHeight === '120px') {
                    alert.style.maxHeight = 'none';
                    this.textContent = 'Réduire';
                } else {
                    alert.style.maxHeight = '120px';
                    this.textContent = '...';
                }
            });
            
            content.appendChild(expandBtn);
        }
    });
}

// Optimiser les alertes au chargement et au redimensionnement
document.addEventListener('DOMContentLoaded', optimizeAlertsForScreen);
window.addEventListener('resize', optimizeAlertsForScreen);

// ==================== EXPORT GLOBAL ====================

// Rendre les fonctions accessibles globalement
window.GMAO = window.GMAO || {};
window.GMAO.ThemeManager = ThemeManager;
window.GMAO.optimizeAlertsForScreen = optimizeAlertsForScreen;
// ==================== CORRECTIONS SPÉCIFIQUES POUR CHART.JS ET GRAPHIQUES ====================

/**
 * Configuration des thèmes pour Chart.js
 */
function configureChartTheme(theme) {
    if (typeof Chart !== 'undefined') {
        // Configuration globale pour Chart.js
        Chart.defaults.color = theme === 'dark' ? '#ffffff' : '#2c3e50';
        Chart.defaults.backgroundColor = theme === 'dark' ? '#2d2d2d' : '#ffffff';
        Chart.defaults.borderColor = theme === 'dark' ? '#404040' : '#dee2e6';
        
        // Configuration pour les grilles
        Chart.defaults.scale.grid.color = theme === 'dark' ? '#404040' : '#dee2e6';
        Chart.defaults.scale.ticks.color = theme === 'dark' ? '#ffffff' : '#2c3e50';
        
        // Configuration pour les légendes
        Chart.defaults.plugins.legend.labels.color = theme === 'dark' ? '#ffffff' : '#2c3e50';
        
        // Configuration pour les tooltips
        Chart.defaults.plugins.tooltip.backgroundColor = theme === 'dark' ? '#2d2d2d' : '#ffffff';
        Chart.defaults.plugins.tooltip.titleColor = theme === 'dark' ? '#ffffff' : '#2c3e50';
        Chart.defaults.plugins.tooltip.bodyColor = theme === 'dark' ? '#ffffff' : '#2c3e50';
        Chart.defaults.plugins.tooltip.borderColor = theme === 'dark' ? '#404040' : '#dee2e6';
        Chart.defaults.plugins.tooltip.borderWidth = 1;
        
        console.log('Configuration Chart.js mise à jour pour le thème:', theme);
    }
}

/**
 * Forcer l'application du thème sur tous les éléments
 */
function forceThemeApplication(theme) {
    const isDark = theme === 'dark';
    
    // Couleurs principales
    const bgPrimary = isDark ? '#1a1a1a' : '#ffffff';
    const bgSecondary = isDark ? '#2d2d2d' : '#f8f9fa';
    const textPrimary = isDark ? '#ffffff' : '#2c3e50';
    const borderColor = isDark ? '#404040' : '#dee2e6';
    
    // Appliquer aux éléments principaux
    document.body.style.backgroundColor = bgPrimary;
    document.body.style.color = textPrimary;
    
    // Conteneurs principaux
    const containers = document.querySelectorAll('.container, .container-fluid, .main-content, .content-wrapper');
    containers.forEach(el => {
        el.style.backgroundColor = bgPrimary;
        el.style.color = textPrimary;
    });
    
    // Cartes et panneaux
    const cards = document.querySelectorAll('.card, .panel, .box, .widget, .stat-card, .recent-activity');
    cards.forEach(el => {
        if (!el.classList.contains('text-white') && !el.classList.contains('bg-primary') && 
            !el.classList.contains('bg-success') && !el.classList.contains('bg-danger') && 
            !el.classList.contains('bg-warning') && !el.classList.contains('bg-info')) {
            el.style.backgroundColor = bgSecondary;
            el.style.color = textPrimary;
            el.style.borderColor = borderColor;
        }
    });
    
    // Headers de cartes
    const cardHeaders = document.querySelectorAll('.card-header, .panel-header');
    cardHeaders.forEach(el => {
        if (!el.closest('.text-white')) {
            el.style.backgroundColor = isDark ? '#404040' : '#f8f9fa';
            el.style.color = textPrimary;
            el.style.borderColor = borderColor;
        }
    });
    
    // Tableaux
    const tables = document.querySelectorAll('table, .table, .data-table');
    tables.forEach(table => {
        table.style.backgroundColor = bgSecondary;
        table.style.color = textPrimary;
        
        // Headers de tableaux
        const headers = table.querySelectorAll('th');
        headers.forEach(th => {
            if (!th.classList.contains('table-dark')) {
                th.style.backgroundColor = isDark ? '#404040' : '#f8f9fa';
                th.style.color = textPrimary;
                th.style.borderColor = borderColor;
            }
        });
        
        // Cellules de tableaux
        const cells = table.querySelectorAll('td');
        cells.forEach(td => {
            td.style.color = textPrimary;
            td.style.borderColor = borderColor;
        });
    });
    
    // Formulaires
    const formElements = document.querySelectorAll('input, textarea, select, .form-control, .form-select');
    formElements.forEach(el => {
        el.style.backgroundColor = bgSecondary;
        el.style.color = textPrimary;
        el.style.borderColor = borderColor;
    });
    
    // Labels et textes
    const textElements = document.querySelectorAll('label, .form-label, h1, h2, h3, h4, h5, h6, p, span, div');
    textElements.forEach(el => {
        if (!el.closest('.btn') && !el.closest('.badge') && !el.closest('.alert') && 
            !el.classList.contains('text-white') && !el.classList.contains('user-avatar')) {
            el.style.color = textPrimary;
        }
    });
    
    // Liens
    const links = document.querySelectorAll('a');
    links.forEach(link => {
        if (!link.classList.contains('btn') && !link.closest('.btn')) {
            link.style.color = isDark ? '#5dade2' : '#3498db';
        }
    });
    
    // Modals
    const modals = document.querySelectorAll('.modal-content, .modal-header, .modal-body, .modal-footer');
    modals.forEach(el => {
        el.style.backgroundColor = bgSecondary;
        el.style.color = textPrimary;
        el.style.borderColor = borderColor;
    });
    
    // Alertes personnalisées
    const alerts = document.querySelectorAll('.alert-item');
    alerts.forEach(alert => {
        if (alert.classList.contains('alert-unread')) {
            alert.style.backgroundColor = isDark ? '#3d2d2d' : '#fff5f5';
        } else if (alert.classList.contains('alert-read')) {
            alert.style.backgroundColor = isDark ? '#2d3d2d' : '#f8f9fa';
        } else {
            alert.style.backgroundColor = bgSecondary;
        }
        alert.style.color = textPrimary;
        alert.style.borderColor = borderColor;
    });
    
    // Canvas (graphiques)
    const canvases = document.querySelectorAll('canvas');
    canvases.forEach(canvas => {
        const parent = canvas.parentElement;
        if (parent) {
            parent.style.backgroundColor = bgSecondary;
            parent.style.borderRadius = '8px';
            parent.style.padding = '15px';
            parent.style.border = `1px solid ${borderColor}`;
        }
    });
    
    console.log('Thème forcé appliqué:', theme);
}

/**
 * Observer pour les nouveaux éléments dynamiques
 */
function setupAdvancedThemeObserver() {
    const observer = new MutationObserver((mutations) => {
        mutations.forEach((mutation) => {
            mutation.addedNodes.forEach((node) => {
                if (node.nodeType === Node.ELEMENT_NODE) {
                    const currentTheme = localStorage.getItem('gmao-theme') || 'light';
                    
                    // Appliquer le thème aux nouveaux éléments
                    if (currentTheme === 'dark') {
                        applyDarkThemeToNewElement(node);
                    }
                    
                    // Si c'est un canvas, configurer Chart.js
                    if (node.tagName === 'CANVAS' || node.querySelector('canvas')) {
                        setTimeout(() => {
                            configureChartTheme(currentTheme);
                        }, 100);
                    }
                }
            });
        });
    });
    
    observer.observe(document.body, {
        childList: true,
        subtree: true,
        attributes: true,
        attributeFilter: ['class', 'style']
    });
}

/**
 * Appliquer le thème sombre aux nouveaux éléments
 */
function applyDarkThemeToNewElement(element) {
    element.style.color = '#ffffff';
    
    if (element.matches('.card, .panel, .box, .widget')) {
        element.style.backgroundColor = '#2d2d2d';
        element.style.borderColor = '#404040';
    } else if (element.matches('input, textarea, select')) {
        element.style.backgroundColor = '#2d2d2d';
        element.style.borderColor = '#404040';
    } else if (element.matches('table, .table')) {
        element.style.backgroundColor = '#2d2d2d';
    }
    
    // Appliquer récursivement aux enfants
    element.querySelectorAll('*').forEach(child => {
        child.style.color = '#ffffff';
    });
}

/**
 * Améliorer le gestionnaire de thèmes existant
 */
document.addEventListener('DOMContentLoaded', function() {
    // Attendre que le ThemeManager soit initialisé
    setTimeout(() => {
        const currentTheme = localStorage.getItem('gmao-theme') || 'light';
        
        // Configurer Chart.js
        configureChartTheme(currentTheme);
        
        // Forcer l'application du thème
        forceThemeApplication(currentTheme);
        
        // Configurer l'observer avancé
        setupAdvancedThemeObserver();
        
        // Écouter les changements de thème
        document.addEventListener('themeChanged', function(e) {
            const newTheme = e.detail.theme;
            configureChartTheme(newTheme);
            forceThemeApplication(newTheme);
        });
        
        // Réappliquer le thème périodiquement pour les éléments dynamiques
        setInterval(() => {
            const theme = localStorage.getItem('gmao-theme') || 'light';
            if (theme === 'dark') {
                // Vérifier et corriger les éléments qui ont perdu leur style
                const problematicElements = document.querySelectorAll('*:not([data-theme-applied])');
                problematicElements.forEach(el => {
                    if (el.style.color === '' || el.style.color === 'rgb(44, 62, 80)') {
                        el.style.color = '#ffffff';
                        el.setAttribute('data-theme-applied', 'true');
                    }
                });
            }
        }, 3000);
        
        console.log('✅ Système de thèmes avancé initialisé');
        
    }, 500);
});

// ==================== CORRECTIONS SPÉCIFIQUES POUR LES STATISTIQUES ====================

/**
 * Optimiser l'affichage des statistiques
 */
function optimizeStatisticsDisplay() {
    // Cartes KPI
    const kpiCards = document.querySelectorAll('.kpi-card, .stat-card');
    kpiCards.forEach(card => {
        // S'assurer que les textes sont visibles
        const texts = card.querySelectorAll('h3, h4, p, span');
        texts.forEach(text => {
            if (document.documentElement.getAttribute('data-theme') === 'dark') {
                text.style.color = '#ffffff';
            }
        });
    });
    
    // Graphiques
    const chartContainers = document.querySelectorAll('.chart-container, .chart-wrapper');
    chartContainers.forEach(container => {
        if (document.documentElement.getAttribute('data-theme') === 'dark') {
            container.style.backgroundColor = '#2d2d2d';
            container.style.border = '1px solid #404040';
            container.style.borderRadius = '8px';
            container.style.padding = '15px';
        }
    });
}

// Optimiser l'affichage au chargement et lors des changements de thème
document.addEventListener('DOMContentLoaded', optimizeStatisticsDisplay);
document.addEventListener('themeChanged', optimizeStatisticsDisplay);

// ==================== EXPORT GLOBAL ====================

window.GMAO = window.GMAO || {};
window.GMAO.configureChartTheme = configureChartTheme;
window.GMAO.forceThemeApplication = forceThemeApplication;
window.GMAO.optimizeStatisticsDisplay = optimizeStatisticsDisplay;