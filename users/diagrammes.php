<?php
session_start();
require_once '../config/db.php';
require_once '../includes/functions.php';

// Vérification de l'authentification et des permissions admin
if (!isset($_SESSION['user_id']) || strtolower($_SESSION['user_role']) !== 'admin') {
    header('Location: ../auth/login.php');
    exit();
}

$pageTitle = "Diagrammes UML - GMAO Hospitalière";
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">📊 Diagrammes UML - Architecture Système</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="window.print()">
                            <i class="fas fa-print"></i> Imprimer
                        </button>
                    </div>
                </div>
            </div>

            <!-- Navigation des sections -->
            <nav class="nav nav-pills nav-fill mb-4">
                <a class="nav-link active" href="#diagrammes" onclick="showSection('diagrammes')">📊 Diagrammes Visuels</a>
                <a class="nav-link" href="#tableau" onclick="showSection('tableau')">📋 Tableau Explicatif</a>
            </nav>

            <!-- Section Diagrammes Visuels -->
            <div id="diagrammes-section" class="diagram-section">
                <!-- Diagramme de Cas d'Utilisation -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h3 class="card-title mb-0">🎯 Diagramme de Cas d'Utilisation</h3>
                    </div>
                    <div class="card-body">
                        <div id="usecase-diagram" style="width: 100%; height: 600px; border: 1px solid #ddd; border-radius: 8px;"></div>
                    </div>
                </div>

                <!-- Diagramme de Classes -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h3 class="card-title mb-0">🏗️ Diagramme de Classes</h3>
                    </div>
                    <div class="card-body">
                        <div id="class-diagram" style="width: 100%; height: 700px; border: 1px solid #ddd; border-radius: 8px;"></div>
                    </div>
                </div>
            </div>

            <!-- Section Tableau Explicatif -->
            <div id="tableau-section" class="diagram-section" style="display: none;">
                <div class="card mb-4">
                    <div class="card-header bg-info text-white">
                        <h3 class="card-title mb-0">📋 Tableau Explicatif des Éléments</h3>
                    </div>
                    <div class="card-body">
                        <!-- Acteurs et Rôles -->
                        <h4 class="mb-3">👥 Acteurs du Système</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Acteur</th>
                                        <th>Emoji</th>
                                        <th>Niveau d'Accès</th>
                                        <th>Responsabilités Principales</th>
                                        <th>Cas d'Utilisation Principaux</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Administrateur</strong></td>
                                        <td>👑</td>
                                        <td><span class="badge bg-danger">Complet</span></td>
                                        <td>Gestion complète du système</td>
                                        <td>Gérer utilisateurs, sauvegardes, configuration système</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Responsable Maintenance</strong></td>
                                        <td>📋</td>
                                        <td><span class="badge bg-warning">Élevé</span></td>
                                        <td>Supervision des équipes et équipements</td>
                                        <td>Planifier interventions, gérer équipements, superviser techniciens</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Ingénieur Biomédical</strong></td>
                                        <td>⚙️</td>
                                        <td><span class="badge bg-info">Technique</span></td>
                                        <td>Expertise technique des équipements</td>
                                        <td>Diagnostiquer pannes, configurer équipements, former personnel</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Technicien</strong></td>
                                        <td>🔧</td>
                                        <td><span class="badge bg-success">Opérationnel</span></td>
                                        <td>Exécution des interventions</td>
                                        <td>Effectuer réparations, maintenance préventive, rapports</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Médecin</strong></td>
                                        <td>👨‍⚕️</td>
                                        <td><span class="badge bg-secondary">Consultation</span></td>
                                        <td>Utilisation des équipements médicaux</td>
                                        <td>Consulter état équipements, signaler dysfonctionnements</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Infirmier</strong></td>
                                        <td>👩‍⚕️</td>
                                        <td><span class="badge bg-secondary">Consultation</span></td>
                                        <td>Utilisation quotidienne des équipements</td>
                                        <td>Vérifier équipements, signaler problèmes</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Financier</strong></td>
                                        <td>💰</td>
                                        <td><span class="badge bg-primary">Analytique</span></td>
                                        <td>Analyse des coûts et KPIs</td>
                                        <td>Consulter statistiques, générer rapports financiers</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Classes Principales -->
                        <h4 class="mb-3">🏗️ Classes Principales du Système</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Classe</th>
                                        <th>Type</th>
                                        <th>Responsabilité</th>
                                        <th>Attributs Clés</th>
                                        <th>Relations</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><strong>Utilisateur</strong></td>
                                        <td><span class="badge bg-primary">Entité</span></td>
                                        <td>Gestion des comptes et authentification</td>
                                        <td>id, username, role, theme_preference</td>
                                        <td>1:N avec Intervention (technicien)</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Equipement</strong></td>
                                        <td><span class="badge bg-primary">Entité</span></td>
                                        <td>Représentation des équipements médicaux</td>
                                        <td>id, code, nom, statut, service_id</td>
                                        <td>1:N avec Intervention, N:1 avec Service</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Intervention</strong></td>
                                        <td><span class="badge bg-primary">Entité</span></td>
                                        <td>Gestion des interventions de maintenance</td>
                                        <td>id, code, titre, priorite, statut</td>
                                        <td>N:1 avec Equipement, N:1 avec Utilisateur</td>
                                    </tr>
                                    <tr>
                                        <td><strong>Service</strong></td>
                                        <td><span class="badge bg-primary">Entité</span></td>
                                        <td>Organisation hospitalière par services</td>
                                        <td>id, nom, description</td>
                                        <td>1:N avec Equipement, 1:N avec Utilisateur</td>
                                    </tr>
                                    <tr>
                                        <td><strong>GestionnaireAuthentification</strong></td>
                                        <td><span class="badge bg-warning">Contrôleur</span></td>
                                        <td>Sécurité et authentification</td>
                                        <td>Méthodes de sécurité</td>
                                        <td>Utilise Utilisateur</td>
                                    </tr>
                                    <tr>
                                        <td><strong>GestionnaireEquipements</strong></td>
                                        <td><span class="badge bg-warning">Contrôleur</span></td>
                                        <td>CRUD et gestion des équipements</td>
                                        <td>Méthodes de gestion</td>
                                        <td>Utilise Equipement</td>
                                    </tr>
                                    <tr>
                                        <td><strong>GestionnaireInterventions</strong></td>
                                        <td><span class="badge bg-warning">Contrôleur</span></td>
                                        <td>CRUD et planification des interventions</td>
                                        <td>Méthodes de planification</td>
                                        <td>Utilise Intervention</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Cas d'Utilisation Principaux -->
                        <h4 class="mb-3">🎯 Cas d'Utilisation par Catégorie</h4>
                        <div class="table-responsive mb-4">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Catégorie</th>
                                        <th>Cas d'Utilisation</th>
                                        <th>Acteurs Autorisés</th>
                                        <th>Description</th>
                                        <th>Prérequis</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr class="table-info">
                                        <td rowspan="3"><strong>Authentification</strong></td>
                                        <td>Se connecter</td>
                                        <td>Tous</td>
                                        <td>Authentification dans le système</td>
                                        <td>Compte valide</td>
                                    </tr>
                                    <tr class="table-info">
                                        <td>Gérer son profil</td>
                                        <td>Tous</td>
                                        <td>Modification des informations personnelles</td>
                                        <td>Être connecté</td>
                                    </tr>
                                    <tr class="table-info">
                                        <td>Changer de thème</td>
                                        <td>Tous</td>
                                        <td>Basculer entre mode clair/sombre</td>
                                        <td>Être connecté</td>
                                    </tr>
                                    <tr class="table-success">
                                        <td rowspan="4"><strong>Équipements</strong></td>
                                        <td>Ajouter équipement</td>
                                        <td>Admin, Responsable, Ingénieur</td>
                                        <td>Enregistrer un nouvel équipement</td>
                                        <td>Permissions appropriées</td>
                                    </tr>
                                    <tr class="table-success">
                                        <td>Modifier équipement</td>
                                        <td>Admin, Responsable, Ingénieur</td>
                                        <td>Mettre à jour les informations</td>
                                        <td>Équipement existant</td>
                                    </tr>
                                    <tr class="table-success">
                                        <td>Consulter équipement</td>
                                        <td>Tous sauf Financier</td>
                                        <td>Voir les détails d'un équipement</td>
                                        <td>Équipement existant</td>
                                    </tr>
                                    <tr class="table-success">
                                        <td>Supprimer équipement</td>
                                        <td>Admin, Responsable</td>
                                        <td>Retirer un équipement du système</td>
                                        <td>Permissions élevées</td>
                                    </tr>
                                    <tr class="table-warning">
                                        <td rowspan="4"><strong>Interventions</strong></td>
                                        <td>Créer intervention</td>
                                        <td>Admin, Responsable, Ingénieur, Technicien</td>
                                        <td>Planifier une nouvelle intervention</td>
                                        <td>Équipement sélectionné</td>
                                    </tr>
                                    <tr class="table-warning">
                                        <td>Modifier intervention</td>
                                        <td>Admin, Responsable, Ingénieur, Technicien</td>
                                        <td>Mettre à jour le statut/rapport</td>
                                        <td>Intervention existante</td>
                                    </tr>
                                    <tr class="table-warning">
                                        <td>Assigner technicien</td>
                                        <td>Admin, Responsable, Ingénieur</td>
                                        <td>Attribuer l'intervention à un technicien</td>
                                        <td>Technicien disponible</td>
                                    </tr>
                                    <tr class="table-warning">
                                        <td>Consulter intervention</td>
                                        <td>Tous sauf Financier, Infirmier</td>
                                        <td>Voir les détails d'une intervention</td>
                                        <td>Intervention existante</td>
                                    </tr>
                                    <tr class="table-primary">
                                        <td rowspan="3"><strong>Administration</strong></td>
                                        <td>Gérer utilisateurs</td>
                                        <td>Admin uniquement</td>
                                        <td>CRUD des comptes utilisateurs</td>
                                        <td>Droits administrateur</td>
                                    </tr>
                                    <tr class="table-primary">
                                        <td>Sauvegarder système</td>
                                        <td>Admin uniquement</td>
                                        <td>Créer des sauvegardes</td>
                                        <td>Accès système</td>
                                    </tr>
                                    <tr class="table-primary">
                                        <td>Consulter statistiques</td>
                                        <td>Admin, Responsable, Ingénieur, Financier</td>
                                        <td>Voir les KPIs et rapports</td>
                                        <td>Données disponibles</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Légende -->
                        <div class="alert alert-info">
                            <h5><i class="fas fa-info-circle"></i> Légende des Diagrammes</h5>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Diagramme de Cas d'Utilisation :</strong></p>
                                    <ul>
                                        <li>🎭 <strong>Acteurs</strong> : Représentés par des figures humaines</li>
                                        <li>⭕ <strong>Cas d'utilisation</strong> : Ovales avec nom de l'action</li>
                                        <li>📦 <strong>Système</strong> : Rectangle englobant</li>
                                        <li>➡️ <strong>Relations</strong> : Flèches entre acteurs et cas</li>
                                    </ul>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Diagramme de Classes :</strong></p>
                                    <ul>
                                        <li>📋 <strong>Classes</strong> : Rectangles avec nom, attributs, méthodes</li>
                                        <li>🔗 <strong>Associations</strong> : Lignes avec cardinalités</li>
                                        <li>💎 <strong>Composition</strong> : Losange plein</li>
                                        <li>🔷 <strong>Agrégation</strong> : Losange vide</li>
                                        <li>➡️ <strong>Héritage</strong> : Flèche avec triangle</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Bibliothèques pour les diagrammes -->
<script src="https://unpkg.com/gojs@2.3.13/release/go.js"></script>

<script>
function showSection(sectionName) {
    // Masquer toutes les sections
    const sections = document.querySelectorAll('.diagram-section');
    sections.forEach(section => {
        section.style.display = 'none';
    });
    
    // Afficher la section sélectionnée
    document.getElementById(sectionName + '-section').style.display = 'block';
    
    // Mettre à jour la navigation
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        link.classList.remove('active');
    });
    
    // Activer le lien correspondant
    event.target.classList.add('active');
}

// Initialisation des diagrammes
document.addEventListener('DOMContentLoaded', function() {
    initUseCaseDiagram();
    initClassDiagram();
});

function initUseCaseDiagram() {
    const $ = go.GraphObject.make;
    
    const diagram = $(go.Diagram, "usecase-diagram", {
        "undoManager.isEnabled": true,
        layout: $(go.ForceDirectedLayout),
        "toolManager.hoverDelay": 100
    });

    // Template pour les acteurs
    diagram.nodeTemplateMap.add("Actor",
        $(go.Node, "Auto",
            $(go.Shape, "RoundedRectangle", 
                { fill: "#e3f2fd", stroke: "#1976d2", strokeWidth: 2 }),
            $(go.TextBlock, { margin: 8, font: "bold 12px sans-serif" },
                new go.Binding("text", "name"))
        )
    );

    // Template pour les cas d'utilisation
    diagram.nodeTemplateMap.add("UseCase",
        $(go.Node, "Auto",
            $(go.Shape, "Ellipse", 
                { fill: "#f3e5f5", stroke: "#7b1fa2", strokeWidth: 2 }),
            $(go.TextBlock, { margin: 8, font: "10px sans-serif", wrap: go.TextBlock.WrapFit, width: 80 },
                new go.Binding("text", "name"))
        )
    );

    // Template pour le système
    diagram.nodeTemplateMap.add("System",
        $(go.Node, "Auto",
            $(go.Shape, "RoundedRectangle", 
                { fill: "#fff3e0", stroke: "#f57c00", strokeWidth: 3 }),
            $(go.TextBlock, { margin: 12, font: "bold 14px sans-serif" },
                new go.Binding("text", "name"))
        )
    );

    // Données du diagramme de cas d'utilisation
    diagram.model = new go.GraphLinksModel([
        // Acteurs
        { key: "admin", name: "👑 Administrateur", category: "Actor" },
        { key: "resp", name: "📋 Responsable", category: "Actor" },
        { key: "ing", name: "⚙️ Ingénieur", category: "Actor" },
        { key: "tech", name: "🔧 Technicien", category: "Actor" },
        { key: "med", name: "👨‍⚕️ Médecin", category: "Actor" },
        { key: "fin", name: "💰 Financier", category: "Actor" },
        
        // Système
        { key: "system", name: "🏥 GMAO Hospitalière", category: "System" },
        
        // Cas d'utilisation
        { key: "login", name: "Se connecter", category: "UseCase" },
        { key: "manage_users", name: "Gérer utilisateurs", category: "UseCase" },
        { key: "manage_equip", name: "Gérer équipements", category: "UseCase" },
        { key: "manage_inter", name: "Gérer interventions", category: "UseCase" },
        { key: "view_stats", name: "Consulter statistiques", category: "UseCase" },
        { key: "backup", name: "Sauvegarder", category: "UseCase" }
    ], [
        // Relations acteurs -> cas d'utilisation
        { from: "admin", to: "login" },
        { from: "admin", to: "manage_users" },
        { from: "admin", to: "manage_equip" },
        { from: "admin", to: "manage_inter" },
        { from: "admin", to: "view_stats" },
        { from: "admin", to: "backup" },
        
        { from: "resp", to: "login" },
        { from: "resp", to: "manage_equip" },
        { from: "resp", to: "manage_inter" },
        { from: "resp", to: "view_stats" },
        
        { from: "ing", to: "login" },
        { from: "ing", to: "manage_equip" },
        { from: "ing", to: "manage_inter" },
        { from: "ing", to: "view_stats" },
        
        { from: "tech", to: "login" },
        { from: "tech", to: "manage_inter" },
        
        { from: "med", to: "login" },
        
        { from: "fin", to: "login" },
        { from: "fin", to: "view_stats" }
    ]);
}

function initClassDiagram() {
    const $ = go.GraphObject.make;
    
    const diagram = $(go.Diagram, "class-diagram", {
        "undoManager.isEnabled": true,
        layout: $(go.TreeLayout, { angle: 90, layerSpacing: 50 }),
        "toolManager.hoverDelay": 100
    });

    // Template pour les classes
    diagram.nodeTemplate =
        $(go.Node, "Auto",
            $(go.Shape, "RoundedRectangle", 
                { fill: "#e8f5e8", stroke: "#2e7d32", strokeWidth: 2 }),
            $(go.Panel, "Vertical",
                $(go.TextBlock, { margin: 8, font: "bold 12px sans-serif", background: "#c8e6c9" },
                    new go.Binding("text", "name")),
                $(go.TextBlock, { margin: 4, font: "10px sans-serif", wrap: go.TextBlock.WrapFit, width: 150 },
                    new go.Binding("text", "attributes")),
                $(go.TextBlock, { margin: 4, font: "10px sans-serif", wrap: go.TextBlock.WrapFit, width: 150 },
                    new go.Binding("text", "methods"))
            )
        );

    // Données du diagramme de classes
    diagram.model = new go.GraphLinksModel([
        {
            key: "user",
            name: "Utilisateur",
            attributes: "- id: int\n- username: string\n- role: string\n- theme_preference: string",
            methods: "+ seConnecter()\n+ modifierProfil()\n+ changerTheme()"
        },
        {
            key: "equipment",
            name: "Equipement",
            attributes: "- id: int\n- code: string\n- nom: string\n- statut: string",
            methods: "+ creer()\n+ modifier()\n+ changerStatut()"
        },
        {
            key: "intervention",
            name: "Intervention",
            attributes: "- id: int\n- code: string\n- titre: string\n- priorite: string",
            methods: "+ creer()\n+ assigner()\n+ terminer()"
        },
        {
            key: "service",
            name: "Service",
            attributes: "- id: int\n- nom: string\n- description: string",
            methods: "+ obtenirEquipements()\n+ obtenirUtilisateurs()"
        },
        {
            key: "auth_manager",
            name: "GestionnaireAuth",
            attributes: "- instance: static",
            methods: "+ authentifier()\n+ verifierSession()\n+ genererHash()"
        },
        {
            key: "equip_manager",
            name: "GestionnaireEquipements",
            attributes: "- connexion: PDO",
            methods: "+ lister()\n+ creer()\n+ modifier()\n+ rechercher()"
        }
    ], [
        { from: "service", to: "equipment", text: "1:N" },
        { from: "service", to: "user", text: "1:N" },
        { from: "equipment", to: "intervention", text: "1:N" },
        { from: "user", to: "intervention", text: "1:N" },
        { from: "auth_manager", to: "user", text: "utilise" },
        { from: "equip_manager", to: "equipment", text: "gère" }
    ]);
}

// Fonction d'impression
window.addEventListener('beforeprint', function() {
    // Afficher toutes les sections pour l'impression
    const sections = document.querySelectorAll('.diagram-section');
    sections.forEach(section => {
        section.style.display = 'block';
    });
});

window.addEventListener('afterprint', function() {
    // Restaurer l'affichage normal après impression
    showSection('diagrammes');
});
</script>

<?php include '../includes/footer.php'; ?>