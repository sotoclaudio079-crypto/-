<?php
require __DIR__ . '/lib.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$_SESSION['t'] = $_SESSION['t'] ?? bin2hex(random_bytes(16));
$d = datos();
$msg = '';
function clave_ok($p, $d) {
  return $d['clave'] ? password_verify($p, $d['clave'])
    : hash_equals('d5960f769e08ab0a1f0bbc7c2306ce74de194d4f31729bcf928876c535959730', hash('sha256', $p));
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!$_POST) {
    $msg = 'La foto es demasiado grande para el servidor.';
  } elseif (!hash_equals($_SESSION['t'], (string)($_POST['t'] ?? ''))) {
    $msg = 'La sesión venció. Intenta de nuevo.';
  } elseif (isset($_POST['entrar'])) {
    $ip = md5($_SERVER['REMOTE_ADDR']);
    $f = array_filter(leer('intentos'), fn($x) => $x[1] > time() - 900);
    $n = $f[$ip][0] ?? 0;
    if ($n >= 5) {
      $msg = 'Demasiados intentos. Espera 15 minutos.';
    } elseif (clave_ok((string)($_POST['clave'] ?? ''), $d)) {
      session_regenerate_id(true);
      $_SESSION['dueno'] = true;
      unset($f[$ip]);
    } else {
      $f[$ip] = [$n + 1, time()];
      $msg = 'Clave incorrecta.';
    }
    guardar('intentos', $f);
  } elseif (!empty($_SESSION['dueno'])) {
    if (isset($_POST['salir'])) {
      $_SESSION = [];
      session_destroy();
      header('Location: index.php');
      exit;
    }
    if (isset($_POST['guardar'])) {
      $d['aviso'] = trim($_POST['aviso'] ?? '');
      $d['carta'] = str_replace("\r", '', $_POST['carta'] ?? '');
      foreach (DIAS as $i => $x) $d['menu'][$i] = trim($_POST['menu'][$i] ?? '');
      $d['stock'] = [];
      foreach ($_POST['prod'] ?? [] as $i => $p)
        if (trim($p) !== '') $d['stock'][] = [trim($p), max(0, (int)($_POST['cant'][$i] ?? 0))];
      $msg = guardar('datos', $d) ? 'Cambios guardados.' : 'No se pudo guardar. Revisa los permisos de la carpeta datos.';
    }
    if (isset($_POST['subir'])) {
      $a = $_FILES['foto'] ?? null;
      $i = ($a && $a['error'] === UPLOAD_ERR_OK) ? getimagesize($a['tmp_name']) : false;
      $ext = $i ? (['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$i['mime']] ?? null) : null;
      if (!$ext || $a['size'] > 8000000) {
        $msg = 'No se pudo subir. Usa una foto JPG, PNG o WEBP de menos de 8 MB.';
      } else {
        $n = bin2hex(random_bytes(8)) . ".$ext";
        if (!is_dir(__DIR__ . '/fotos')) mkdir(__DIR__ . '/fotos', 0755);
        if (move_uploaded_file($a['tmp_name'], __DIR__ . "/fotos/$n")) {
          array_unshift($d['fotos'], ['f' => $n, 't' => trim($_POST['texto'] ?? '')]);
          $msg = guardar('datos', $d) ? 'Foto subida.' : 'No se pudo guardar.';
        } else {
          $msg = 'No se pudo subir. Revisa los permisos de la carpeta fotos.';
        }
      }
    }
    if (isset($_POST['borrar'])) {
      foreach ($d['fotos'] as $k => $f) {
        if ($f['f'] !== $_POST['borrar']) continue;
        @unlink(__DIR__ . '/fotos/' . $f['f']);
        array_splice($d['fotos'], $k, 1);
        $msg = guardar('datos', $d) ? 'Foto borrada.' : 'No se pudo guardar.';
        break;
      }
    }
    if (isset($_POST['cambiar'])) {
      $p = $_POST['nueva'] ?? '';
      if (strlen($p) < 8 || $p !== ($_POST['repite'] ?? '')) {
        $msg = 'La clave necesita 8 caracteres o más y ambas deben coincidir.';
      } else {
        $d['clave'] = password_hash($p, PASSWORD_DEFAULT);
        $msg = guardar('datos', $d) ? 'Clave cambiada.' : 'No se pudo guardar.';
      }
    }
  }
}
$ok = !empty($_SESSION['dueno']);
$t = '<input type="hidden" name="t" value="' . e($_SESSION['t']) . '">';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Panel del dueño</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body>
<header><h1>Donde Yovi</h1><p>Panel del dueño</p></header>
<main>
<p role="status"><?= e($msg) ?></p>
<?php if (!$ok): ?>
<form method="post"><?= $t ?>
<label>Clave<input type="password" name="clave" required autocomplete="current-password"></label>
<button name="entrar">Entrar</button>
</form>
<?php else: ?>
<?php if (!$d['clave']): ?><p class="aviso">Estás usando la clave inicial. Cámbiala al final de esta página.</p><?php endif ?>
<form method="post"><?= $t ?>
<label>Aviso del día<input name="aviso" value="<?= e($d['aviso']) ?>"></label>
<?php foreach (DIAS as $i => $dia): ?>
<label><?= $dia ?><textarea name="menu[]" rows="2"><?= e($d['menu'][$i]) ?></textarea></label>
<?php endforeach ?>
<label>Carta (nombre | precio, uno por línea)<textarea name="carta" rows="7"><?= e($d['carta']) ?></textarea></label>
<h2>Inventario</h2>
<p>Solo lo ves tú. Para quitar un producto, borra su nombre.</p>
<?php foreach (array_merge($d['stock'], array_fill(0, 3, ['', ''])) as $f): ?>
<div class="fila"><input name="prod[]" value="<?= e($f[0]) ?>" placeholder="Producto" aria-label="Producto"><input name="cant[]" type="number" min="0" value="<?= e($f[1]) ?>" placeholder="Cant." aria-label="Cantidad"></div>
<?php endforeach ?>
<button name="guardar">Guardar cambios</button>
</form>
<h2>Fotos</h2>
<form method="post" enctype="multipart/form-data"><?= $t ?>
<label>Elige una foto<input type="file" name="foto" id="foto" accept="image/*" required></label>
<label>Texto (opcional)<input name="texto" maxlength="80"></label>
<button name="subir">Subir foto</button>
</form>
<form method="post" class="galeria"><?= $t ?>
<?php foreach ($d['fotos'] as $f): ?>
<div><img src="fotos/<?= e($f['f']) ?>" alt="<?= e($f['t']) ?>" loading="lazy"><button class="sec" name="borrar" value="<?= e($f['f']) ?>" onclick="return confirm('¿Borrar esta foto?')">Borrar</button></div>
<?php endforeach ?>
</form>
<h2>Cambiar clave</h2>
<form method="post"><?= $t ?>
<label>Clave nueva<input type="password" name="nueva" minlength="8" required autocomplete="new-password"></label>
<label>Repítela<input type="password" name="repite" minlength="8" required autocomplete="new-password"></label>
<button name="cambiar">Cambiar clave</button>
</form>
<form method="post"><?= $t ?><button class="sec" name="salir">Cerrar sesión</button></form>
<?php endif ?>
</main>
<footer><a href="index.php">Ver la página</a></footer>
<script>
// Achica la foto en el celular antes de subirla
const f = document.getElementById('foto');
if (f) f.onchange = async () => {
  const b = f.form.querySelector('button');
  b.disabled = true;
  try {
    const img = await createImageBitmap(f.files[0]);
    const k = Math.min(1, 1200 / Math.max(img.width, img.height));
    const c = document.createElement('canvas');
    c.width = img.width * k; c.height = img.height * k;
    const x = c.getContext('2d');
    x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
    x.drawImage(img, 0, 0, c.width, c.height);
    const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', .85));
    const dt = new DataTransfer();
    dt.items.add(new File([blob], 'foto.jpg', {type: 'image/jpeg'}));
    f.files = dt.files;
  } catch (e) {}
  b.disabled = false;
};
</script>
</body>
</html>
