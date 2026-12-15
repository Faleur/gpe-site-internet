<?php
/** Sujets de mémoire : règles communes (reprises du projet « gestion-sujets-unikin », adaptées au Master du GPE). */
const STATUTS_SUJET = [
    'brouillon' => ['Brouillon', 'mute'], 'soumis' => ['Soumis', 'wait'], 'affecte' => ['Directeur affecté', 'info'],
    'valide' => ['Validé', 'ok'], 'modifie' => ['Validé avec modification', 'ok'], 'recours' => ['Recours en cours', 'ko'], 'definitif' => ['Définitif', 'dark'],
];
const MOTIFS_RECOURS = ['absent' => 'Directeur absent', 'injoignable' => 'Directeur injoignable', 'refus' => 'Refus du directeur', 'autre' => 'Autre motif'];
const STATUTS_RECOURS = ['attente' => ['En attente', 'wait'], 'accepte' => ['Accepté', 'ok'], 'rejete' => ['Rejeté', 'ko']];

function etapes(): array
{
    return all('SELECT * FROM etapes_memoire ORDER BY ordre');
}
/** Une étape est ouverte si l'administration l'a activée et si la date du jour est dans ses bornes. */
function etape_ouverte(string $code): bool
{
    $e = one('SELECT * FROM etapes_memoire WHERE code = ?', [$code]);
    return $e && etape_active($e);
}
function etape_active(array $e): bool
{
    $t = date('Y-m-d');
    return (int)$e['ouverte'] === 1 && (!$e['date_debut'] || $t >= $e['date_debut']) && (!$e['date_fin'] || $t <= $e['date_fin']);
}

const SUJET_SELECT = "SELECT s.*, a.libelle annee, u.nom, u.postnom, u.prenom, u.matricule, u.email, u.telephone, u.parcours_numero,
    CONCAT_WS(' ', NULLIF(d.grade, ''), d.prenom, d.nom) directeur, d.email directeur_email, l.nom_fr laboratoire
    FROM sujets s JOIN annees a ON a.id = s.annee_id JOIN utilisateurs u ON u.id = s.etudiant_id
    LEFT JOIN utilisateurs d ON d.id = s.directeur_id LEFT JOIN laboratoires l ON l.id = s.laboratoire_id";

function sujet(int $id): ?array
{
    return one(SUJET_SELECT . ' WHERE s.id = ?', [$id]);
}
function sujet_titre(array $s): string
{
    return $s['intitule_definitif'] ?: $s['intitule'];
}
/** Administration, étudiant auteur ou directeur affecté. */
function sujet_visible(array $s, array $me): bool
{
    return $me['role'] === 'admin' || ($me['role'] === 'apprenant' && (int)$s['etudiant_id'] === (int)$me['id']) || ($me['role'] === 'formateur' && (int)$s['directeur_id'] === (int)$me['id']);
}
function sujet_recours(int $id): array
{
    return all("SELECT r.*, CONCAT_WS(' ', d.grade, d.prenom, d.nom) actuel, CONCAT_WS(' ', n.grade, n.prenom, n.nom) nouveau FROM sujets_recours r
        LEFT JOIN utilisateurs d ON d.id = r.directeur_actuel_id LEFT JOIN utilisateurs n ON n.id = r.nouveau_directeur_id WHERE r.sujet_id = ? ORDER BY r.id DESC", [$id]);
}
function sujet_creer(int $uid, array $d, string $statut, string $origine): int
{
    $y = substr(annee()['libelle'], 0, 4);
    q('INSERT INTO sujets (annee_id, etudiant_id, recepisse, intitule, laboratoire_id, problematique, directeur_souhaite, statut, origine, soumis_le) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [annee()['id'], $uid, 'REC-GPE-' . strtoupper(bin2hex(random_bytes(4))), $d['intitule'], $d['laboratoire_id'], $d['problematique'], $d['directeur_souhaite'], $statut, $origine, $statut === 'brouillon' ? null : date('Y-m-d H:i:s')]);
    $id = (int)db()->lastInsertId();
    q('UPDATE sujets SET numero = ? WHERE id = ?', ["MEM-{$y}-" . str_pad((string)$id, 4, '0', STR_PAD_LEFT), $id]);
    return $id;
}
/** Lit et contrôle le formulaire de dépôt. */
function sujet_saisie(array &$errors): array
{
    $d = ['intitule' => preg_replace('/\s+/u', ' ', (string)input('intitule')), 'laboratoire_id' => (int)input('laboratoire_id') ?: null, 'problematique' => input('problematique'), 'directeur_souhaite' => input('directeur_souhaite') ?: null];
    if (mb_strlen($d['intitule']) < 10) $errors[] = 'L\'intitulé du sujet est trop court.';
    if (mb_strlen($d['intitule']) > 500) $errors[] = 'L\'intitulé du sujet est trop long (500 caractères au maximum).';
    if (!$d['laboratoire_id'] || !val('SELECT id FROM laboratoires WHERE id = ?', [$d['laboratoire_id']])) $errors[] = 'Choisissez le laboratoire de rattachement.';
    if (mb_strlen($d['problematique']) < 30) $errors[] = 'Présentez la problématique en quelques phrases.';
    return $d;
}
/** Sujets dont l'intitulé ressemble à celui donné : [pourcentage, sujet]. */
function sujets_proches(string $titre, int $sauf = 0): array
{
    $vides = array_flip(['le', 'la', 'les', 'de', 'des', 'du', 'un', 'une', 'et', 'en', 'au', 'aux', 'dans', 'sur', 'par', 'pour', 'cas', 'rdc', 'a', 'l', 'd', 'analyse', 'etude', 'impact', 'republique', 'democratique', 'congo']);
    $mots = function (string $t) use ($vides): array {
        $t = strtr(mb_strtolower($t), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ù' => 'u', 'ç' => 'c', 'œ' => 'oe']);
        return array_keys(array_diff_key(array_flip(array_filter(preg_split('/[^a-z0-9]+/', $t), 'strlen')), $vides));
    };
    $m = $mots($titre);
    $out = [];
    foreach (all(SUJET_SELECT . " WHERE s.id <> ? AND s.statut <> 'brouillon'", [$sauf]) as $s) {
        $n = $mots(sujet_titre($s));
        $union = count(array_unique(array_merge($m, $n)));
        $pc = $union ? (int)round(count(array_intersect($m, $n)) / $union * 100) : 0;
        if ($pc >= 50) $out[] = [$pc, $s];
    }
    usort($out, fn($a, $b) => $b[0] <=> $a[0]);
    return array_slice($out, 0, 5);
}
function labos_options(): array
{
    $o = ['' => '— Choisir —'];
    foreach (all('SELECT id, numero, nom_fr FROM laboratoires ORDER BY numero') as $l) $o[$l['id']] = 'L' . $l['numero'] . ' · ' . $l['nom_fr'];
    return $o;
}
