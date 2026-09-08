<?php
require_once('../auth/check_session.php');
require_once('../includes/functions.php');
require_once('../includes/alertes_auto.php');
$pdo = require_once('../config/db.php');

// Vérifier les permissions
if (!in_array($_SESSION['user_role'], ['admin', 'responsable', 'ingenieur', 'technicien'])) {
    header('Location: ../auth/login.php');
    exit();
}

// Traitement des actions
if ($_POST) {
    if (isset($_POST['marquer_lu']) && isset($_POST['alerte_id'])) {
        $stmt = $pdo->prepare("UPDATE alertes SET statut = 'lu' WHERE id = ?");
        $stmt->execute([$_POST['alerte_id']]);
        header('Location: alertes.php');
        exit();
    }
    
    if (isset($_POST['supprimer']) && isset($_POST['alerte_id'])) {
        $stmt = $pdo->prepare("DELETE FROM alertes WHERE id = ?");
        $stmt->execute([$_POST['alerte_id']]);
        header('Location: alertes.php');
        exit();
    }
    
    if (isset($_POST['creer_alerte'])) {
        $titre = $_POST['titre'] ?? '';
        $message = $_POST['message'] ?? '';
        $type = $_POST['type'] ?? 'info';
        
        if (!empty($titre) && !empty($message)) {
            $stmt = $pdo->prepare("INSERT INTO alertes (titre, message, type, statut) VALUES (?, ?, ?, 'non_lu')");
            $stmt->execute([$titre, $message, $type]);
            header('Location: alertes.php');
            exit();
        }
    }
}

// Générer les alertes automatiques
genererAlertesAutomatiques($pdo);
nettoyerAnciennesAlertes($pdo);

// Récupérer les alertes
$alertes = $pdo->query("SELECT * FROM alertes ORDER BY date_creation DESC")->fetchAll();

$pageTitle = "Alertes - GMAO Hospitalière";
include '../includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <!-- Header -->
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">🚨 Centre d'Alertes</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <div class="btn-group me-2">
                        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#nouvelleAlerteModal">
                            <i class="fas fa-plus"></i> Nouvelle Alerte
                        </button>
                    </div>
                </div>
            </div>

            <!-- Tableau des alertes EN HAUT -->
            <?php if (empty($alertes)): ?>
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <i class="fas fa-bell-slash fa-3x mb-3 text-muted"></i>
                        <h3>Aucune alerte</h3>
                        <p>Le système fonctionne normalement. Aucune alerte n'est active pour le moment.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="card-title mb-0">📋 Liste des Alertes (<?= count($alertes) ?>)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Statut</th>
                                        <th>Type</th>
                                        <th>Titre</th>
                                        <th>Message</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($alertes as $alerte): ?>
                                        <tr class="<?= $alerte['statut'] === 'non_lu' ? 'table-warning' : '' ?>">
                                            <td>
                                                <?php if ($alerte['statut'] === 'non_lu'): ?>
                                                    <span class="badge bg-danger">
                                                        <i class="fas fa-exclamation-circle"></i> Non lu
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">
                                                        <i class="fas fa-check-circle"></i> Lu
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php
                                                $type_icons = [
                                                    'maintenance' => '🔧',
                                                    'equipement' => '🩺',
                                                    'intervention' => '⚡',
                                                    'stock' => '📦',
                                                    'critique' => '🚨',
                                                    'info' => 'ℹ️'
                                                ];
                                                $type_colors = [
                                                    'maintenance' => 'warning',
                                                    'equipement' => 'danger',
                                                    'intervention' => 'primary',
                                                    'stock' => 'info',
                                                    'critique' => 'danger',
                                                    'info' => 'secondary'
                                                ];
                                                ?>
                                                <span class="badge bg-<?= $type_colors[$alerte['type']] ?? 'secondary' ?>">
                                                    <?= $type_icons[$alerte['type']] ?? '📋' ?> <?= ucfirst($alerte['type']) ?>
                                                </span>
                                            </td>
                                            <td><strong><?= htmlspecialchars($alerte['titre']) ?></strong></td>
                                            <td><?= htmlspecialchars($alerte['message']) ?></td>
                                            <td><small><?= date('d/m/Y H:i', strtotime($alerte['date_creation'])) ?></small></td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <?php if ($alerte['statut'] === 'non_lu'): ?>
                                                        <form method="POST" style="display: inline;">
                                                            <input type="hidden" name="alerte_id" value="<?= $alerte['id'] ?>">
                                                            <button type="submit" name="marquer_lu" class="btn btn-outline-success btn-sm" title="Marquer comme lu">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </form>
                                                    <?php endif; ?>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette alerte ?')">
                                                        <input type="hidden" name="alerte_id" value="<?= $alerte['id'] ?>">
                                                        <button type="submit" name="supprimer" class="btn btn-outline-danger btn-sm" title="Supprimer">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Statistiques des alertes EN BAS -->
            <div class="row">
                <div class="col-md-3">
                    <div class="card text-white bg-danger">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">
                                        <?php
                                        $non_lues = array_filter($alertes, function($a) { return $a['statut'] === 'non_lu'; });
                                        echo count($non_lues);
                                        ?>
                                    </h4>
                                    <p class="card-text">Non lues</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-exclamation-triangle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-success">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">
                                        <?php
                                        $lues = array_filter($alertes, function($a) { return $a['statut'] === 'lu'; });
                                        echo count($lues);
                                        ?>
                                    </h4>
                                    <p class="card-text">Traitées</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-info">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title"><?= count($alertes) ?></h4>
                                    <p class="card-text">Total</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-bell fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card text-white bg-warning">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <div>
                                    <h4 class="card-title">
                                        <?php
                                        $critiques = array_filter($alertes, function($a) { return $a['type'] === 'critique'; });
                                        echo count($critiques);
                                        ?>
                                    </h4>
                                    <p class="card-text">Critiques</p>
                                </div>
                                <div class="align-self-center">
                                    <i class="fas fa-exclamation fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<!-- Modal Nouvelle Alerte -->
<div class="modal fade" id="nouvelleAlerteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">🚨 Créer une Nouvelle Alerte</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="titre" class="form-label">Titre de l'alerte</label>
                        <input type="text" class="form-control" id="titre" name="titre" required>
                    </div>
                    <div class="mb-3">
                        <label for="message" class="form-label">Message</label>
                        <textarea class="form-control" id="message" name="message" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="type" class="form-label">Type d'alerte</label>
                        <select class="form-select" id="type" name="type" required>
                            <option value="info">ℹ️ Information</option>
                            <option value="maintenance">🔧 Maintenance</option>
                            <option value="equipement">🩺 Équipement</option>
                            <option value="intervention">⚡ Intervention</option>
                            <option value="stock">📦 Stock</option>
                            <option value="critique">🚨 Critique</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="creer_alerte" class="btn btn-primary">Créer l'alerte</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

<?php include '../includes/footer.php'; ?>