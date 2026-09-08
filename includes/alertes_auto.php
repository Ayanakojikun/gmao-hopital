<?php
/**
 * Système d'alertes automatiques pour GMAO Hospitalière
 * Génère des alertes basées sur l'état du système
 */

function genererAlertesAutomatiques($pdo) {
    try {
        // 1. Alertes pour équipements hors service depuis longtemps
        $stmt = $pdo->query("
            SELECT COUNT(*) as count, GROUP_CONCAT(nom SEPARATOR ', ') as equipements
            FROM equipements 
            WHERE statut = 'hors_service' 
            AND date_creation < DATE_SUB(NOW(), INTERVAL 7 DAY)
        ");
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            // Vérifier si cette alerte existe déjà aujourd'hui
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM alertes 
                WHERE type = 'equipement' 
                AND statut = 'non_lu' 
                AND titre LIKE '%équipements hors service%'
                AND DATE(date_creation) = CURDATE()
            ");
            $stmt->execute();
            
            if ($stmt->fetch()['count'] == 0) {
                $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, 'equipement', 'non_lu')");
                $stmt->execute([
                    "⚠️ Équipements hors service prolongé",
                    "{$result['count']} équipement(s) sont hors service depuis plus de 7 jours : " . substr($result['equipements'], 0, 100) . "..."
                ]);
            }
        }

        // 2. Alertes pour interventions en retard
        $stmt = $pdo->query("
            SELECT COUNT(*) as count, GROUP_CONCAT(CONCAT('INT-', LPAD(id, 4, '0')) SEPARATOR ', ') as interventions
            FROM interventions 
            WHERE statut IN ('en_attente', 'planifiee') 
            AND date_demande < DATE_SUB(NOW(), INTERVAL 3 DAY)
        ");
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM alertes 
                WHERE type = 'intervention' 
                AND statut = 'non_lu' 
                AND titre LIKE '%interventions en retard%'
                AND DATE(date_creation) = CURDATE()
            ");
            $stmt->execute();
            
            if ($stmt->fetch()['count'] == 0) {
                $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, 'intervention', 'non_lu')");
                $stmt->execute([
                    "⏰ Interventions en retard",
                    "{$result['count']} intervention(s) sont en attente depuis plus de 3 jours : " . substr($result['interventions'], 0, 100) . "..."
                ]);
            }
        }

        // 3. Alertes pour interventions urgentes non traitées
        $stmt = $pdo->query("
            SELECT COUNT(*) as count, GROUP_CONCAT(CONCAT('INT-', LPAD(id, 4, '0')) SEPARATOR ', ') as interventions
            FROM interventions 
            WHERE priorite = 'urgente' 
            AND statut IN ('en_attente', 'planifiee')
            AND date_demande < DATE_SUB(NOW(), INTERVAL 1 DAY)
        ");
        $result = $stmt->fetch();
        
        if ($result['count'] > 0) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM alertes 
                WHERE type = 'critique' 
                AND statut = 'non_lu' 
                AND titre LIKE '%interventions urgentes%'
                AND DATE(date_creation) = CURDATE()
            ");
            $stmt->execute();
            
            if ($stmt->fetch()['count'] == 0) {
                $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, 'critique', 'non_lu')");
                $stmt->execute([
                    "🚨 Interventions urgentes non traitées",
                    "{$result['count']} intervention(s) urgente(s) ne sont pas encore traitées : " . substr($result['interventions'], 0, 100) . "..."
                ]);
            }
        }

        // 4. Alertes pour maintenance préventive
        $stmt = $pdo->query("
            SELECT COUNT(*) as count, GROUP_CONCAT(nom SEPARATOR ', ') as equipements
            FROM equipements 
            WHERE statut = 'actif'
            AND id NOT IN (
                SELECT DISTINCT equipement_id 
                FROM interventions 
                WHERE type = 'preventive' 
                AND date_demande > DATE_SUB(NOW(), INTERVAL 6 MONTH)
            )
        ");
        $result = $stmt->fetch();
        
        if ($result['count'] > 5) { // Seulement si plus de 5 équipements
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM alertes 
                WHERE type = 'maintenance' 
                AND statut = 'non_lu' 
                AND titre LIKE '%maintenance préventive%'
                AND DATE(date_creation) = CURDATE()
            ");
            $stmt->execute();
            
            if ($stmt->fetch()['count'] == 0) {
                $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, 'maintenance', 'non_lu')");
                $stmt->execute([
                    "🔧 Maintenance préventive requise",
                    "{$result['count']} équipement(s) n'ont pas eu de maintenance préventive depuis 6 mois"
                ]);
            }
        }

        // 5. Alertes pour taux d'utilisation élevé
        $stmt = $pdo->query("
            SELECT 
                e.nom,
                COUNT(i.id) as nb_interventions
            FROM equipements e
            LEFT JOIN interventions i ON e.id = i.equipement_id
            WHERE i.date_demande > DATE_SUB(NOW(), INTERVAL 1 MONTH)
            GROUP BY e.id, e.nom
            HAVING nb_interventions > 5
            ORDER BY nb_interventions DESC
            LIMIT 3
        ");
        $equipements_problematiques = $stmt->fetchAll();
        
        if (!empty($equipements_problematiques)) {
            $stmt = $pdo->prepare("
                SELECT COUNT(*) as count 
                FROM alertes 
                WHERE type = 'equipement' 
                AND statut = 'non_lu' 
                AND titre LIKE '%équipements problématiques%'
                AND DATE(date_creation) = CURDATE()
            ");
            $stmt->execute();
            
            if ($stmt->fetch()['count'] == 0) {
                $noms = array_column($equipements_problematiques, 'nom');
                $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, 'equipement', 'non_lu')");
                $stmt->execute([
                    "📊 Équipements problématiques détectés",
                    "Équipements avec beaucoup d'interventions ce mois : " . implode(', ', $noms)
                ]);
            }
        }

        // 6. Alerte de performance système
        $stmt = $pdo->query("
            SELECT 
                (SELECT COUNT(*) FROM equipements WHERE statut = 'actif') as actifs,
                (SELECT COUNT(*) FROM equipements WHERE statut = 'hors_service') as hors_service,
                (SELECT COUNT(*) FROM interventions WHERE statut = 'termine' AND date_demande > DATE_SUB(NOW(), INTERVAL 1 WEEK)) as interventions_semaine
        ");
        $stats = $stmt->fetch();
        
        if ($stats['hors_service'] > 0 && $stats['actifs'] > 0) {
            $taux_panne = ($stats['hors_service'] / ($stats['actifs'] + $stats['hors_service'])) * 100;
            
            if ($taux_panne > 20) { // Plus de 20% d'équipements en panne
                $stmt = $pdo->prepare("
                    SELECT COUNT(*) as count 
                    FROM alertes 
                    WHERE type = 'critique' 
                    AND statut = 'non_lu' 
                    AND titre LIKE '%taux de panne élevé%'
                    AND DATE(date_creation) = CURDATE()
                ");
                $stmt->execute();
                
                if ($stmt->fetch()['count'] == 0) {
                    $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, 'critique', 'non_lu')");
                    $stmt->execute([
                        "🚨 Taux de panne élevé",
                        sprintf("%.1f%% des équipements sont hors service (%d sur %d)", 
                            $taux_panne, $stats['hors_service'], $stats['actifs'] + $stats['hors_service'])
                    ]);
                }
            }
        }

        return true;
        
    } catch (Exception $e) {
        error_log("Erreur génération alertes automatiques: " . $e->getMessage());
        return false;
    }
}

/**
 * Nettoyer les anciennes alertes (plus de 30 jours)
 */
function nettoyerAnciennesAlertes($pdo) {
    try {
        $stmt = $pdo->prepare("DELETE FROM alertes WHERE date_creation < DATE_SUB(NOW(), INTERVAL 30 DAY)");
        $stmt->execute();
        return true;
    } catch (Exception $e) {
        error_log("Erreur nettoyage alertes: " . $e->getMessage());
        return false;
    }
}

/**
 * Obtenir le nombre d'alertes non lues
 */
function getNombreAlertesNonLues($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM alertes WHERE statut = 'non_lu'");
        return $stmt->fetch()['count'];
    } catch (Exception $e) {
        return 0;
    }
}

/**
 * Obtenir les alertes récentes pour le dashboard
 */
function getAlertesRecentes($pdo, $limit = 5) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM alertes ORDER BY date_creation DESC LIMIT ?");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}
?>