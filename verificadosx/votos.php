<?php
/**
 * Portal para Verificados X — votaciones API for the Parlamento (verificadosx-app v1.6.3)
 * GET  votos.php?id=ID      → one votación, as this user may see it (see vote_view)
 * GET  votos.php            → list of votaciones (newest first)
 * POST action=create|vote|close|delete with csrf (from parlamento.php)
 * Admins and moderators create and close; only admins delete; members of the snapshot vote.
 */
define('VXP', true);
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out($d, $code = 200) {
  http_response_code($code);
  echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
  exit;
}

$u = current_user();
if (!$u || !may_enter($u['handle'])) out(['error' => 'Iniciá sesión.'], 401);
$u['role'] = role_of($u['handle']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  $id = (string)($_GET['id'] ?? '');
  if ($id === '') out(['votes' => votes_index()]);
  $v = vote_read($id);
  if (!$v) out(['error' => 'Esa votación no existe (o fue borrada).'], 404);
  out(vote_view($v, $u));
}

if (!hash_equals(csrf_token($u, 'votos'), (string)($_POST['csrf'] ?? ''))) out(['error' => 'La sesión cambió: recargá la página.'], 403);
$action = (string)($_POST['action'] ?? '');
$id = (string)($_POST['id'] ?? '');

/** Read-modify-write of one votación under its lock; $fn returns [$newVote, $error|null]. */
function vote_change($id, callable $fn) {
  if (!vote_id_ok($id) || !is_file(VXP_STORAGE . '/vot-' . $id . '.php')) out(['error' => 'Esa votación no existe (o fue borrada).'], 404);
  $err = null;
  $v = store_update('vot-' . $id, function ($d) use ($fn, &$err) {
    [$d2, $err] = $fn($d);
    return $err ? $d : $d2;
  });
  if ($err) out(['error' => $err], 409);
  return $v;
}

function index_put($v) {
  store_update('votaciones', function ($list) use ($v) {
    $list = array_values(array_filter($list, fn($x) => $x['id'] !== $v['id']));
    array_unshift($list, vote_meta($v));
    usort($list, fn($a, $b) => strcmp($b['created_at'], $a['created_at']));
    return $list;
  });
}

switch ($action) {
  case 'create':
    if (!can_manage_votes($u)) out(['error' => 'Solo admins y moderadores abren votaciones.'], 403);
    $title = trim(preg_replace('/\s+/u', ' ', (string)($_POST['title'] ?? '')));
    if (mb_strlen($title) < 3 || mb_strlen($title) > 140) out(['error' => 'El tema tiene que tener entre 3 y 140 caracteres.'], 400);
    $data = get_data();
    if (isset($data['error'])) out(['error' => 'No se pudo leer la lista: ' . $data['error']], 502);
    $seats = array_values(array_filter($data['rows'], fn($r) => $r['s'] !== 'bajas'));
    if (!$seats) out(['error' => 'La lista no tiene miembros activos.'], 409);
    $v = ['id' => bin2hex(random_bytes(6)), 'title' => $title, 'status' => 'open', 'created_by' => $u['handle'],
      'created_at' => date('c'), 'closed_by' => null, 'closed_at' => null, 'tab' => $data['tab'] ?? '', 'seats' => $seats, 'ballots' => []];
    store_write('vot-' . $v['id'], $v);
    index_put($v);
    out(['id' => $v['id']]);

  case 'vote':
    $choice = (string)($_POST['v'] ?? '');
    if (!isset(VXP_VOTE_LABEL[$choice])) out(['error' => 'Voto no válido.'], 400);
    $v = vote_change($id, function ($d) use ($u, $choice) {
      if ($d['status'] !== 'open') return [$d, 'La votación ya está cerrada.'];
      $seat = lc($u['handle']);
      $has = false;
      foreach ($d['seats'] as $r) if (lc($r['h']) === $seat) { $has = true; break; }
      if (!$has) return [$d, 'Tu cuenta no tiene banca en esta votación.'];
      $prev = $d['ballots'][$seat] ?? null;
      if ($prev && (string)$prev['uid'] !== (string)$u['id']) return [$d, 'Esta banca ya votó desde otra cuenta de X.'];
      if (vote_used_elsewhere($d, $u)) return [$d, 'Tu cuenta de X ya votó con otra banca.'];
      $d['ballots'][$seat] = ['v' => $choice, 'uid' => (string)$u['id'], 'at' => date('c')];
      return [$d, null];
    });
    out(vote_view($v, $u));

  case 'close':
    if (!can_manage_votes($u)) out(['error' => 'Solo admins y moderadores cierran votaciones.'], 403);
    $v = vote_change($id, function ($d) use ($u) {
      if ($d['status'] !== 'open') return [$d, 'La votación ya estaba cerrada.'];
      $d['status'] = 'closed';
      $d['closed_by'] = $u['handle'];
      $d['closed_at'] = date('c');
      return [$d, null];
    });
    index_put($v);
    out(vote_view($v, $u));

  case 'delete':
    if ($u['role'] !== 'admin') out(['error' => 'Solo los admins borran votaciones.'], 403);
    if (!vote_id_ok($id)) out(['error' => 'Esa votación no existe.'], 404);
    @unlink(VXP_STORAGE . '/vot-' . $id . '.php');
    @unlink(VXP_STORAGE . '/vot-' . $id . '.lock');
    store_update('votaciones', fn($list) => array_values(array_filter($list, fn($x) => $x['id'] !== $id)));
    out(['ok' => true]);
}
out(['error' => 'Acción desconocida.'], 400);
