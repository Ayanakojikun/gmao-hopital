# GMAO Hospitalière — gestion de la maintenance des équipements médicaux

Application web PHP/MySQL de GMAO (gestion de maintenance assistée par ordinateur) pour un service biomédical hospitalier : inventaire des équipements, planification et suivi des interventions, alertes et statistiques, avec des droits différents selon le rôle de chaque utilisateur.

Projet académique — Génie biomédical, UM6SS (Rabat).

## Fonctionnalités

- **Équipements** : ajout, consultation, modification, suppression (les interventions liées sont supprimées en cascade)
- **Interventions** : création, suivi par statut et priorité, affectation à un technicien
- **Tableau de bord** : indicateurs, alertes automatiques (maintenances en retard, etc.), statistiques
- **Utilisateurs et rôles** : administrateur, responsable maintenance, ingénieur biomédical, technicien, médecin, infirmier, financier
- **Sauvegardes** (administrateur) : export SQL de la base et archive ZIP des fichiers
- **Diagrammes UML** : cas d'utilisation et classes (`*.puml`, voir `README_DIAGRAMMES.md`)

## Installation (XAMPP / WAMP)

1. Copier le dossier dans `htdocs/` (par exemple `htdocs/gmao_hopital/`) et démarrer Apache et MySQL.
2. **Option A — installation automatique** : ouvrir `http://localhost/gmao_hopital/install_simple.php` et cliquer sur *Installer*. La base est créée avec des données de démonstration, puis l'installeur se verrouille (`config/installed.lock`).
   **Option B — manuelle** : importer `sql/database.sql` dans phpMyAdmin.
3. Ouvrir `http://localhost/gmao_hopital/` et se connecter.

Comptes de démonstration (installation automatique) : `admin`, `technicien1`, `ingenieur1`, `medecin1`… mot de passe `password123`. **À changer avant tout usage réel.**

### Configuration de la base

Par défaut : MySQL local, utilisateur `root` sans mot de passe (XAMPP). Pour un autre serveur, définir les variables d'environnement `GMAO_DB_HOST`, `GMAO_DB_PORT`, `GMAO_DB_NAME`, `GMAO_DB_USER`, `GMAO_DB_PASS` (voir `config/db.php`).

## Structure

```
auth/          connexion, déconnexion, contrôle de session
config/        connexion à la base (fonction db() partagée)
dashboard/     tableau de bord, alertes, statistiques
equipements/   CRUD des équipements
interventions/ CRUD des interventions
users/         utilisateurs, paramètres, diagrammes
includes/      en-tête, menu selon le rôle, fonctions communes, validation
public/        CSS et JavaScript
sql/           schéma et données (database.sql)
backups/       sauvegardes générées (non versionnées, accès web bloqué)
```

## Sécurité

- Mots de passe hachés (`password_hash` / `password_verify`), requêtes préparées PDO
- Nouvel identifiant de session à la connexion ; déconnexion après 30 minutes d'inactivité
- Jeton anti-CSRF sur les suppressions
- Contrôle des droits par rôle sur chaque action sensible
- Installeur accessible uniquement en local et verrouillé après usage
- Sauvegardes hors d'accès web direct, téléchargement réservé à l'administrateur

Application conçue pour un usage pédagogique en réseau local ; un déploiement en production demanderait en plus HTTPS, un compte MySQL dédié et une revue de sécurité complète.
