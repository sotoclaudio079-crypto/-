<?php
require __DIR__ . '/lib.php';
$d = datos();
$a = new DateTime('now', new DateTimeZone('America/Santiago'));
$hoy = (int)$a->format('N') - 1;
$hm = $a->format('H:i');
$abierto = $hoy < 5 && $hm >= '08:15' && $hm < '17:30';
$wa = 'https://wa.me/56954597941';
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Donde Yovi, delicias caseras</title>
<link rel="stylesheet" href="estilo.css">
</head>
<body>
<header>
<?php if (is_file(__DIR__ . '/logo.jpg')): ?><img class="logo" src="logo.jpg" alt="Logo de Donde Yovi"><?php endif ?>
<a class="login-top" href="admin.php">Iniciar sesión</a>
<h1>Donde Yovi</h1>
<p>Sabor casero que amas. Colación y comida al paso.<br>Lunes a viernes, de 8:15 a 17:30.</p>
<p class="estado"><?= $abierto ? 'Abierto ahora' : 'Cerrado ahora' ?></p>
<p><a class="boton" href="<?= $wa ?>">Pedir por WhatsApp</a> <a class="boton sec" href="https://www.instagram.com/donde_yovi/">Instagram</a></p>
<nav><a href="#menu">Menú</a><a href="#fotos">Fotos</a><a href="#carta">Carta</a><a href="#eventos">Eventos</a><a href="#contacto">Contacto</a></nav>
</header>
<main>
<?php if ($d['aviso']): ?><p class="aviso"><?= e($d['aviso']) ?></p><?php endif ?>
<h2 id="menu">Menú de la semana</h2>
<div class="pizarra">
<?php foreach (DIAS as $i => $dia): ?>
<div class="<?= $i === $hoy ? 'hoy' : '' ?>"><b><?= $dia ?><?= $i === $hoy ? ' (hoy)' : '' ?></b><?= nl2br(e($d['menu'][$i] ?: 'Por publicar')) ?></div>
<?php endforeach ?>
</div>
<h2 id="fotos">Fotos y promos</h2>
<div class="galeria">
<?php foreach ($d['fotos'] as $f): ?>
<figure><a href="fotos/<?= e($f['f']) ?>"><img src="fotos/<?= e($f['f']) ?>" alt="<?= e($f['t'] ?: 'Publicación de Donde Yovi') ?>" loading="lazy"></a><figcaption><?= e($f['t']) ?></figcaption></figure>
<?php endforeach ?>
</div>
<h2 id="carta">Carta</h2>
<p>Toca un producto para pedirlo por WhatsApp.</p>
<ul>
<?php foreach (explode("\n", $d['carta']) as $l):
  $l = trim($l);
  if ($l === '') continue;
  if ($l[0] === '#') { echo '<li class="cat">' . e(ltrim($l, '# ')) . '</li>'; continue; }
  [$n, $p] = array_pad(explode('|', $l, 2), 2, ''); ?>
<li><a href="<?= $wa ?>?text=<?= rawurlencode('Hola, quiero pedir: ' . trim($n)) ?>"><span><?= e(trim($n)) ?></span><strong><?= e(trim($p)) ?></strong></a></li>
<?php endforeach ?>
</ul>
<h2 id="eventos">Para tus eventos</h2>
<p>Empanadas, tartaletas y queques para cumpleaños, reuniones, empresas y bautizos. Encarga con anticipación.</p>
<a class="boton" href="<?= $wa ?>?text=<?= rawurlencode('Hola, quiero cotizar un pedido para un evento') ?>">Cotizar por WhatsApp</a>
<section id="contacto" class="contacto">
<h2>Contacto</h2>
<div class="contacto-grid">
<div class="contacto-card"><span class="contacto-icon">⌖</span><div><strong>Ubicación</strong><p>Busca Donde Yovi en Google Maps para ver cómo llegar.</p><a class="contacto-link" href="https://www.google.com/maps/search/?api=1&amp;query=Donde+Yovi+Chile">Abrir ubicación</a></div></div>
<div class="contacto-card"><span class="contacto-icon">↗</span><div><strong>Pedidos y consultas</strong><p>+56 9 5459 7941<br>Escríbenos directamente y te respondemos por WhatsApp.</p><a class="contacto-link" href="<?= $wa ?>?text=<?= rawurlencode('Hola, quiero hacer una consulta') ?>">Pedir por WhatsApp</a></div></div>
</div>
</section>
</main>
<footer><a href="admin.php">Soy el dueño</a></footer>
</body>
</html>
