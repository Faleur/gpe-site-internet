<?php
/** Création et mise à jour des tables. La version est gardée en base (table parametres). */
const SCHEMA_VERSION = 4;

function migrate(PDO $pdo): void
{
    try {
        if ((int)$pdo->query("SELECT valeur FROM parametres WHERE cle = 'schema'")->fetchColumn() >= SCHEMA_VERSION) return;
    } catch (PDOException $e) { /* première installation */ }

    $has = fn(string $t): bool => (bool)$pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = " . $pdo->quote($t))->fetchColumn();
    $sqlDir = dirname(__DIR__, 2) . '/sql/';

    // Base vierge chez un hébergeur : on crée d'abord les tables du site.
    // Le fichier contient des DROP TABLE : il n'est joué que si aucune table du site n'existe.
    if (!$has('candidatures') && !$has('parcours') && !$has('contacts')) {
        $sql = (string)file_get_contents($sqlDir . 'gpe_data.sql');
        $sql = preg_replace('/^\s*(CREATE DATABASE|USE)\b[^;]*;/mi', '', $sql);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, true); // nécessaire pour jouer plusieurs requêtes d'un coup
        $st = $pdo->query($sql);
        while ($st->nextRowset());
        $st->closeCursor();
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    }
    foreach (['gpe_espace.sql', 'gpe_academique.sql', 'gpe_boutique.sql'] as $f) {
        $sql = preg_replace('/^--.*$/m', '', (string)file_get_contents($sqlDir . $f));
        foreach (array_filter(array_map('trim', preg_split('/;\s*$/m', $sql))) as $stmt) $pdo->exec($stmt);
    }

    $cols = [
        'utilisateurs' => [
            'postnom' => "VARCHAR(100) DEFAULT NULL AFTER nom",
            'matricule' => "VARCHAR(40) DEFAULT NULL UNIQUE",
            'niveau' => "ENUM('M1','M2') DEFAULT NULL",
            'annee_id' => "INT DEFAULT NULL",
            'grade' => "VARCHAR(80) DEFAULT NULL",
            'specialite' => "VARCHAR(255) DEFAULT NULL",
            'doit_changer_mdp' => "TINYINT(1) NOT NULL DEFAULT 0",
        ],
        'cours' => ['ue_id' => 'INT DEFAULT NULL'],
        'inscriptions' => ['annee_id' => 'INT NOT NULL DEFAULT 0'],
        'newsletter' => ['jeton' => 'VARCHAR(40) DEFAULT NULL'],
    ];
    foreach ($cols as $t => $defs) {
        $have = $pdo->query("SHOW COLUMNS FROM `{$t}`")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($defs as $c => $d) if (!in_array($c, $have, true)) $pdo->exec("ALTER TABLE `{$t}` ADD COLUMN `{$c}` {$d}");
    }

    if (!(int)$pdo->query('SELECT COUNT(*) FROM annees')->fetchColumn()) {
        $y = (int)date('n') >= 9 ? (int)date('Y') : (int)date('Y') - 1;
        $st = $pdo->prepare('INSERT INTO annees (libelle, date_debut, date_fin, courante) VALUES (?, ?, ?, ?)');
        $st->execute(["{$y}-" . ($y + 1), "{$y}-10-01", ($y + 1) . '-09-30', 1]);
        $st->execute([($y + 1) . '-' . ($y + 2), ($y + 1) . '-10-01', ($y + 2) . '-09-30', 0]);
    }
    // Les inscriptions aux cours sont désormais annuelles
    $cur = (int)$pdo->query('SELECT id FROM annees WHERE courante = 1 LIMIT 1')->fetchColumn();
    $pdo->exec("UPDATE inscriptions SET annee_id = {$cur} WHERE annee_id = 0");
    $idx = $pdo->query('SHOW INDEX FROM inscriptions')->fetchAll(PDO::FETCH_ASSOC);
    $names = array_column($idx, 'Key_name');
    if (!in_array('uq_insc_annee', $names, true)) $pdo->exec('ALTER TABLE inscriptions ADD UNIQUE KEY uq_insc_annee (cours_id, apprenant_id, annee_id)');
    if (in_array('uq_inscription', $names, true)) $pdo->exec('ALTER TABLE inscriptions DROP INDEX uq_inscription');
    $pdo->exec("UPDATE utilisateurs SET annee_id = COALESCE(annee_id, {$cur}), niveau = COALESCE(niveau, 'M1'),
        matricule = COALESCE(matricule, CONCAT('GPE-', (SELECT LEFT(libelle, 4) FROM annees WHERE id = {$cur}), '-', LPAD(id, 4, '0'))) WHERE role = 'apprenant'");

    $st = $pdo->prepare('INSERT IGNORE INTO parametres (cle, valeur) VALUES (?, ?)');
    $st->execute(['boutique_init', '1']);
    if ($st->rowCount()) seed_boutique($pdo); // une seule fois : un cours supprimé ne revient pas
    foreach ([
        'poids_tp' => '25', 'poids_td' => '25', 'poids_examen' => '50',
        'seuil_rachat' => '8', 'directeur_gpe' => 'Professeur André BONA KABAMBA',
        'email_expediteur' => 'secretariat@gpekinshasa.cd', 'url_site' => 'https://gpekinshasa.cd',
        'paiement_prestataire' => 'simulation', 'paiement_mode' => 'test', 'taux_cdf' => '', 'lien_application' => '',
    ] as $k => $v) $st->execute([$k, $v]);
    $pdo->exec("INSERT INTO parametres (cle, valeur) VALUES ('schema', '" . SCHEMA_VERSION . "') ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)");
}


/** Première mise en place du catalogue, à partir des certificats exécutifs déjà en base. */
function seed_boutique(PDO $pdo): void
{
    $cours = require __DIR__ . '/boutique_exemples.php';
    $add = $pdo->prepare('INSERT IGNORE INTO cours_ligne (slug, titre, resume, description, objectifs, categorie, niveau, duree, prix, prix_exemple, image, certificat, mots_cles) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, 1, ?)');
    $lec = $pdo->prepare('INSERT INTO lecons (cours_id, module, titre, ordre) VALUES (?, ?, ?, ?)');
    foreach ($pdo->query('SELECT titre_fr, duree, description_fr FROM certificats ORDER BY id')->fetchAll(PDO::FETCH_ASSOC) as $c) {
        if (!isset($cours[$c['titre_fr']])) continue;
        [$slug, $cat, $niv, $prix, $img, $points] = $cours[$c['titre_fr']];
        $add->execute([$slug, $c['titre_fr'], mb_substr($c['description_fr'], 0, 400), $c['description_fr'], implode("\n", $points), $cat, $niv, $c['duree'], $prix, "assets/img/freepik/{$img}.jpg", implode(', ', $points)]);
        if (!$add->rowCount()) continue;
        $id = (int)$pdo->lastInsertId();
        foreach ($points as $i => $p) $lec->execute([$id, 'Module ' . ($i + 1), $p, $i + 1]);
    }
}
