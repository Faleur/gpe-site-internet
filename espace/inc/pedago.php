<?php
/** Fonctions pédagogiques partagées (professeur et étudiant). */

function course_students(int $coursId): array
{
    return all("SELECT u.id, u.prenom, u.nom, u.postnom, u.matricule, u.email, u.telephone, u.parcours_numero FROM inscriptions i
        JOIN utilisateurs u ON u.id = i.apprenant_id WHERE i.cours_id = ? AND i.annee_id = ? AND u.actif = 1 ORDER BY u.nom, u.prenom", [$coursId, annee()['id']]);
}

/** Moyenne pondérée sur 20 des évaluations notées (null si aucune note). */
function student_average(int $coursId, int $uid, ?string $type = null): ?float
{
    $r = one('SELECT SUM(r.note / d.bareme * 20 * d.coefficient) s, SUM(d.coefficient) c FROM remises r
        JOIN devoirs d ON d.id = r.devoir_id WHERE d.cours_id = ? AND r.apprenant_id = ? AND r.note IS NOT NULL' . ($type ? ' AND d.type = ?' : ''), $type ? [$coursId, $uid, $type] : [$coursId, $uid]);
    return ($r && (float)$r['c'] > 0) ? round((float)$r['s'] / (float)$r['c'], 2) : null;
}

function fnum($n): string
{
    if ($n === null || $n === '') return '';
    $s = number_format((float)$n, 2, ',', ' ');
    if (substr($s, -3) === ',00') return substr($s, 0, -3);
    return substr($s, -1) === '0' ? substr($s, 0, -1) : $s;
}

function mois(int $ts): string
{
    return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][(int)date('n', $ts) - 1];
}

/** Nombre pour un champ <input type="number"> (point décimal). */
function fnum_in($n): string
{
    return rtrim(rtrim(number_format((float)$n, 2, '.', ''), '0'), '.');
}
