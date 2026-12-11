<?php
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function redirect($url) { header('Location: ' . $url); exit; }
function post($k, $d = '') { return isset($_POST[$k]) ? trim((string)$_POST[$k]) : $d; }
function q($sql, $p = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($p); return $s; }
function rows($sql, $p = []) { return q($sql, $p)->fetchAll(); }
function row($sql, $p = []) { $r = q($sql, $p)->fetch(); return $r ? $r : null; }
function val($sql, $p = []) { $r = q($sql, $p)->fetchColumn(); return $r === false ? null : $r; }
function flash($m, $t = 'ok') { $_SESSION['flash'] = [$m, $t]; }
function show_flash() {
    if (!empty($_SESSION['flash'])) {
        list($m, $t) = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<div class="alert ' . e($t) . '">' . e($m) . '</div>';
    }
}
function csrf_token() { if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); } return $_SESSION['csrf']; }
function csrf_field() { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('Sesi tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
function next_no($prefix, $table, $col) {
    $p = $prefix . '-' . date('Ym') . '-';
    $n = (int)val("SELECT COUNT(*) FROM `$table` WHERE `$col` LIKE ?", [$p . '%']);
    return $p . str_pad($n + 1, 4, '0', STR_PAD_LEFT);
}
function stat_box($label, $value) { echo '<div class="stat"><span>' . e($label) . '</span><b>' . e($value) . '</b></div>'; }
function badge($text, $type = 'info') { return '<span class="badge b-' . e($type) . '">' . e($text) . '</span>'; }
function opt_list($items, $selected = '', $idk = 'id', $lbl = 'nama') {
    $h = '';
    foreach ($items as $it) {
        $h .= '<option value="' . e($it[$idk]) . '"' . ((string)$selected === (string)$it[$idk] ? ' selected' : '') . '>' . e($it[$lbl]) . '</option>';
    }
    return $h;
}

function page_header($title) {
    global $MENU;
    $cur = basename($_SERVER['PHP_SELF']);
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
    echo '<title>' . e($title) . ' - ' . e(APP_NAME) . '</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<div class="layout"><aside class="sidebar"><div class="brand">' . e(APP_NAME) . '</div><nav>';
    foreach ($MENU as $grp => $items) {
        echo '<div class="grp">' . e($grp) . '</div>';
        foreach ($items as $f => $l) {
            echo '<a href="' . e($f) . '"' . ($cur === $f ? ' class="on"' : '') . '>' . e($l) . '</a>';
        }
    }
    echo '</nav><div class="user"><span>' . e($_SESSION['user']['nama'] ?? '') . '</span><a href="logout.php">Keluar</a></div></aside>';
    echo '<main class="main"><h1>' . e($title) . '</h1>';
    show_flash();
}
function page_footer() { echo '</main></div><script src="assets/app.js"></script></body></html>'; }

/**
 * CRUD generik untuk data master.
 * $c = ['table','title','fields'=>[kolom=>['label','type'(text|number|date|select|textarea),'required','options'|'options_sql','fmt'=>'rupiah','add_only','step','min','default']],
 *       'list'=>[kolom...], 'search'=>[kolom...], 'order'=>'id DESC']
 */
function crud(array $c) {
    $t = $c['table'];
    $f = $c['fields'];
    $title = $c['title'];
    $self = basename($_SERVER['PHP_SELF']);
    foreach ($f as $k => $fd) {
        if (isset($fd['options_sql'])) {
            $o = [];
            foreach (rows($fd['options_sql']) as $r) { $v = array_values($r); $o[$v[0]] = $v[1]; }
            $f[$k]['options'] = $o;
        }
    }
    $err = [];
    $old = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $pa = $_POST['_act'] ?? '';
        if ($pa === 'delete') {
            try {
                q("DELETE FROM `$t` WHERE id=?", [(int)($_POST['id'] ?? 0)]);
                flash('Data berhasil dihapus.');
            } catch (PDOException $e) {
                flash('Data tidak dapat dihapus karena sudah dipakai di data lain.', 'err');
            }
            redirect($self);
        }
        if ($pa === 'save') {
            $eid = (int)($_POST['id'] ?? 0);
            $data = [];
            foreach ($f as $k => $fd) {
                $ty = $fd['type'] ?? 'text';
                if (!empty($fd['add_only']) && $eid) { continue; }
                $v = trim((string)($_POST[$k] ?? ''));
                if (!empty($fd['required']) && $v === '') { $err[] = $fd['label'] . ' wajib diisi.'; }
                if ($ty === 'number') {
                    if ($v !== '' && !is_numeric($v)) { $err[] = $fd['label'] . ' harus berupa angka.'; }
                    $v = ($v === '' || !is_numeric($v)) ? 0 : $v + 0;
                    if (isset($fd['min']) && $v < $fd['min']) { $err[] = $fd['label'] . ' minimal ' . $fd['min'] . '.'; }
                } elseif ($ty === 'date') {
                    if ($v === '') { $v = null; }
                } elseif ($ty === 'select') {
                    if ($v !== '' && !isset($fd['options'][$v])) { $err[] = $fd['label'] . ' tidak valid.'; }
                    if ($v === '') { $v = null; }
                }
                $data[$k] = $v;
            }
            $old = $data;
            $old['id'] = $eid;
            if (!$err) {
                try {
                    if ($eid) {
                        $set = implode(',', array_map(function ($k) { return "`$k`=?"; }, array_keys($data)));
                        q("UPDATE `$t` SET $set WHERE id=?", array_merge(array_values($data), [$eid]));
                        flash('Data berhasil diperbarui.');
                    } else {
                        $cols = implode(',', array_map(function ($k) { return "`$k`"; }, array_keys($data)));
                        $ph = implode(',', array_fill(0, count($data), '?'));
                        q("INSERT INTO `$t` ($cols) VALUES ($ph)", array_values($data));
                        flash('Data berhasil ditambahkan.');
                    }
                    redirect($self);
                } catch (PDOException $e) {
                    $err[] = ((string)$e->getCode() === '23000') ? 'Kode/nomor tersebut sudah dipakai data lain.' : 'Data gagal disimpan.';
                }
            }
            $_GET['act'] = $eid ? 'edit' : 'add';
            $_GET['id'] = $eid;
        }
    }
    $act = $_GET['act'] ?? 'list';
    $id = (int)($_GET['id'] ?? 0);
    page_header($title);
    if ($err) { echo '<div class="alert err">' . implode('<br>', array_map('e', $err)) . '</div>'; }

    if ($act === 'add' || $act === 'edit') {
        $cur = $old ? $old : ($act === 'edit' ? (row("SELECT * FROM `$t` WHERE id=?", [$id]) ?: []) : []);
        if ($act === 'edit' && !$cur) { echo '<p>Data tidak ditemukan.</p>'; page_footer(); return; }
        echo '<div class="card"><form method="post" class="form">' . csrf_field();
        echo '<input type="hidden" name="_act" value="save"><input type="hidden" name="id" value="' . ($act === 'edit' ? $id : 0) . '">';
        echo '<div class="grid2">';
        foreach ($f as $k => $fd) {
            if (!empty($fd['add_only']) && $act === 'edit') { continue; }
            $ty = $fd['type'] ?? 'text';
            $v = $cur[$k] ?? ($fd['default'] ?? '');
            $req = !empty($fd['required']);
            echo '<div><label>' . e($fd['label']) . ($req ? ' <b>*</b>' : '') . '</label>';
            if ($ty === 'select') {
                echo '<select name="' . e($k) . '"' . ($req ? ' required' : '') . '><option value="">- pilih -</option>';
                foreach ($fd['options'] as $ov => $ol) {
                    echo '<option value="' . e($ov) . '"' . ((string)$v === (string)$ov ? ' selected' : '') . '>' . e($ol) . '</option>';
                }
                echo '</select>';
            } elseif ($ty === 'textarea') {
                echo '<textarea name="' . e($k) . '" rows="3"' . ($req ? ' required' : '') . '>' . e($v) . '</textarea>';
            } else {
                $it = ($ty === 'number') ? 'number' : (($ty === 'date') ? 'date' : 'text');
                $extra = ($ty === 'number') ? ' step="' . e($fd['step'] ?? 'any') . '"' . (isset($fd['min']) ? ' min="' . e($fd['min']) . '"' : '') : '';
                echo '<input type="' . $it . '" name="' . e($k) . '" value="' . e($v) . '"' . $extra . ($req ? ' required' : '') . '>';
            }
            echo '</div>';
        }
        echo '</div><div class="actions"><button class="btn">Simpan</button><a class="btn ghost" href="' . e($self) . '">Batal</a></div></form></div>';
        page_footer();
        return;
    }

    $cols = $c['list'] ?? array_keys($f);
    $search = $c['search'] ?? [];
    $qs = trim($_GET['q'] ?? '');
    $where = '';
    $p = [];
    if ($qs !== '' && $search) {
        $where = ' WHERE ' . implode(' OR ', array_map(function ($s) { return "`$s` LIKE ?"; }, $search));
        $p = array_fill(0, count($search), '%' . $qs . '%');
    }
    $data = rows("SELECT * FROM `$t`$where ORDER BY " . ($c['order'] ?? 'id DESC') . " LIMIT 500", $p);
    echo '<div class="toolbar"><form method="get"><input class="in" name="q" placeholder="Cari..." value="' . e($qs) . '" style="width:220px"><button class="btn ghost">Cari</button></form>';
    echo '<a class="btn" href="' . e($self) . '?act=add">+ Tambah</a></div>';
    echo '<div class="tblwrap"><table class="tbl"><thead><tr><th>#</th>';
    foreach ($cols as $k) { echo '<th>' . e($f[$k]['label']) . '</th>'; }
    echo '<th class="r">Aksi</th></tr></thead><tbody>';
    if (!$data) { echo '<tr><td colspan="' . (count($cols) + 2) . '">Belum ada data.</td></tr>'; }
    $no = 0;
    foreach ($data as $r) {
        $no++;
        echo '<tr><td>' . $no . '</td>';
        foreach ($cols as $k) {
            $fd = $f[$k];
            $v = $r[$k];
            if (($fd['type'] ?? '') === 'select' && isset($fd['options'][$v])) { $v = $fd['options'][$v]; }
            elseif (($fd['fmt'] ?? '') === 'rupiah') { $v = rupiah($v); }
            elseif (($fd['type'] ?? '') === 'date') { $v = tgl($v); }
            echo '<td>' . e($v) . '</td>';
        }
        echo '<td class="r"><a class="btn sm ghost" href="' . e($self) . '?act=edit&id=' . (int)$r['id'] . '">Edit</a> ';
        echo '<form method="post" style="display:inline" data-confirm="Hapus data ini?">' . csrf_field() . '<input type="hidden" name="_act" value="delete"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn sm danger">Hapus</button></form></td></tr>';
    }
    echo '</tbody></table></div>';
    page_footer();
}
