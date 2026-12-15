<?php
/** Documents à imprimer : bulletin, grille et PV, feuille de cotes, récépissé, fiche de validation, liste d'affectation. */
require __DIR__ . '/inc/bootstrap.php';
require __DIR__ . '/inc/layout.php';
require __DIR__ . '/inc/pedago.php';
require __DIR__ . '/inc/academique.php';
require __DIR__ . '/inc/memoires.php';

$me = require_login(['admin', 'formateur', 'apprenant']);
$id = (int)input('id');
switch (input('doc')) {
    case 'bulletin': doc_bulletin($me, (int)input('jury'), (int)input('etudiant')); break;
    case 'pv': doc_pv($me, $id); break;
    case 'feuille': doc_feuille($me, $id); break;
    case 'recepisse': case 'validation': doc_sujet($me, $id, (string)input('doc')); break;
    case 'affectation': doc_affectation($me); break;
    default: refuse();
}

function refuse(): void
{
    flash('Document introuvable ou réservé.', 'err');
    redirect(ROLE_HOME[user()['role']]);
}
function doc_start(string $title, bool $wide = false): void
{
    ?><!DOCTYPE html>
<html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · GPE Kinshasa</title>
<link rel="icon" type="image/png" href="../assets/img/logo-gpe.png"><link href="../assets/vendor/fonts/lexend.css" rel="stylesheet"><link rel="stylesheet" href="assets/print.css?v=3">
<?php if ($wide): ?><style>@page { size: A4 landscape; }</style><?php endif; ?></head>
<body class="<?= $wide ? 'wide' : '' ?>">
<div class="bar"><button type="button" onclick="history.length > 1 ? history.back() : window.close()">Retour</button><button type="button" class="dark" onclick="window.print()">Imprimer ou enregistrer en PDF</button></div>
<main class="page">
<header class="head"><img src="../assets/img/logo-unikin.png" alt=""><div><strong>Université de Kinshasa</strong><span>Faculté des Sciences économiques et de gestion</span><span>Programme de Formation en Gestion de la Politique Économique (GPE)</span></div><img src="../assets/img/logo-gpe.png" alt=""></header>
<h1><?= e($title) ?></h1>
<?php
}
function doc_end(): void
{
    echo '<footer>Document édité le ' . date('d/m/Y') . ' depuis l\'Espace GPE.</footer></main></body></html>';
}
function infos(array $rows): void
{
    echo '<dl class="infos">';
    foreach ($rows as $k => $v) echo '<dt>' . e($k) . '</dt><dd>' . ($v === null || $v === '' ? '—' : nl2br(e($v))) . '</dd>';
    echo '</dl>';
}
function signatures(array $s): void
{
    echo '<div class="sign">';
    foreach ($s as $role => $nom) echo '<div><span>' . e($role) . '</span><strong>' . e($nom ?: '') . '</strong></div>';
    echo '</div>';
}
function n2($v): string
{
    return $v === null ? 'ND' : fnum($v);
}

function doc_bulletin(array $me, int $juryId, int $uid): void
{
    $j = jury_row($juryId);
    if (!$j) refuse();
    $own = $me['role'] === 'apprenant' && (int)$me['id'] === $uid && $j['statut'] === 'clos' && (int)$j['publie'] === 1;
    if (!$own && !jury_member($j, $me)) refuse();
    $s = session_row((int)$j['session_id']);
    $r = array_values(array_filter(jury_results($j, $s), fn($x) => (int)$x['etudiant']['id'] === $uid))[0] ?? null;
    if (!$r) refuse();
    $jury = $r['jury'] ?? ['president' => $j['president'], 'secretaire' => $j['secretaire'], 'membre' => $j['membre']];
    $et = $r['etudiant'];
    doc_start('Bulletin de notes');
    if ($j['statut'] !== 'clos') echo '<p class="draft">Document provisoire : la délibération n\'est pas close.</p>';
    infos(['Nom et prénom' => $et['nom'], 'Matricule' => $et['matricule'], 'Promotion' => ['S1' => 'Master 1', 'S2' => 'Master 1'][$s['semestre']] ?? 'Master 2', 'Parcours' => $et['parcours'] ? 'P' . $et['parcours'] . ' · ' . (parcours_list()[(int)$et['parcours']] ?? '') : 'Socle commun', 'Session' => SEMESTRES[$s['semestre']] . ', ' . mb_strtolower(TYPES_SESSION[$s['type']]), 'Année académique' => $s['annee']]);
    echo '<table><thead><tr><th>Code</th><th>Unités d\'enseignement et cours</th><th>Note /20</th><th>Crédits</th><th>Note pondérée</th><th>Décision</th></tr></thead><tbody>';
    foreach ($r['ues'] as $ue) {
        $solo = count($ue['ecs']) === 1 && $ue['ecs'][0]['code'] === $ue['code'];
        if (!$solo) foreach ($ue['ecs'] as $ec) echo '<tr><td>' . e($ec['code']) . '</td><td>' . e($ec['titre']) . '</td><td class="c">' . n2($ec['note']) . '</td><td class="c">' . (int)$ec['credits'] . '</td><td class="c"></td><td class="c">' . ($ec['acquis'] ? '' : 'À repasser') . '</td></tr>';
        echo '<tr class="ue"><td>' . e($ue['code']) . '</td><td>' . e($ue['titre']) . '</td><td class="c">' . ($solo ? n2($ue['ecs'][0]['note']) : fnum($ue['moyenne'])) . '</td><td class="c">' . (int)$ue['acquis'] . '/' . (int)$ue['credits'] . '</td><td class="c">' . fnum($ue['pondere']) . '/' . ($ue['credits'] * 20) . '</td><td class="c">' . e($ue['decision']) . '</td></tr>';
    }
    echo '</tbody></table><table class="sum"><tbody>'
        . '<tr><th>Moyenne du semestre</th><td>' . fnum($r['moyenne']) . ' / 20</td></tr><tr><th>Total pondéré</th><td>' . fnum($r['pondere']) . ' / ' . ($r['credits_total'] * 20) . '</td></tr>'
        . '<tr><th>Pourcentage</th><td>' . fnum($r['pourcentage']) . ' %</td></tr><tr><th>Crédits capitalisés</th><td>' . (int)$r['credits'] . ' / ' . (int)$r['credits_total'] . '</td></tr>'
        . '<tr class="ue"><th>Décision du jury</th><td>' . ($r['decision'] === 'V' ? 'Semestre validé (V)' : 'Semestre non validé (NV)') . '</td></tr></tbody></table>';
    echo '<p class="nb">V : validé. NV : non validé. ND : note non déposée, comptée pour 0. Une UE est validée par compensation si sa moyenne atteint 10/20 et si aucun de ses cours n\'est en dessous de ' . fnum(seuil()) . '/20.</p>';
    signatures(['Secrétaire du jury' => $jury['secretaire'], 'Membre du jury' => $jury['membre'], 'Président du jury' => $jury['president']]);
    doc_end();
}

function doc_pv(array $me, int $id): void
{
    $j = jury_row($id);
    if (!$j || !jury_member($j, $me)) refuse();
    $s = session_row((int)$j['session_id']);
    $res = jury_results($j, $s);
    $cols = [];
    foreach ($res as $r) foreach ($r['ues'] as $ue) foreach ($ue['ecs'] as $ec) $cols[$ec['code']] = [$ec['titre'], (int)$ec['credits']];
    ksort($cols);
    doc_start('Grille et procès-verbal de délibération', true);
    if ($j['statut'] !== 'clos') echo '<p class="draft">Document provisoire : la délibération n\'est pas close.</p>';
    infos(['Session' => session_label($s), 'Jury' => jury_label($j), 'Close le' => $j['clos_le'] ? fdate($j['clos_le'], true) : 'Non close']);
    echo '<table class="grid"><thead><tr><th>N°</th><th>Étudiant</th>';
    foreach ($cols as $c => [$t, $cr]) echo '<th class="c">' . e($c) . '<small>' . $cr . ' cr.</small></th>';
    echo '<th class="c">Moy.</th><th class="c">%</th><th class="c">Crédits</th><th class="c">Déc.</th></tr></thead><tbody>';
    foreach ($res as $i => $r) {
        $n = [];
        foreach ($r['ues'] as $ue) foreach ($ue['ecs'] as $ec) $n[$ec['code']] = $ec;
        echo '<tr><td class="c">' . ($i + 1) . '</td><td>' . e($r['etudiant']['nom']) . '</td>';
        foreach ($cols as $c => $x) echo '<td class="c' . (isset($n[$c]) && !$n[$c]['acquis'] ? ' low' : '') . '">' . (isset($n[$c]) ? n2($n[$c]['note']) : '') . '</td>';
        echo '<td class="c">' . fnum($r['moyenne']) . '</td><td class="c">' . fnum($r['pourcentage']) . '</td><td class="c">' . (int)$r['credits'] . '/' . (int)$r['credits_total'] . '</td><td class="c"><b>' . e($r['decision']) . '</b></td></tr>';
    }
    $v = count(array_filter($res, fn($r) => $r['decision'] === 'V'));
    echo '</tbody></table><p>Étudiants délibérés : ' . count($res) . '. Semestre validé : ' . $v . '. Non validé : ' . (count($res) - $v) . '.</p><p class="nb">';
    foreach ($cols as $c => [$t]) echo e($c) . ' : ' . e($t) . '. ';
    echo 'Les cours à repasser sont en gras.</p>';
    signatures(['Secrétaire du jury' => $j['secretaire'], 'Membre du jury' => $j['membre'], 'Président du jury' => $j['president']]);
    doc_end();
}

function doc_feuille(array $me, int $id): void
{
    $f = sheet_row($id);
    if (!$f || ($me['role'] !== 'admin' && !($me['role'] === 'formateur' && (int)$f['formateur_id'] === (int)$me['id']))) refuse();
    $s = session_row((int)$f['session_id']);
    $k = array_column(all('SELECT * FROM cotes WHERE feuille_id = ?', [$id]), null, 'etudiant_id');
    doc_start('Feuille de cotes');
    if ($f['statut'] !== 'soumise') echo '<p class="draft">Brouillon : cotes non soumises au jury.</p>';
    infos(['Cours' => $f['code'] . ' · ' . $f['titre'], 'Professeur' => fullname($f), 'Session' => session_label($s), 'Pondération' => "TP {$f['poids_tp']} %, TD {$f['poids_td']} %, examen {$f['poids_examen']} %"]);
    echo '<table><thead><tr><th>N°</th><th>Matricule</th><th>Étudiant</th><th class="c">TP</th><th class="c">TD</th><th class="c">Examen</th><th class="c">Cote /20</th></tr></thead><tbody>';
    foreach (sheet_students($s, (int)$f['cours_id']) as $i => $u) { $c = $k[$u['id']] ?? []; echo '<tr><td class="c">' . ($i + 1) . '</td><td>' . e($u['matricule']) . '</td><td>' . e(official_name($u)) . '</td><td class="c">' . fnum($c['tp'] ?? null) . '</td><td class="c">' . fnum($c['td'] ?? null) . '</td><td class="c">' . fnum($c['examen'] ?? null) . '</td><td class="c"><b>' . n2($c['total'] ?? null) . '</b></td></tr>'; }
    echo '</tbody></table>';
    signatures(['Le professeur' => fullname($f)]);
    doc_end();
}

function doc_sujet(array $me, int $id, string $doc): void
{
    $s = sujet($id);
    if (!$s || !sujet_visible($s, $me) || $s['statut'] === 'brouillon' || ($doc === 'validation' && !$s['valide_le'])) refuse();
    $base = ['Étudiant' => official_name($s), 'Matricule' => $s['matricule'], 'Parcours' => $s['parcours_numero'] ? 'P' . $s['parcours_numero'] . ' · ' . (parcours_list()[(int)$s['parcours_numero']] ?? '') : '', 'Année académique' => $s['annee'], 'Numéro de dépôt' => $s['numero']];
    if ($doc === 'recepisse') {
        doc_start('Récépissé de dépôt d\'un sujet de mémoire');
        infos($base + ['Code du récépissé' => $s['recepisse'], 'Sujet déposé' => $s['intitule'], 'Laboratoire' => $s['laboratoire'], 'Problématique' => $s['problematique'], 'Déposé le' => fdate($s['soumis_le'], true)]);
        signatures(['L\'étudiant' => official_name($s), 'Le secrétariat du GPE' => '']);
    } else {
        doc_start('Fiche de validation du sujet de mémoire');
        infos($base + ['Sujet déposé' => $s['intitule'], 'Décision' => $s['intitule_definitif'] !== $s['intitule'] ? 'Validé avec modification' : 'Validé sans modification', 'Intitulé définitif' => sujet_titre($s), 'Directeur' => $s['directeur'], 'Encadreur' => $s['encadreur'], 'Observations' => $s['observations'], 'Validé le' => fdate($s['valide_le'], true)]);
        signatures(['L\'étudiant' => official_name($s), 'Le directeur du mémoire' => $s['directeur'], 'Le Directeur du GPE' => param('directeur_gpe')]);
    }
    doc_end();
}

function doc_affectation(array $me): void
{
    if ($me['role'] !== 'admin') refuse();
    $rows = all(SUJET_SELECT . " WHERE s.annee_id = ? AND s.statut <> 'brouillon' AND s.directeur_id IS NOT NULL ORDER BY u.nom, u.postnom, u.prenom", [annee()['id']]);
    $def = $rows && !array_filter($rows, fn($s) => $s['statut'] !== 'definitif');
    doc_start($def ? 'Liste définitive des sujets de mémoire' : 'Liste d\'affectation des directeurs de mémoire', true);
    infos(['Année académique' => annee()['libelle'], 'Sujets' => (string)count($rows)]);
    echo '<table><thead><tr><th>N°</th><th>Matricule</th><th>Étudiant</th><th>Parcours</th><th>Sujet</th><th>Directeur</th></tr></thead><tbody>';
    foreach ($rows as $i => $s) echo '<tr><td class="c">' . ($i + 1) . '</td><td>' . e($s['matricule']) . '</td><td>' . e(official_name($s)) . '</td><td class="c">' . ($s['parcours_numero'] ? 'P' . (int)$s['parcours_numero'] : '') . '</td><td>' . e(sujet_titre($s)) . '</td><td>' . e($s['directeur']) . '</td></tr>';
    echo '</tbody></table>';
    signatures(['Le Directeur du GPE' => param('directeur_gpe')]);
    doc_end();
}
