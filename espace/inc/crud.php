<?php
/**
 * Moteur CRUD générique du back-office : liste, recherche, filtres,
 * tri, pagination, fiche, création, modification, suppression, export CSV.
 */

const PER_PAGE = 25;

function crud_col(array $cfg, string $col): string
{
    // Qualifie la colonne quand la requête contient une jointure
    return (!empty($cfg['from']) && strpos($col, '.') === false && isset($cfg['fields'][$col]))
        ? $cfg['table'] . '.' . $col : $col;
}

function crud_query(array $cfg, bool $paged = true): array
{
    $where = empty($cfg['where']) ? [] : [$cfg['where']];
    $args = [];
    $s = input('q');
    if ($s !== '' && !empty($cfg['search'])) {
        $or = [];
        foreach ($cfg['search'] as $c) { $or[] = crud_col($cfg, $c) . ' LIKE ?'; $args[] = '%' . $s . '%'; }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    foreach ($cfg['filters'] ?? [] as $col => $opts) {
        $v = input('f_' . $col);
        if ($v === '' || $v === null) continue;
        $where[] = crud_col($cfg, $col) . ' = ?';
        $args[] = $v;
    }
    $from = $cfg['from'] ?? $cfg['table'];
    $select = $cfg['select'] ?? '*';
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int)val("SELECT COUNT(*) FROM {$from}{$w}", $args);

    $order = $cfg['order'] ?? 'id DESC';
    $sort = input('sort');
    if ($sort !== '' && isset($cfg['list'][$sort])) {
        $order = crud_col($cfg, $sort) . (input('dir') === 'desc' ? ' DESC' : ' ASC');
    }
    $sql = "SELECT {$select} FROM {$from}{$w} ORDER BY {$order}";
    $page = max(1, (int)input('page', 1));
    if ($paged) $sql .= ' LIMIT ' . PER_PAGE . ' OFFSET ' . (($page - 1) * PER_PAGE);
    return [all($sql, $args), $total, $page];
}

function crud_fmt(array $cfg, string $col, array $row, bool $plain = false): string
{
    $v = $row[$col] ?? null;
    $f = $cfg['fmt'][$col] ?? null;
    if ($f === 'dossier') return $plain ? 'GPE-2027-' . str_pad((string)$v, 4, '0', STR_PAD_LEFT) : '<code>GPE-2027-' . str_pad((string)$v, 4, '0', STR_PAD_LEFT) . '</code>';
    if ($f === 'date') return fdate($v);
    if ($f === 'datetime') return fdate($v, true);
    if ($f === 'bool') return $plain ? ((int)$v ? 'Oui' : 'Non') : ((int)$v ? '<i class="fa fa-circle-check yes"></i>' : '<i class="fa fa-circle-minus no"></i>');
    if ($f === 'prix') return $plain ? (string)$v : '<span class="nowrap">' . e(prix($v)) . '</span>';
    if ($f === 'parcours') return $v ? ($plain ? 'P' . $v : '<span class="tag">P' . (int)$v . '</span>') : '—';
    if ($f === 'niveau') return $v ? ($plain ? $v : e(['M1' => 'Master 1', 'M2' => 'Master 2'][$v] ?? $v)) : '—';
    if ($f === 'badge') return $plain ? (string)$v : badge((string)$v);
    if (($cfg['fields'][$col][1] ?? '') === 'select' && is_array($cfg['fields'][$col][2] ?? null)) {
        $opts = $cfg['fields'][$col][2];
        if (array_keys($opts) !== range(0, count($opts) - 1) && isset($opts[$v])) $v = $opts[$v];
    }
    $v = (string)($v ?? '');
    if ($plain) return $v;
    return $v === '' ? '<span class="muted">—</span>' : e(mb_strimwidth($v, 0, 70, '…'));
}

function crud_url(string $m, array $extra = []): string
{
    $keep = [];
    foreach ($_GET as $k => $v) if ($k === 'q' || $k === 'sort' || $k === 'dir' || $k === 'page' || strpos($k, 'f_') === 0) $keep[$k] = $v;
    return 'admin.php?' . http_build_query(array_merge(['m' => $m], $keep, $extra));
}

function opt_list(array $opts): array
{
    // Accepte une liste simple ou un tableau associatif valeur => libellé
    if (array_keys($opts) === range(0, count($opts) - 1)) return array_combine($opts, $opts);
    return $opts;
}

/* ---------------- Liste ---------------- */
function crud_list(string $m, array $cfg): void
{
    [$rows, $total, $page] = crud_query($cfg);
    $pages = max(1, (int)ceil($total / PER_PAGE));
    $actions = ($cfg['tools'] ?? '') . btn(crud_url($m, ['a' => 'export']), 'Exporter CSV', 'fa-file-csv', 'btn btn-line');
    if ($cfg['create'] ?? true) $actions .= btn("admin.php?m={$m}&a=new", 'Ajouter', 'fa-plus', 'btn btn-dark');
    layout_start($cfg['title'], $cfg['nav'] ?? $m, e($cfg['intro'] ?? ''), $actions);
    $canEdit = $cfg['edit'] ?? true; $canDel = $cfg['delete'] ?? true;
    ?>
    <form class="toolbar" method="get">
      <input type="hidden" name="m" value="<?= e($m) ?>">
      <label class="search"><i class="fa fa-magnifying-glass"></i><input type="search" name="q" value="<?= e(input('q')) ?>" placeholder="Rechercher…" aria-label="Rechercher"></label>
      <?php foreach ($cfg['filters'] ?? [] as $col => $opts): $label = $cfg['fields'][$col][0] ?? $cfg['list'][$col] ?? $col; ?>
        <select name="f_<?= e($col) ?>" aria-label="<?= e($label) ?>" onchange="this.form.submit()">
          <option value=""><?= e($label) ?></option>
          <?php foreach (opt_list($opts) as $k => $lab): if ($k === '') continue; ?>
            <option value="<?= e($k) ?>" <?= (string)input('f_' . $col) === (string)$k ? 'selected' : '' ?>><?= e($lab) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endforeach; ?>
      <button class="btn btn-line" type="submit">Filtrer</button>
      <?php if (input('q') !== '' || array_filter(array_map(fn($c) => input('f_' . $c), array_keys($cfg['filters'] ?? [])))): ?>
        <a class="link" href="admin.php?m=<?= e($m) ?>">Réinitialiser</a>
      <?php endif; ?>
      <span class="count"><?= $total ?> résultat<?= $total > 1 ? 's' : '' ?></span>
    </form>
    <?php if (!$rows): echo '<section class="panel">' . empty_state($cfg['vide'] ?? 'Rien à afficher pour ces critères.') . '</section>'; else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr>
          <?php foreach ($cfg['list'] as $col => $label):
              $dir = (input('sort') === $col && input('dir') !== 'desc') ? 'desc' : 'asc'; ?>
            <th><a href="<?= e(crud_url($m, ['sort' => $col, 'dir' => $dir, 'page' => 1])) ?>"><?= e($label) ?><?php if (input('sort') === $col): ?> <i class="fa fa-sort-<?= input('dir') === 'desc' ? 'down' : 'up' ?>"></i><?php endif; ?></a></th>
          <?php endforeach; ?>
          <th class="right">Actions</th>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
          <tr data-href="admin.php?m=<?= e($m) ?>&a=view&id=<?= (int)$r['id'] ?>">
            <?php foreach ($cfg['list'] as $col => $label): ?><td data-label="<?= e($label) ?>"><?= crud_fmt($cfg, $col, $r) ?></td><?php endforeach; ?>
            <td class="right nowrap">
              <a class="icon-btn" title="Voir" href="admin.php?m=<?= e($m) ?>&a=view&id=<?= (int)$r['id'] ?>"><i class="fa fa-eye"></i></a>
              <?php if ($canEdit): ?><a class="icon-btn" title="Modifier" href="admin.php?m=<?= e($m) ?>&a=edit&id=<?= (int)$r['id'] ?>"><i class="fa fa-pen"></i></a><?php endif; if ($canDel): ?>
              <form method="post" action="admin.php?m=<?= e($m) ?>&a=delete&id=<?= (int)$r['id'] ?>" class="inline" data-confirm="Supprimer définitivement <?= e($cfg['one']) ?> ?" data-ok="Supprimer">
                <?= csrf_field() ?><button class="icon-btn danger" title="Supprimer"><i class="fa fa-trash"></i></button>
              </form><?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php if ($pages > 1): ?>
      <nav class="pager">
        <?php for ($p = 1; $p <= $pages; $p++): ?>
          <a class="<?= $p === $page ? 'on' : '' ?>" href="<?= e(crud_url($m, ['page' => $p])) ?>"><?= $p ?></a>
        <?php endfor; ?>
      </nav>
    <?php endif; endif;
    layout_end();
}

/* ---------------- Fiche ---------------- */
function crud_row(array $cfg, int $id): array
{
    $from = $cfg['from'] ?? $cfg['table'];
    $select = $cfg['select'] ?? '*';
    $row = one("SELECT {$select} FROM {$from} WHERE {$cfg['table']}.id = ?" . (empty($cfg['where']) ? '' : ' AND ' . $cfg['where']), [$id]);
    if (!$row) { flash('Enregistrement introuvable.', 'err'); redirect('admin.php?m=' . input('m')); }
    return $row;
}

function crud_view(string $m, array $cfg, int $id, ?callable $extra = null): void
{
    $row = crud_row($cfg, $id);
    $canEdit = ($cfg['edit'] ?? true) && empty(($cfg['locked'] ?? fn() => false)($row));
    $canDel = $cfg['delete'] ?? true;
    $title = $row['nom_prenom'] ?? (isset($row['prenom']) ? fullname($row) : ($row['titre_fr'] ?? $row['titre'] ?? $row['nom_fr'] ?? $row['question_fr'] ?? $row['intitule'] ?? $row['objet'] ?? $row['libelle'] ?? $row['action'] ?? $row['email'] ?? ('#' . $id)));
    $actions = btn("admin.php?m={$m}", 'Retour', 'fa-arrow-left', 'btn btn-line')
             . ($canEdit ? btn("admin.php?m={$m}&a=edit&id={$id}", 'Modifier', 'fa-pen', 'btn btn-dark') : '');
    layout_start($title, $cfg['nav'] ?? $m, e($cfg['title']), $actions);
    ?>
    <div class="grid-2">
      <section class="panel">
        <?php if (!empty($cfg['quick'])): foreach ($cfg['quick'] as $col => $opts): ?>
          <form method="post" action="admin.php?m=<?= e($m) ?>&a=quick&id=<?= $id ?>" class="quick">
            <?= csrf_field() ?><input type="hidden" name="col" value="<?= e($col) ?>">
            <span class="label">Changer le statut</span>
            <div class="seg">
              <?php foreach ($opts as $o): ?>
                <button name="val" value="<?= e($o) ?>" class="<?= ($row[$col] ?? '') === $o ? 'on' : '' ?>"><?= e($o) ?></button>
              <?php endforeach; ?>
            </div>
          </form>
        <?php endforeach; endif; ?>
        <dl class="dl">
          <?php foreach ($cfg['fields'] as $col => $f): if (in_array($col, $cfg['hide_view'] ?? [], true)) continue; ?>
            <dt><?= e($f[0]) ?></dt>
            <dd><?php
                $v = $row[$col] ?? '';
                if ($f[1] === 'bool') echo (int)$v ? 'Oui' : 'Non';
                elseif ($f[1] === 'email' && $v) echo '<a href="mailto:' . e($v) . '">' . e($v) . '</a>';
                elseif ($f[1] === 'tel' && $v) echo '<a href="tel:' . e($v) . '">' . e($v) . '</a>';
                elseif ($f[1] === 'readonly') echo fdate($v, true);
                elseif (($cfg['fmt'][$col] ?? '') === 'badge') echo badge((string)$v);
                elseif ($f[1] === 'date') echo fdate($v);
                elseif ($f[1] === 'select') echo crud_fmt($cfg, $col, $row);
                elseif ($f[1] === 'textarea' || $f[1] === 'json') echo $v === '' ? '—' : '<div class="pre">' . nl2br(e($v)) . '</div>';
                else echo $v === '' || $v === null ? '—' : e($v);
            ?></dd>
          <?php endforeach; ?>
        </dl>
      </section>
      <div class="stack">
        <?php if ($extra) $extra($row); ?>
        <?php if (!empty($cfg['notes'])) crud_notes($m, $id); ?>
        <?php if ($canDel): ?><section class="panel danger-zone">
          <h3>Supprimer</h3>
          <p class="muted">Cette action est définitive.</p>
          <form method="post" action="admin.php?m=<?= e($m) ?>&a=delete&id=<?= $id ?>" data-confirm="Supprimer définitivement <?= e($cfg['one']) ?> ?" data-ok="Supprimer">
            <?= csrf_field() ?><button class="btn btn-danger"><i class="fa fa-trash"></i><span>Supprimer <?= e($cfg['one']) ?></span></button>
          </form>
        </section><?php endif; ?>
      </div>
    </div>
    <?php
    layout_end();
}

function crud_notes(string $m, int $id): void
{
    $notes = all('SELECT n.*, u.prenom, u.nom FROM notes_internes n LEFT JOIN utilisateurs u ON u.id = n.auteur_id WHERE entite = ? AND entite_id = ? ORDER BY n.created_at DESC', [$m, $id]);
    ?>
    <section class="panel">
      <h3><i class="fa fa-note-sticky"></i> Suivi interne</h3>
      <form method="post" action="admin.php?m=<?= e($m) ?>&a=note&id=<?= $id ?>" class="note-form">
        <?= csrf_field() ?>
        <textarea name="texte" rows="3" required placeholder="Ajouter une note visible des seuls administrateurs…"></textarea>
        <button class="btn btn-dark btn-sm"><i class="fa fa-plus"></i><span>Ajouter la note</span></button>
      </form>
      <?php foreach ($notes as $n): ?>
        <div class="note"><p><?= nl2br(e($n['texte'])) ?></p><small><?= e(fullname($n)) ?> · <?= fdate($n['created_at'], true) ?></small></div>
      <?php endforeach; ?>
    </section>
    <?php
}

/* ---------------- Formulaire ---------------- */
function crud_form(string $m, array $cfg, ?array $row, array $errors = []): void
{
    $id = $row['id'] ?? null;
    $isNew = !$id;
    $title = $isNew ? 'Ajouter ' . preg_replace(["/^la |^l'(?=ann|act|UE)/u", "/^le |^l'/u"], ['une ', 'un '], $cfg['one']) : 'Modifier ' . $cfg['one'];
    $back = $isNew ? "admin.php?m={$m}" : "admin.php?m={$m}&a=view&id={$id}";
    layout_start($title, $cfg['nav'] ?? $m, e($cfg['title']), btn($back, 'Annuler', 'fa-xmark', 'btn btn-line'));
    ?>
    <form method="post" class="panel form" action="admin.php?m=<?= e($m) ?>&a=save<?= $id ? '&id=' . (int)$id : '' ?>" novalidate>
      <?= csrf_field() ?>
      <?php if ($errors): ?><div class="alert alert-err"><i class="fa fa-triangle-exclamation"></i><span><?= implode('<br>', array_map('e', $errors)) ?></span></div><?php endif; ?>
      <div class="fields">
      <?php foreach ($cfg['fields'] as $col => $f):
          [$label, $type] = $f; $req = in_array('req', $f, true); $v = $row[$col] ?? ($isNew ? ($cfg['init'][$col] ?? '') : '');
          if ($type === 'readonly') continue;
          $wide = in_array($type, ['textarea', 'json'], true); ?>
        <div class="field<?= $wide ? ' full' : '' ?>">
          <?php if ($type === 'bool'): ?>
            <label class="check"><input type="checkbox" name="<?= e($col) ?>" value="1" <?= ($isNew && !$errors && in_array($col, ['actif', 'publiee', 'consentement', 'certificat'], true)) || (int)$v ? 'checked' : '' ?>> <span><?= e($label) ?></span></label>
          <?php else: ?>
            <label for="f-<?= e($col) ?>"><?= e($label) ?><?= $req ? ' *' : '' ?></label>
            <?php if ($type === 'select'): ?>
              <select id="f-<?= e($col) ?>" name="<?= e($col) ?>">
                <?php $opts = opt_list($f[2]); if ((string)$v !== '' && !isset($opts[$v])) $opts[$v] = $v; foreach ($opts as $k => $lab): ?><option value="<?= e($k) ?>" <?= (string)$v === (string)$k ? 'selected' : '' ?>><?= e($lab) ?></option><?php endforeach; ?>
              </select>
            <?php elseif ($type === 'textarea' || $type === 'json'): ?>
              <textarea id="f-<?= e($col) ?>" name="<?= e($col) ?>" rows="<?= $type === 'json' ? 6 : 5 ?>" <?= $req ? 'required' : '' ?> <?= $type === 'json' ? 'class="mono"' : '' ?>><?= e($v) ?></textarea>
            <?php elseif ($type === 'password'): ?>
              <input id="f-<?= e($col) ?>" type="password" name="<?= e($col) ?>" autocomplete="new-password" placeholder="<?= $isNew ? 'Laisser vide : un mot de passe provisoire sera créé' : 'Laisser vide pour ne pas changer' ?>">
            <?php else: ?>
              <input id="f-<?= e($col) ?>" type="<?= $type === 'number' ? 'number' : ($type === 'date' ? 'date' : ($type === 'email' ? 'email' : ($type === 'tel' ? 'tel' : 'text'))) ?>" name="<?= e($col) ?>" value="<?= e($type === 'date' && $v ? substr((string)$v, 0, 10) : $v) ?>" <?= $req ? 'required' : '' ?>>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
      </div>
      <div class="form-actions">
        <button class="btn btn-dark"><i class="fa fa-check"></i><span>Enregistrer</span></button>
        <a class="btn btn-line" href="<?= e($back) ?>">Annuler</a>
      </div>
    </form>
    <?php
    layout_end();
}

function crud_collect(array $cfg, ?int $id, array &$errors): array
{
    $old = $id ? one("SELECT * FROM {$cfg['table']} WHERE id = ?", [$id]) : [];
    $data = [];
    foreach ($cfg['fields'] as $col => $f) {
        [$label, $type] = $f;
        if ($type === 'readonly') continue;
        if ($type === 'bool') { $data[$col] = isset($_POST[$col]) ? 1 : 0; continue; }
        $v = trim((string)($_POST[$col] ?? ''));
        if ($type === 'password') {
            if ($v === '') continue;
            if ($err = password_ok($v)) { $errors[] = $err; continue; }
            $data[$col] = password_hash($v, PASSWORD_DEFAULT);
            continue;
        }
        if (in_array('req', $f, true) && $v === '') $errors[] = "{$label} : obligatoire.";
        if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) $errors[] = "{$label} : adresse invalide.";
        if ($type === 'email') $v = strtolower($v);
        if ($type === 'json' && $v !== '' && json_decode($v) === null) $errors[] = "{$label} : JSON invalide.";
        if ($type === 'select' && $v !== '' && !array_key_exists($v, opt_list($f[2])) && $v !== (string)($old[$col] ?? '')) $errors[] = "{$label} : valeur non autorisée.";
        if ($type === 'number' && $v !== '' && !is_numeric($v)) $errors[] = "{$label} : nombre attendu.";
        if ($type === 'date' && $v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) $errors[] = "{$label} : date invalide.";
        if (in_array('unique', $f, true) && $v !== '') {
            $dupe = val("SELECT id FROM {$cfg['table']} WHERE {$col} = ?" . ($id ? ' AND id <> ?' : ''), $id ? [$v, $id] : [$v]);
            if ($dupe) $errors[] = "{$label} : cette valeur est déjà utilisée.";
        }
        $data[$col] = $v === '' && ($type === 'select' || $type === 'number' || $type === 'date' || in_array('unique', $f, true)) ? null : $v;
    }
    return $data;
}

function crud_save(string $m, array $cfg, ?int $id): void
{
    csrf_check();
    $errors = [];
    if ($id) {
        $old = crud_row($cfg, $id);
        if (!empty(($cfg['locked'] ?? fn() => false)($old))) { flash('Cet élément ne peut plus être modifié.', 'err'); redirect("admin.php?m={$m}&a=view&id={$id}"); }
    }
    $data = crud_collect($cfg, $id, $errors);
    if (!empty($cfg['check'])) foreach ($cfg['check']($data, $id) as $x) $errors[] = $x;
    $tmp = null;
    if ($cfg['table'] === 'utilisateurs') {
        if (!$id) $data += $cfg['defaults'] ?? [];
        if (!$id && empty($data['mot_de_passe'])) { $tmp = temp_password(); $data['mot_de_passe'] = password_hash($tmp, PASSWORD_DEFAULT); }
        if (!empty($data['mot_de_passe']) && $id !== (int)user()['id']) $data['doit_changer_mdp'] = 1;
    }
    if ($m === 'utilisateurs' && $id && $id === (int)user()['id']) {
        if (($data['role'] ?? 'admin') !== 'admin') $errors[] = 'Vous ne pouvez pas retirer votre propre rôle d\'administrateur.';
        if (empty($data['actif'])) $errors[] = 'Vous ne pouvez pas désactiver votre propre compte.';
    }
    if ($errors) { crud_form($m, $cfg, array_merge($_POST, ['id' => $id]), $errors); exit; }
    try {
        if ($id) {
            $set = implode(', ', array_map(fn($c) => "`{$c}` = ?", array_keys($data)));
            q("UPDATE {$cfg['table']} SET {$set} WHERE id = ?", array_merge(array_values($data), [$id]));
            flash('Modifications enregistrées.');
        } else {
            $cols = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($data)));
            $ph = implode(', ', array_fill(0, count($data), '?'));
            q("INSERT INTO {$cfg['table']} ({$cols}) VALUES ({$ph})", array_values($data));
            $id = (int)db()->lastInsertId();
            flash($tmp ? "Compte créé pour {$data['email']}. Mot de passe provisoire à transmettre : {$tmp} (il ne sera plus affiché)." : 'Ajout enregistré.');
        }
        if ($cfg['table'] === 'utilisateurs') ensure_student($id);
        log_action(isset($old) ? 'Modification' : 'Ajout', $cfg['title'] . ' #' . $id);
    } catch (PDOException $e) {
        crud_form($m, $cfg, array_merge($_POST, ['id' => $id]), [db_error($e)]);
        exit;
    }
    if (!empty($cfg['after'])) ($cfg['after'])((int)$id, $data);
    redirect("admin.php?m={$m}&a=view&id={$id}");
}

/** Message compréhensible à la place de l'erreur SQL brute. */
function db_error(PDOException $e): string
{
    error_log('[GPE] ' . $e->getMessage());
    $c = (int)($e->errorInfo[1] ?? 0);
    if ($c === 1451) return 'Suppression impossible : des cotes, des délibérations ou d\'autres données y sont rattachées. Désactivez plutôt cet élément.';
    if ($c === 1062) return 'Cet enregistrement existe déjà.';
    if ($c === 1406) return 'Un texte est trop long pour son champ.';
    return 'Enregistrement impossible. Vérifiez les valeurs saisies.';
}

function crud_delete(string $m, array $cfg, int $id): void
{
    csrf_check();
    if (!($cfg['delete'] ?? true)) redirect("admin.php?m={$m}");
    crud_row($cfg, $id);
    if ($cfg['table'] === 'utilisateurs') {
        if ($id === (int)user()['id']) { flash('Vous ne pouvez pas supprimer votre propre compte.', 'err'); redirect("admin.php?m={$m}"); }
        $target = one('SELECT role FROM utilisateurs WHERE id = ?', [$id]);
        if ($target && $target['role'] === 'admin' && admin_count() <= 1) { flash('Impossible de supprimer le dernier administrateur.', 'err'); redirect("admin.php?m={$m}"); }
    }
    if (!empty($cfg['nodelete']) && ($why = $cfg['nodelete']($id))) { flash($why, 'err'); redirect("admin.php?m={$m}&a=view&id={$id}"); }
    try {
        q("DELETE FROM {$cfg['table']} WHERE id = ?", [$id]);
    } catch (PDOException $e) { flash(db_error($e), 'err'); redirect("admin.php?m={$m}&a=view&id={$id}"); }
    log_action('Suppression', $cfg['title'] . ' #' . $id);
    q('DELETE FROM notes_internes WHERE entite = ? AND entite_id = ?', [$m, $id]);
    flash('Suppression effectuée.');
    redirect("admin.php?m={$m}");
}

function crud_export(string $m, array $cfg): void
{
    [$rows] = crud_query($cfg, false);
    $cols = array_values(array_filter(array_keys($cfg['fields']), fn($c) => ($cfg['fields'][$c][1] ?? '') !== 'password'));
    csv_out('gpe-' . $m, array_merge(['id'], array_map(fn($c) => $cfg['fields'][$c][0], $cols)),
        array_map(fn($r) => array_merge([$r['id']], array_map(fn($c) => ($cfg['fields'][$c][1] ?? '') === 'select' ? str_replace('—', '', crud_fmt(['fmt' => []] + $cfg, $c, $r, true)) : ($r[$c] ?? ''), $cols)), $rows));
}
