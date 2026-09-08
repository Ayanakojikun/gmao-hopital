# GMAO Hospitalière — Gestion de Maintenance d'Équipements Médicaux

Application web PHP/MySQL pour la gestion de maintenance des équipements
hospitaliers (équipements médicaux, lits, dispositifs de diagnostic).

## Fonctionnalités
- Gestion des équipements (CRUD)
- Gestion des interventions de maintenance
- Système d'authentification (admin, responsable, ingénieur, technicien, médecin)
- Dashboard avec alertes et statistiques
- Sauvegarde système automatisée
- Diagrammes UML (classes, séquence)

## Actor roles
- Administrateur (accès total)
- Responsable maintenance
- Ingénieur biomédical
- Technicien
- Médecin
- Infirmier
- Financier

## Lancement (XAMPP)
1. Importer `sql/database.sql` dans MySQL
2. Configurer `config/db.php`
3. Accéder via http://localhost/gmao_hopital/
