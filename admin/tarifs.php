<?php
// Formules tarifaires (selon le nombre de chambres) affichées sur la page d'accueil du site (table pricing_plans de gestion-hotel)
require __DIR__ . '/app.php';
require_login();
$g = gestion_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'add') {
            $nom = trim($_POST['name'] ?? '');
            $min = max(0, (int) ($_POST['min_rooms'] ?? 0));
            $maxRaw = trim($_POST['max_rooms'] ?? '');
            $max = $maxRaw === '' ? null : (int) $maxRaw;
            if ($nom === '') {
                throw new RuntimeException("L'intitulé de la formule est obligatoire.");
            }
            if ($max !== null && $max < $min) {
                throw new RuntimeException('Le nombre maximum de chambres doit être supérieur ou égal au minimum.');
            }
            $ordre = (int) $g->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM pricing_plans')->fetchColumn();
            $g->prepare('INSERT INTO pricing_plans (name,min_rooms,max_rooms,price,period,features,is_featured,is_active,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,?,NOW(),NOW())')
                ->execute([
                    mb_substr($nom, 0, 100), $min, $max,
                    max(0, (int) ($_POST['price'] ?? 0)),
                    mb_substr(trim($_POST['period'] ?? '') ?: 'mois', 0, 30),
                    mb_substr(trim($_POST['features'] ?? ''), 0, 2000) ?: null,
                    isset($_POST['is_featured']) ? 1 : 0,
                    isset($_POST['is_active']) ? 1 : 0,
                    $ordre,
                ]);
            flash('Tarif ajouté.');
        } elseif ($action === 'toggle') {
            $g->prepare('UPDATE pricing_plans SET is_active=1-is_active, updated_at=NOW() WHERE id=?')->execute([$id]);
            flash('Visibilité modifiée.');
        } elseif ($action === 'delete') {
            $g->prepare('DELETE FROM pricing_plans WHERE id=?')->execute([$id]);
            flash('Tarif supprimé.');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'danger');
    }
    redirect('tarifs.php');
}

$plans = $g->query('SELECT * FROM pricing_plans ORDER BY sort_order, min_rooms')->fetchAll();
header_html('Tarifs', 'tarifs.php');
?>
<h3 class="mb-3">Tarifs de l'application (page d'accueil)</h3>

<div class="card mb-4"><div class="card-body">
  <h5>Ajouter un tarif</h5>
  <form method="post" class="row g-2"><?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="col-md-3"><input name="name" class="form-control" placeholder="Intitulé (ex. Essentiel)" required maxlength="100"></div>
    <div class="col-md-2"><input type="number" name="min_rooms" min="0" value="0" class="form-control" title="Chambres (de)" placeholder="Chambres de"></div>
    <div class="col-md-2"><input type="number" name="max_rooms" min="0" class="form-control" title="Vide = sans limite" placeholder="à (vide = illimité)"></div>
    <div class="col-md-3"><input type="number" name="price" min="0" value="0" class="form-control" required placeholder="Prix (FCFA)"></div>
    <div class="col-md-2"><input name="period" class="form-control" value="mois" maxlength="30" placeholder="Par"></div>
    <div class="col-12"><textarea name="features" class="form-control" rows="3" placeholder="Avantages (un par ligne)" maxlength="2000"></textarea></div>
    <div class="col-md-3 d-flex align-items-center"><label><input type="checkbox" name="is_featured"> Recommandée</label></div>
    <div class="col-md-4 d-flex align-items-center"><label><input type="checkbox" name="is_active" checked> Publiée sur la page d'accueil</label></div>
    <div class="col-md-2"><button class="btn btn-dark w-100">Ajouter</button></div>
  </form>
</div></div>

<table class="table table-sm align-middle">
  <thead><tr><th>Formule</th><th>Chambres</th><th class="text-end">Prix</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($plans as $p): ?>
    <tr>
      <td><strong><?= e($p['name']) ?></strong>
        <?php if ($p['is_featured']): ?><span class="badge text-bg-warning">Recommandée</span><?php endif; ?>
        <?php if ($p['features']): ?><br><small class="text-muted"><?= e(implode(' · ', array_filter(array_map('trim', explode("\n", $p['features']))))) ?></small><?php endif; ?></td>
      <td><?= (int) $p['min_rooms'] ?> – <?= $p['max_rooms'] === null ? 'illimité' : (int) $p['max_rooms'] ?></td>
      <td class="text-end"><?= number_format((int) $p['price'], 0, ',', ' ') ?> FCFA / <?= e($p['period']) ?></td>
      <td><?= $p['is_active'] ? '<span class="badge text-bg-success">Publié</span>' : '<span class="badge text-bg-secondary">Masqué</span>' ?></td>
      <td class="text-end text-nowrap">
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button class="btn btn-sm btn-outline-secondary"><?= $p['is_active'] ? 'Masquer' : 'Publier' ?></button></form>
        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce tarif ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$plans): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucun tarif.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php footer_html();
