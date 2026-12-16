<?php
// Personnalisation du pied de page de la page d'accueil publique (gestion-hotel lit ces valeurs dans « parametres »)
require __DIR__ . '/app.php';
require_login();
$pdo = db();

// Champ => [libellé, texte par défaut affiché sur le site quand le champ est vide]
const FOOTER_TEXTES = [
    'footer_cta_surtitre' => ['Petit titre du bandeau', 'Votre prochain séjour commence ici'],
    'footer_cta_titre' => ['Titre du bandeau', 'De nouveaux hôtels rejoignent {site} régulièrement.'],
    'footer_cta_texte' => ['Texte du bandeau', 'Revenez découvrir les dernières adresses, comparer les offres et réserver en quelques clics.'],
    'footer_description' => ['Présentation sous le nom du site', 'La plateforme qui réunit plusieurs hôtels partenaires : trouvez, comparez et réservez votre séjour en ligne.'],
    'footer_avantages_titre' => ['Titre de la colonne des avantages', 'Pourquoi revenir ?'],
    'footer_avantage_1' => ['Avantage 1', 'Nouveaux hôtels ajoutés régulièrement'],
    'footer_avantage_2' => ['Avantage 2', 'Réservation en ligne, sans déplacement'],
    'footer_avantage_3' => ['Avantage 3', 'Suivi de votre réservation à tout moment'],
    'footer_copyright' => ['Mention de bas de page', 'Tous droits réservés.'],
];
const FOOTER_LIENS = [
    'footer_facebook' => 'Facebook',
    'footer_instagram' => 'Instagram',
    'footer_whatsapp' => 'WhatsApp (lien wa.me)',
];
const FOOTER_OPTIONS = [
    'footer_afficher_cta' => 'Afficher le bandeau d\'appel en haut du pied de page',
    'footer_afficher_contact' => 'Afficher le téléphone et l\'e-mail de l\'entreprise (page « Mon entreprise »)',
];

function footer_save(PDO $pdo, string $cle, string $valeur): void
{
    $pdo->prepare('INSERT INTO vitrine_parametres (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)')
        ->execute([$cle, $valeur]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['reset'])) {
        $cles = array_merge(array_keys(FOOTER_TEXTES), array_keys(FOOTER_LIENS), array_keys(FOOTER_OPTIONS));
        $pdo->prepare('DELETE FROM vitrine_parametres WHERE cle IN (' . implode(',', array_fill(0, count($cles), '?')) . ')')->execute($cles);
        flash('Pied de page remis aux textes par défaut.');
        redirect('footer.php');
    }
    foreach (array_keys(FOOTER_TEXTES) as $cle) {
        footer_save($pdo, $cle, mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($_POST[$cle] ?? ''))), 0, 255));
    }
    $erreurs = [];
    foreach (FOOTER_LIENS as $cle => $label) {
        $url = trim((string) ($_POST[$cle] ?? ''));
        if ($url !== '' && (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url) || strlen($url) > 255)) {
            $erreurs[] = $label;
            continue;
        }
        footer_save($pdo, $cle, $url);
    }
    foreach (array_keys(FOOTER_OPTIONS) as $cle) {
        footer_save($pdo, $cle, isset($_POST[$cle]) ? '1' : '0');
    }
    $erreurs
        ? flash('Enregistré, sauf les liens invalides (doivent commencer par https://) : ' . implode(', ', $erreurs) . '.', 'warning')
        : flash('Pied de page enregistré : il est visible immédiatement sur le site public.');
    redirect('footer.php');
}

$p = $pdo->query("SELECT cle, valeur FROM vitrine_parametres WHERE cle LIKE 'footer\\_%'")->fetchAll(PDO::FETCH_KEY_PAIR);
header_html('Pied de page du site', 'footer.php');
?>
<h3 class="mb-1">Pied de page de la page d'accueil</h3>
<p class="text-muted">Ces textes s'affichent en bas de toutes les pages publiques (accueil, fiche hôtel, suivi de réservation). Laissez un champ vide pour garder le texte par défaut, indiqué en gris. <code>{site}</code> est remplacé par le nom du site.</p>
<form method="post" class="col-lg-7"><?= csrf_field() ?>
  <h5 class="mt-3">Affichage</h5>
  <?php foreach (FOOTER_OPTIONS as $cle => $label): ?>
    <div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="<?= $cle ?>" name="<?= $cle ?>" <?= ($p[$cle] ?? '1') === '1' ? 'checked' : '' ?>><label class="form-check-label" for="<?= $cle ?>"><?= e($label) ?></label></div>
  <?php endforeach; ?>

  <h5 class="mt-4">Textes</h5>
  <?php foreach (FOOTER_TEXTES as $cle => [$label, $defaut]): ?>
    <div class="mb-3"><label class="form-label" for="<?= $cle ?>"><?= e($label) ?></label>
      <?php if (in_array($cle, ['footer_cta_texte', 'footer_description'], true)): ?>
        <textarea id="<?= $cle ?>" name="<?= $cle ?>" rows="2" maxlength="255" class="form-control" placeholder="<?= e($defaut) ?>"><?= e($p[$cle] ?? '') ?></textarea>
      <?php else: ?>
        <input id="<?= $cle ?>" name="<?= $cle ?>" maxlength="255" class="form-control" placeholder="<?= e($defaut) ?>" value="<?= e($p[$cle] ?? '') ?>">
      <?php endif; ?>
    </div>
  <?php endforeach; ?>

  <h5 class="mt-4">Réseaux sociaux</h5>
  <p class="text-muted small">Optionnel : seuls les liens renseignés apparaissent.</p>
  <?php foreach (FOOTER_LIENS as $cle => $label): ?>
    <div class="mb-3"><label class="form-label" for="<?= $cle ?>"><?= e($label) ?></label><input type="url" id="<?= $cle ?>" name="<?= $cle ?>" maxlength="255" class="form-control" placeholder="https://" value="<?= e($p[$cle] ?? '') ?>"></div>
  <?php endforeach; ?>

  <div class="d-flex gap-2">
    <button class="btn btn-dark">Enregistrer</button>
    <a class="btn btn-outline-secondary" href="<?= e(GESTION_BASE_URL) ?>/#top" target="_blank">Voir le résultat</a>
    <button name="reset" value="1" class="btn btn-outline-danger ms-auto" formnovalidate onclick="return confirm('Remettre tout le pied de page par défaut ?')">Rétablir par défaut</button>
  </div>
</form>
<?php footer_html();
