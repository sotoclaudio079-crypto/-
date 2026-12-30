<?php
const D = __DIR__ . '/datos';
const DIAS = ['Lunes','Martes','Miércoles','Jueves','Viernes'];
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// Los datos empiezan con exit: nadie puede leerlos desde el navegador
function leer($n) {
  $f = D . "/$n.php";
  if (!is_file($f)) return [];
  $x = json_decode(substr(file_get_contents($f), strlen("<?php exit; ?>\n")), true);
  return is_array($x) ? $x : [];
}
function guardar($n, $x) {
  if (!is_dir(D)) mkdir(D, 0755, true);
  $tmp = tempnam(D, 't');
  file_put_contents($tmp, "<?php exit; ?>\n" . json_encode($x, JSON_UNESCAPED_UNICODE));
  return @rename($tmp, D . "/$n.php");
}
function datos() {
  return array_merge([
    'aviso' => '', 'menu' => ['','','','',''], 'stock' => [], 'clave' => '',
    // Las fotos iniciales solo se listan si el archivo existe
    'fotos' => array_values(array_filter(
      array_map(fn($i) => ['f' => "ig$i.jpg", 't' => ''], range(1, 14)),
      fn($x) => is_file(__DIR__ . '/fotos/' . $x['f']))),
    'carta' => '# Promos
Italiano + bebida express | $2.000
Papas fritas + 5 nuggets (grande) | $4.990
Papas fritas + alitas crocantes | consultar
# Colaciones
Almuerzo casero | $5.000
Colación pescado frito con ensalada, pan, pebre y postre | consultar
# Al paso
Sándwich | desde $3.000
Completos y salchipapas | consultar
Empanadas de queso, pino o napolitana | consultar
Huevo duro | $400
Té, café y capuccino | consultar
# Dulces
Sopaipillas | consultar
Queque casero | consultar
Pie de limón | consultar
Tartaleta de fruta | por encargo'
  ], leer('datos'));
}
