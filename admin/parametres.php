<?php
require __DIR__ . '/app.php';
require_login();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['entreprise', 'telephone', 'email'] as $cle) {
        $pdo->prepare('INSERT INTO vitrine_parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')
            ->execute([$cle, substr(trim($_POST[$cle] ?? ''), 0, 255)]);
    }
    // Prix de la publicité (FCFA) et délai de grâce (jours) : nombres entiers positifs, vides autorisés pour les prix
    foreach (['pub_prix_trimestre', 'pub_prix_semestre', 'pub_prix_annuel'] as $cle) {
        $v = preg_replace('/\D+/', '', (string) ($_POST[$cle] ?? ''));
        $pdo->prepare('INSERT INTO vitrine_parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')->execute([$cle, substr($v, 0, 12)]);
    }
    $grace = max(0, min(90, (int) ($_POST['pub_grace_jours'] ?? 3)));
    $pdo->prepare('INSERT INTO vitrine_parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')->execute(['pub_grace_jours', (string) $grace]);
    flash('Paramètres enregistrés.');
    redirect('parametres.php');
}

$p = $pdo->query('SELECT cle, valeur FROM vitrine_parametres')->fetchAll(PDO::FETCH_KEY_PAIR);
header_html('Mon entreprise', 'parametres.php');
?>
<h3 class="mb-1">Coordonnées de l'entreprise de gestion</h3>
<p class="text-muted">Quand un hôtel est suspendu ou que son abonnement expire, il voit automatiquement dans son espace un message l'invitant à vous appeler à ce numéro.</p>
<form method="post" class="col-md-5"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Nom de l'entreprise</label><input name="entreprise" class="form-control" value="<?= e($p['entreprise'] ?? '') ?>"></div>
  <div class="mb-3"><label class="form-label">Téléphone à appeler *</label><input name="telephone" class="form-control" required value="<?= e($p['telephone'] ?? '') ?>" placeholder="ex : +223 70 00 00 00"></div>
  <div class="mb-3"><label class="form-label">E-mail (optionnel)</label><input type="email" name="email" class="form-control" value="<?= e($p['email'] ?? '') ?>"></div>
  <hr class="my-4">
  <h5>Prix de la publicité</h5>
  <p class="text-muted small">Affichés à chaque hôtel dans son espace (Info de l'hôtel et Abonnement), en FCFA.</p>
  <div class="mb-3"><label class="form-label">Par trimestre (3 mois)</label><input name="pub_prix_trimestre" inputmode="numeric" class="form-control" value="<?= e($p['pub_prix_trimestre'] ?? '') ?>"></div>
  <div class="mb-3"><label class="form-label">Par semestre (6 mois)</label><input name="pub_prix_semestre" inputmode="numeric" class="form-control" value="<?= e($p['pub_prix_semestre'] ?? '') ?>"></div>
  <div class="mb-3"><label class="form-label">Annuel (12 mois)</label><input name="pub_prix_annuel" inputmode="numeric" class="form-control" value="<?= e($p['pub_prix_annuel'] ?? '') ?>"></div>
  <div class="mb-3"><label class="form-label">Délai de grâce après la fin de la publicité (jours)</label><input type="number" min="0" max="90" name="pub_grace_jours" class="form-control" value="<?= e($p['pub_grace_jours'] ?? '3') ?>"><div class="form-text">Pendant ce délai, l'hôtel reste visible et garde son accès. Par défaut : 3 jours.</div></div>
  <button class="btn btn-dark">Enregistrer</button>
</form>
<?php footer_html();
