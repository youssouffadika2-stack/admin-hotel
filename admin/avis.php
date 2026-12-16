<?php
// Avis des hôteliers affichés sur la page d'accueil du site (table testimonials de gestion-hotel)
require __DIR__ . '/app.php';
require_login();
$g = gestion_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int) ($_POST['id'] ?? 0);
    try {
        if ($action === 'add') {
            $nom = trim($_POST['author_name'] ?? '');
            $hotel = trim($_POST['hotel_name'] ?? '');
            $msg = trim($_POST['message'] ?? '');
            if ($nom === '' || $hotel === '' || mb_strlen($msg) < 10) {
                throw new RuntimeException('Nom, hôtel et avis (10 caractères minimum) sont obligatoires.');
            }
            $ordre = (int) $g->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM testimonials')->fetchColumn();
            $g->prepare('INSERT INTO testimonials (author_name,author_role,hotel_name,city,message,rating,is_active,sort_order,created_at,updated_at) VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())')
                ->execute([
                    mb_substr($nom, 0, 100),
                    mb_substr(trim($_POST['author_role'] ?? ''), 0, 100) ?: null,
                    mb_substr($hotel, 0, 150),
                    mb_substr(trim($_POST['city'] ?? ''), 0, 100) ?: null,
                    mb_substr($msg, 0, 1000),
                    max(1, min(5, (int) ($_POST['rating'] ?? 5))),
                    isset($_POST['is_active']) ? 1 : 0,
                    $ordre,
                ]);
            flash('Avis ajouté.');
        } elseif ($action === 'toggle') {
            $g->prepare('UPDATE testimonials SET is_active=1-is_active, updated_at=NOW() WHERE id=?')->execute([$id]);
            flash('Visibilité modifiée.');
        } elseif ($action === 'delete') {
            $g->prepare('DELETE FROM testimonials WHERE id=?')->execute([$id]);
            flash('Avis supprimé.');
        }
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'danger');
    }
    redirect('avis.php');
}

$avis = $g->query('SELECT * FROM testimonials ORDER BY sort_order, id DESC')->fetchAll();
header_html('Avis', 'avis.php');
?>
<h3 class="mb-3">Avis des hôteliers (page d'accueil)</h3>

<div class="card mb-4"><div class="card-body">
  <h5>Ajouter un avis</h5>
  <form method="post" class="row g-2"><?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <div class="col-md-3"><input name="author_name" class="form-control" placeholder="Nom" required maxlength="100"></div>
    <div class="col-md-3"><input name="author_role" class="form-control" placeholder="Fonction (ex. Gérant)" maxlength="100"></div>
    <div class="col-md-3"><input name="hotel_name" class="form-control" placeholder="Hôtel" required maxlength="150"></div>
    <div class="col-md-3"><input name="city" class="form-control" placeholder="Ville" maxlength="100"></div>
    <div class="col-12"><textarea name="message" class="form-control" rows="3" placeholder="Avis (10 caractères min.)" required minlength="10" maxlength="1000"></textarea></div>
    <div class="col-md-2"><select name="rating" class="form-select"><?php foreach ([5, 4, 3, 2, 1] as $n): ?><option value="<?= $n ?>"><?= $n ?> / 5</option><?php endforeach; ?></select></div>
    <div class="col-md-4 d-flex align-items-center"><label><input type="checkbox" name="is_active" checked> Publié sur la page d'accueil</label></div>
    <div class="col-md-2"><button class="btn btn-dark w-100">Ajouter</button></div>
  </form>
</div></div>

<table class="table table-sm align-middle">
  <thead><tr><th>Auteur</th><th>Avis</th><th>Note</th><th>Statut</th><th class="text-end">Actions</th></tr></thead>
  <tbody>
  <?php foreach ($avis as $a): ?>
    <tr>
      <td><strong><?= e($a['author_name']) ?></strong><br><small class="text-muted"><?= e(implode(' · ', array_filter([$a['author_role'], $a['hotel_name'], $a['city']]))) ?></small></td>
      <td style="max-width:420px"><?= e(mb_strimwidth($a['message'], 0, 160, '…')) ?></td>
      <td class="text-warning"><?= str_repeat('★', (int) $a['rating']) ?></td>
      <td><?= $a['is_active'] ? '<span class="badge text-bg-success">Publié</span>' : '<span class="badge text-bg-secondary">Masqué</span>' ?></td>
      <td class="text-end text-nowrap">
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button class="btn btn-sm btn-outline-secondary"><?= $a['is_active'] ? 'Masquer' : 'Publier' ?></button></form>
        <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cet avis ?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $a['id'] ?>">
          <button class="btn btn-sm btn-outline-danger">Supprimer</button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$avis): ?><tr><td colspan="5" class="text-center text-muted py-4">Aucun avis.</td></tr><?php endif; ?>
  </tbody>
</table>
<?php footer_html();
