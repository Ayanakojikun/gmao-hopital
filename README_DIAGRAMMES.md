# 📊 Guide de Lecture - Diagrammes UML GMAO Hospitalière

## 👥 Acteurs du Système

| Acteur | Emoji | Niveau | Description |
|--------|-------|--------|-------------|
| Administrateur | 👑 | Complet | Accès total au système |
| Responsable Maintenance | 📋 | Élevé | Gestion maintenance et équipes |
| Ingénieur Biomédical | ⚙️ | Technique | Expertise équipements médicaux |
| Technicien | 🔧 | Opérationnel | Exécution des interventions |
| Médecin | 👨‍⚕️ | Consultation | Utilisation des équipements |
| Infirmier | 👩‍⚕️ | Consultation | Utilisation des équipements |
| Financier | 💰 | Statistiques | Analyse financière et KPIs |

## � Matrice des Permissions

| Fonctionnalité | Admin | Resp | Ing | Tech | Med | Inf | Fin |
|----------------|-------|------|-----|------|-----|-----|-----|
| **Utilisateurs** |
| Créer utilisateur | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Modifier utilisateur | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Supprimer utilisateur | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| **Équipements** |
| Ajouter équipement | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Modifier équipement | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Supprimer équipement | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Consulter équipement | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ |
| **Interventions** |
| Créer intervention | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| Modifier intervention | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ |
| Supprimer intervention | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Consulter intervention | ✅ | ✅ | ✅ | ✅ | ✅ | ❌ | ❌ |
| **Statistiques** |
| Dashboard complet | ✅ | ✅ | ✅ | ❌ | ❌ | ❌ | ❌ |
| Dashboard limité | ❌ | ❌ | ❌ | ✅ | ✅ | ✅ | ❌ |
| Statistiques uniquement | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ | ✅ |
| **Système** |
| Sauvegardes | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |
| Logs système | ✅ | ❌ | ❌ | ❌ | ❌ | ❌ | ❌ |

## 🏗️ Classes Principales

| Classe | Responsabilité | Attributs Clés |
|--------|----------------|----------------|
| **Utilisateur** | Gestion des comptes | id, username, role, theme_preference |
| **Equipement** | Gestion des équipements | id, code, nom, statut, service_id |
| **Intervention** | Gestion des interventions | id, code, titre, priorite, statut |
| **Service** | Organisation hospitalière | id, nom, description |
| **HistoriqueMaintenance** | Traçabilité | equipement_id, intervention_id, date_action |
| **Alerte** | Notifications | titre, message, type, statut |

## 🔧 Gestionnaires (Managers)

| Gestionnaire | Domaine | Responsabilités |
|--------------|---------|-----------------|
| **GestionnaireAuthentification** | Sécurité | Authentification, sessions, permissions |
| **GestionnaireEquipements** | Équipements | CRUD équipements, recherche, statistiques |
| **GestionnaireInterventions** | Interventions | CRUD interventions, assignation, KPIs |
| **GestionnaireUtilisateurs** | Utilisateurs | CRUD utilisateurs, rôles, techniciens |
| **GestionnaireStatistiques** | Analyses | MTTR, MTBF, disponibilité, rapports |
| **GestionnaireSauvegarde** | Maintenance | Sauvegardes, restauration, planification |
| **GestionnaireThemes** | Interface | Thèmes, préférences, interface dynamique |

## 📊 Énumérations

### Rôles Utilisateur
| Rôle | Niveau | Description |
|------|--------|-------------|
| ADMIN | 100 | Administrateur système |
| RESPONSABLE | 90 | Responsable maintenance |
| INGENIEUR | 80 | Ingénieur biomédical |
| MEDECIN | 70 | Personnel médical |
| TECHNICIEN | 60 | Technicien maintenance |
| INFIRMIER | 50 | Personnel soignant |
| FINANCIER | 40 | Analyste financier |
| UTILISATEUR | 20 | Utilisateur de base |

### Statuts et Types
| Catégorie | Valeurs Possibles |
|-----------|-------------------|
| **Statut Équipement** | ACTIF, MAINTENANCE, HORS_SERVICE, EN_REPARATION |
| **Statut Intervention** | EN_ATTENTE, PLANIFIEE, EN_COURS, TERMINEE, ANNULEE |
| **Type Intervention** | CORRECTIVE, PREVENTIVE, INSTALLATION, REPARATION, CONTROLE |
| **Priorité Intervention** | BASSE, NORMALE, HAUTE, URGENTE |
| **Thème Interface** | CLAIR, SOMBRE |

## 🔗 Relations Principales

| Relation | Cardinalité | Description |
|----------|-------------|-------------|
| Service → Equipement | 1:N | Un service contient plusieurs équipements |
| Service → Utilisateur | 1:N | Un service emploie plusieurs utilisateurs |
| Equipement → Intervention | 1:N | Un équipement peut avoir plusieurs interventions |
| Utilisateur → Intervention | 1:N | Un technicien peut être assigné à plusieurs interventions |
| Intervention → HistoriqueMaintenance | 1:N | Une intervention génère plusieurs entrées d'historique |
| Equipement → HistoriqueMaintenance | 1:N | Un équipement a un historique de maintenance |

## 🛠️ Visualisation VS Code

| Étape | Action | Raccourci |
|-------|--------|-----------|
| 1 | Installer Extension PlantUML | `Ctrl+Shift+X` → "PlantUML" |
| 2 | Ouvrir fichier .puml | Clic sur le fichier |
| 3 | Prévisualiser | `Alt+D` |
| 4 | Exporter (optionnel) | `Ctrl+Shift+P` → "Export" |

---

*Guide de référence pour la lecture des diagrammes UML de l'application GMAO Hospitalière*