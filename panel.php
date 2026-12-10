<?php
session_start();
if (!isset($_SESSION['usuario'], $_SESSION['password'])) { header("Location: index.php"); exit(); }
$usuario = $_SESSION['usuario'];
$BD = 'railway';   // nombre de la base de datos (cámbialo solo aquí)
$_SESSION['csrf'] = $_SESSION['csrf'] ?? bin2hex(random_bytes(16));

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function fmtCelda($v, $tipo) {
  if (!preg_match('/^(date|datetime|timestamp)/i', (string)$tipo)) return $v;
  if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})(?: (\d{2}):(\d{2}))?/', (string)$v, $m) || (int)$m[2] < 1) return $v;
  $meses = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
  $f = (int)$m[3] . ' ' . $meses[(int)$m[2] - 1] . ' ' . $m[1];
  if (!isset($m[4])) return $f;
  $hh = (int)$m[4];
  return $f . ', ' . ($hh % 12 ?: 12) . ':' . $m[5] . ' ' . ($hh >= 12 ? 'p. m.' : 'a. m.');
}

/* ---------- Ilustración por especie (aquí se añadirá la foto más adelante) ---------- */
function ilustracion($especie) {
  switch (strtolower(trim((string)$especie))) {
    case 'perro':
      return '<svg viewBox="0 0 64 64" class="w-14 h-14" aria-hidden="true"><path d="M14 22c-5-2-8 6-6 12 1 3 4 4 7 2z" fill="#047857"/><path d="M50 22c5-2 8 6 6 12-1 3-4 4-7 2z" fill="#047857"/><circle cx="32" cy="34" r="19" fill="#FDE7C2"/><circle cx="25" cy="31" r="2.4" fill="#1F2937"/><circle cx="39" cy="31" r="2.4" fill="#1F2937"/><ellipse cx="32" cy="40" rx="5" ry="3.6" fill="#1F2937"/><path d="M32 43v3M28 46c2 2 6 2 8 0" stroke="#1F2937" stroke-width="2" fill="none" stroke-linecap="round"/></svg>';
    case 'gato':
      return '<svg viewBox="0 0 64 64" class="w-14 h-14" aria-hidden="true"><path d="M12 28L14 8l14 10z" fill="#F59E0B"/><path d="M52 28L50 8L36 18z" fill="#F59E0B"/><circle cx="32" cy="36" r="19" fill="#FCD9A0"/><circle cx="25" cy="33" r="2.4" fill="#1F2937"/><circle cx="39" cy="33" r="2.4" fill="#1F2937"/><path d="M30 39h4l-2 3z" fill="#EC4899"/><path d="M32 42c-1 3-4 3-5 2M32 42c1 3 4 3 5 2" stroke="#1F2937" stroke-width="1.8" fill="none" stroke-linecap="round"/><path d="M10 37h10M10 42l10-2M54 37H44M54 42l-10-2" stroke="#1F2937" stroke-width="1.5" stroke-linecap="round"/></svg>';
    case 'ave':
      return '<svg viewBox="0 0 64 64" class="w-14 h-14" aria-hidden="true"><ellipse cx="30" cy="36" rx="19" ry="16" fill="#60A5FA"/><circle cx="44" cy="26" r="11" fill="#60A5FA"/><path d="M53 25l9 3-9 4z" fill="#F59E0B"/><circle cx="46" cy="23" r="2.2" fill="#1F2937"/><path d="M12 36c6-8 16-8 22 0-6 8-16 8-22 0z" fill="#3B82F6"/><path d="M26 50v8M34 50v8" stroke="#F59E0B" stroke-width="3" stroke-linecap="round"/></svg>';
    default:
      return '<svg viewBox="0 0 24 24" class="w-10 h-10 text-brand-dark" fill="currentColor" aria-hidden="true"><ellipse cx="5.5" cy="10" rx="2" ry="2.6"/><ellipse cx="9.5" cy="5.5" rx="2" ry="2.6"/><ellipse cx="14.5" cy="5.5" rx="2" ry="2.6"/><ellipse cx="18.5" cy="10" rx="2" ry="2.6"/><path d="M12 11c-3 0-6 3.2-6 6 0 1.8 1.4 3 3 3 1.2 0 2-.6 3-.6s1.8.6 3 .6c1.6 0 3-1.2 3-3 0-2.8-3-6-6-6z"/></svg>';
  }
}

/* ---------- Nombres y descripciones de los reportes (vistas) ---------- */
$infoVistas = [
  'mascota_macho'               => ['Mascotas macho', 'Listado de las mascotas de sexo macho.'],
  'mascota_perro'               => ['Perros', 'Todas las mascotas de la especie perro.'],
  'v_mascotas_fiebre'           => ['Mascotas con fiebre', 'Mascotas con temperatura de 38.5 °C o más.'],
  'v_mascotas_mas_atendidas'    => ['Más atendidas', 'Las mascotas que más atenciones han recibido.'],
  'v_peso_sobre_promedio'       => ['Peso sobre el promedio', 'Mascotas que pesan más que el promedio.'],
  'vw_historial_tratamiento'    => ['Atenciones con fiebre', 'Consultas registradas con temperatura de 38.5 °C o más.'],
  'vw_mascota_cita_veterinario' => ['Citas por mascota', 'Cada cita con su mascota y el veterinario asignado.'],
  'vw_mascota_dueño'            => ['Mascotas y sus dueños', 'Cada mascota junto con los datos de su dueño.'],
  'vw_peso_max'                 => ['Mascotas de gran peso', 'Mascotas que pesan 30 kg o más.'],
  'wv_mascota_historial'        => ['Mascotas e historial', 'Cada mascota con su historial de tratamientos.'],
];

/* ---------- Íconos y piezas del menú ---------- */
$iconosTabla = [
  'dueño' => '<path d="M16 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="9.5" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
  'mascota' => '<circle cx="5" cy="11" r="2"/><circle cx="9" cy="5.5" r="2"/><circle cx="15" cy="5.5" r="2"/><circle cx="19" cy="11" r="2"/><path d="M12 12c-3 0-5.5 3-5.5 5.5 0 1.7 1.3 2.5 2.7 2.5 1 0 1.8-.5 2.8-.5s1.8.5 2.8.5c1.4 0 2.7-.8 2.7-2.5C17.5 15 15 12 12 12z"/>',
  'veterinario' => '<circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/>',
  'cita_medica' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 11h18"/>',
  'historial_tratamiento' => '<path d="M7 3h8l4 4v14H7z"/><path d="M11 12h4M13 10v4"/>',
];
$iconoReportes = '<path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/>';
$iconoUsuarios = '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>';

function itemMenu($href, $texto, $activo, $icono) {
  $c = $activo ? 'bg-brand text-white shadow-soft' : 'text-ink hover:bg-mint-100';
  return '<a href="' . $href . '" class="whitespace-nowrap flex items-center gap-3 px-4 py-2.5 rounded-xl text-sm font-semibold ' . $c . '">'
       . '<svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icono . '</svg>'
       . h($texto) . '</a>';
}
function tituloMenu($t) {
  return '<p class="hidden md:block mt-5 pt-4 px-3 pb-1 border-t border-mint-100 text-[11px] font-bold tracking-widest uppercase text-gray-400">' . h($t) . '</p>';
}

/* ---------- Conexión con SU usuario ---------- */
$hostRailway = 'shortline.proxy.rlwy.net';
$puertoRailway = 25335;

try {
  $db = new PDO(
    "mysql:host={$hostRailway};port={$puertoRailway};dbname={$BD};charset=utf8mb4",
    $usuario,
    $_SESSION['password'],
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
  );
} catch (PDOException $e) {
  session_destroy();
  header("Location: index.php?error=credenciales_incorrectas");
  exit();
}

// Rol real de la cuenta en MySQL. CURRENT_ROLE() devuelve algo como `rol_recepcion`@`%`
// (con comillas, host y, si hay varios roles, separados por coma): se normaliza.
$rolesValidos = ['rol_admin', 'rol_recepcion', 'rol_veterinario', 'rol_consulta'];
$rolBD = '';
try {
  $crudo = (string)$db->query("SELECT CURRENT_ROLE()")->fetchColumn();
  foreach (explode(',', $crudo) as $r) {
    $r = trim(preg_replace('/@.*$/', '', trim($r)), " `'\"");
    if (in_array($r, $rolesValidos, true)) { $rolBD = $r; break; }
  }
} catch (PDOException $e) { $rolBD = ''; }

// Respaldo para cuentas que aún no tengan rol asignado en la base.
if ($rolBD === '') {
  $rolesPorUsuario = [
    'root'            => 'rol_admin',
    'ana_admin'       => 'rol_admin',
    'laura_recepcion' => 'rol_recepcion',
    'dr_carlos'       => 'rol_veterinario',
    'anette_consulta' => 'rol_consulta',
  ];
  $rolBD = $rolesPorUsuario[$usuario] ?? '';
}

/* ---------- Perfiles y permisos (por ROL, no por nombre de usuario) ----------
   Así funcionan también los usuarios nuevos que cree el administrador.
   Esto solo muestra u oculta botones; quien decide de verdad es MariaDB. */
$etiquetasRol = ['rol_admin' => 'Administrador/a', 'rol_recepcion' => 'Recepción',
                 'rol_veterinario' => 'Médico veterinario', 'rol_consulta' => 'Consulta'];
$nombres = ['ana_admin' => 'Ana', 'laura_recepcion' => 'Laura', 'dr_carlos' => 'Carlos', 'anette_consulta' => 'Anette'];
$nombre = $nombres[$usuario] ?? $usuario;
$rol = $etiquetasRol[$rolBD] ?? 'Sin rol asignado';
$esAdmin = ($rolBD === 'rol_admin');
$puedeFicha = in_array($rolBD, ['rol_admin', 'rol_veterinario', 'rol_consulta'], true);
$puedeFoto = in_array($rolBD, ['rol_admin', 'rol_recepcion', 'rol_veterinario'], true);

// S = consultar, I = insertar, U = editar, D = eliminar
$permisos = [
  'rol_admin'       => '*',                        // ALL sobre veterinaria.*
  'rol_recepcion'   => ['dueño' => 'SIU', 'mascota' => 'SIU', 'cita_medica' => 'SIU', 'veterinario' => 'S'],
  'rol_veterinario' => ['dueño' => 'S', 'mascota' => 'S', 'cita_medica' => 'SU',
                        'historial_tratamiento' => 'SIU', 'veterinario' => 'S'],
  'rol_consulta'    => 'S*',                       // solo lectura en todo
];

$tablas = ['dueño' => 'Dueños', 'mascota' => 'Mascotas', 'veterinario' => 'Veterinarios',
           'cita_medica' => 'Citas médicas', 'historial_tratamiento' => 'Historial de tratamiento'];
$vistas = [];   // se detectan solas: solo salen las que este usuario puede consultar
try {
  foreach ($db->query("SHOW FULL TABLES WHERE Table_type = 'VIEW'")->fetchAll(PDO::FETCH_NUM) as $f) {
    $limpio = preg_replace('/^(vw|wv|v)_/', '', $f[0]);
    $vistas[$f[0]] = $infoVistas[$f[0]][0] ?? ucfirst(str_replace('_', ' ', $limpio));
  }
} catch (PDOException $e) { /* sin vistas visibles */ }

function puede($op, $obj) {
  global $permisos, $rolBD, $tablas;
  if (!isset($tablas[$obj]) && $op !== 'S') return false;   // las vistas son solo lectura
  $p = $permisos[$rolBD] ?? [];
  if ($p === '*') return true;
  if ($p === 'S*') return $op === 'S';
  return str_contains($p[$obj] ?? '', $op);
}

$visibles = [];
foreach ($tablas as $k => $v) if (puede('S', $k)) $visibles[$k] = $v;
foreach ($vistas as $k => $v) $visibles[$k] = $v;   // MariaDB ya filtró las que puede ver
$verReportes = (($_GET['t'] ?? '') === 'reportes' && $vistas);
$obj = (string)($_GET['t'] ?? '');
if ($verReportes) $obj = '';
elseif (!isset($visibles[$obj])) $obj = (string)(array_key_first($visibles) ?? '');

function mensajeError(PDOException $e) {
  $c = $e->errorInfo[1] ?? 0;
  if (in_array($c, [1142, 1143, 1044, 1370, 1045])) return "Tu perfil no tiene permiso para esta operación.";
  if ($c == 1451) return "No se puede eliminar: el registro tiene datos relacionados.";
  if ($c == 1062) return "Ese dato ya está registrado en otro registro (por ejemplo, un correo o una cédula repetidos).";
  if (in_array($c, [3819, 4025])) return "Revisa los datos: el correo debe tener formato nombre@dominio.com y la cédula, 7 u 8 dígitos.";
  if ($c == 1452) return "Alguno de los Id indicados no existe. Revisa los datos relacionados.";
  return $e->getMessage();
}

/* ---------- Estructura de la tabla ---------- */
$cols = []; $errorCarga = '';
if ($obj === '' && !$verReportes) { $errorCarga = "Tu usuario no tiene un rol con permisos asignado. Contacta al administrador."; }
elseif ($obj !== '') {
  try { $cols = $db->query("DESCRIBE `$obj`")->fetchAll(PDO::FETCH_ASSOC); }
  catch (PDOException $e) { $errorCarga = mensajeError($e); }
}
$pk = ''; foreach ($cols as $c) if ($c['Key'] === 'PRI') { $pk = $c['Field']; break; }

/* ---------- Guardar / eliminar ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $cols) {
  $ok = hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '');
  $accion = $_POST['accion'] ?? '';
  try {
    if (!$ok) throw new Exception("La sesión del formulario expiró. Vuelve a intentarlo.");
    if ($accion === 'eliminar' && $pk && puede('D', $obj)) {
      $db->prepare("DELETE FROM `$obj` WHERE `$pk`=?")->execute([$_POST['id'] ?? '']);
      $_SESSION['flash'] = ['ok', 'Registro eliminado.'];
    } elseif ($accion === 'guardar' && $pk) {
      $modo = $_POST['modo'] ?? '';
      if (!puede($modo === 'insert' ? 'I' : 'U', $obj)) throw new Exception("Tu perfil no tiene permiso para esta operación.");
      $datos = $_POST['f'] ?? []; $campos = []; $vals = [];
      foreach ($cols as $c) {
        $n = $c['Field']; $v = $datos[$n] ?? '';
        if (preg_match('/^(datetime|timestamp)/i', $c['Type'])) $v = str_replace('T', ' ', $v);
        if ($modo === 'insert') {
          if (str_contains($c['Extra'], 'auto_increment') || $v === '') continue;
          $campos[] = $n; $vals[] = $v;
        } else {
          if ($n === $pk) continue;
          $campos[] = $n; $vals[] = ($v === '' ? null : $v);
        }
      }
      if (!$campos) throw new Exception("Completa al menos un campo.");
      if ($modo === 'insert') {
        $sql = "INSERT INTO `$obj` (`" . implode('`,`', $campos) . "`) VALUES (" . implode(',', array_fill(0, count($campos), '?')) . ")";
      } else {
        $sql = "UPDATE `$obj` SET `" . implode('`=?, `', $campos) . "`=? WHERE `$pk`=?";
        $vals[] = $_POST['id'] ?? '';
      }
      $db->prepare($sql)->execute($vals);
      $_SESSION['flash'] = ['ok', $modo === 'insert' ? 'Registro agregado.' : 'Cambios guardados.'];
    }
  } catch (PDOException $e) { $_SESSION['flash'] = ['err', mensajeError($e)]; }
  catch (Exception $e)      { $_SESSION['flash'] = ['err', $e->getMessage()]; }
  header("Location: panel.php?t=" . urlencode($obj)); exit();
}

$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);

/* ---------- Datos ---------- */
$filas = [];
if ($cols) {
  try { $filas = $db->query("SELECT * FROM `$obj` LIMIT 200")->fetchAll(PDO::FETCH_ASSOC); }
  catch (PDOException $e) { $errorCarga = mensajeError($e); }
}
$editable = $pk && puede('U', $obj); $borrable = $pk && puede('D', $obj); $insertable = $pk && puede('I', $obj);
$verTarjetas = ($obj === 'mascota' && ($_GET['vista'] ?? '') !== 'tabla');
$tarjetas = [];
if ($verTarjetas) {
  try {
        $tarjetas = $db->query("SELECT m.IdMascota, m.nombre, m.especie, m.raza, m.sexo, m.estatus, d.nombre AS dueno,
                                   UNIX_TIMESTAMP(f.actualizado) AS foto_v
                            FROM mascota m LEFT JOIN `dueño` d ON d.IdDueño = m.IdDueño
                            LEFT JOIN mascota_foto f ON f.IdMascota = m.IdMascota
                            ORDER BY m.nombre LIMIT 200")->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) { $errorCarga = mensajeError($e); $verTarjetas = false; }
}
$verCalendario = ($obj === 'cita_medica' && ($_GET['vista'] ?? '') !== 'tabla');
$citasCal = [];
if ($verCalendario) {
  try {
    $citasCal = $db->query("SELECT c.*, m.nombre AS mascota, v.nombre AS veterinario
                            FROM cita_medica c
                            LEFT JOIN mascota m ON m.IdMascota = c.IdMascota
                            LEFT JOIN veterinario v ON v.IdVeterinario = c.IdVeterinario
                            ORDER BY c.fecha_hora LIMIT 1000")->fetchAll(PDO::FETCH_ASSOC);
  } catch (PDOException $e) { $errorCarga = mensajeError($e); $verCalendario = false; }
}
//Vista para consultar veterinarios
$verAgrupadoVet = ($obj === 'veterinario' && ($_GET['vista'] ?? '') !== 'tabla');
$vetsAgrupados = [];
if ($verAgrupadoVet) {
  try {
    $sqlVet = "SELECT v.*,
                      c.IdCita, c.fecha_hora, c.motivo_consulta, c.estatus_cita,
                      m.nombre AS mascota, m.especie
               FROM veterinario v
               LEFT JOIN cita_medica c ON c.IdVeterinario = v.IdVeterinario
               LEFT JOIN mascota m ON m.IdMascota = c.IdMascota
               ORDER BY v.nombre ASC, c.fecha_hora DESC";
    foreach ($db->query($sqlVet)->fetchAll(PDO::FETCH_ASSOC) as $r) {
      $idV = $r['IdVeterinario'];
      if (!isset($vetsAgrupados[$idV])) {
        $vetsAgrupados[$idV] = [
          'info'  => $r,
          'citas' => []
        ];
      }
      if (!empty($r['IdCita'])) {
        $vetsAgrupados[$idV]['citas'][] = $r;
      }
    }
  } catch (PDOException $e) {
    $errorCarga = mensajeError($e);
    $verAgrupadoVet = false;
  }
}

// Listas desplegables: se elige por nombre, no por número de Id
$consultasLookup = [
  'idmascota'     => "SELECT m.IdMascota AS id, CONCAT(m.nombre, ' (', COALESCE(d.nombre, 'sin dueño'), ')') AS etiqueta FROM mascota m LEFT JOIN `dueño` d ON d.IdDueño = m.IdDueño ORDER BY m.nombre",
  'idveterinario' => "SELECT IdVeterinario AS id, CONCAT(nombre, IF(COALESCE(especialidad,'')='', '', CONCAT(' · ', especialidad))) AS etiqueta FROM veterinario ORDER BY nombre",
  'iddueño'       => "SELECT IdDueño AS id, nombre AS etiqueta FROM `dueño` ORDER BY nombre",
  'idcita'        => "SELECT c.IdCita AS id, CONCAT('Cita ', c.IdCita, ' · ', DATE_FORMAT(c.fecha_hora, '%d/%m/%Y %H:%i'), ' · ', COALESCE(m.nombre, '?')) AS etiqueta FROM cita_medica c LEFT JOIN mascota m ON m.IdMascota = c.IdMascota ORDER BY c.fecha_hora DESC",
];
$lookups = [];
foreach ($cols as $c) {
  $k = strtolower($c['Field']);
  if ($c['Field'] !== $pk && isset($consultasLookup[$k])) {
    try { $lookups[$k] = $db->query($consultasLookup[$k])->fetchAll(PDO::FETCH_ASSOC); }
    catch (PDOException $e) { /* si falla, el campo queda como número */ }
  }
}
$JSON = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel | VetControl</title>
<link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com/3.4.17"></script>
<script>
tailwind.config = { theme: { extend: {
  fontFamily: { sans: ['Figtree', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
  colors: { brand: { DEFAULT: '#10B981', dark: '#047857', deep: '#064E3B' },
            mint: { 50: '#F0FDF7', 100: '#DCFCEB', 200: '#BBF7D8' }, ink: { DEFAULT: '#1F2937', soft: '#4B5563' } },
  boxShadow: { soft: '0 10px 30px -12px rgba(6,78,59,.18)' } } } }
</script>
<style>:focus-visible{outline:3px solid #047857;outline-offset:2px}</style>
</head>
<body class="font-sans text-ink bg-mint-50 antialiased min-h-screen">

<header class="bg-white border-b border-mint-100 sticky top-0 z-30">
  <div class="px-5 h-16 flex items-center justify-between">
    <a href="panel.php" class="flex items-center gap-2 font-extrabold text-xl text-brand-deep">
      <span class="w-9 h-9 rounded-xl bg-brand grid place-items-center text-white">
        <svg viewBox="0 0 24 24" class="w-5 h-5" fill="currentColor" aria-hidden="true"><ellipse cx="5.5" cy="10" rx="2" ry="2.6"/><ellipse cx="9.5" cy="5.5" rx="2" ry="2.6"/><ellipse cx="14.5" cy="5.5" rx="2" ry="2.6"/><ellipse cx="18.5" cy="10" rx="2" ry="2.6"/><path d="M12 11c-3 0-6 3.2-6 6 0 1.8 1.4 3 3 3 1.2 0 2-.6 3-.6s1.8.6 3 .6c1.6 0 3-1.2 3-3 0-2.8-3-6-6-6z"/></svg>
      </span>VetControl
    </a>
    <div class="flex items-center gap-3">
      <div class="text-right leading-tight hidden sm:block">
        <p class="font-bold text-sm"><?= h($nombre) ?></p>
        <p class="text-xs text-ink-soft"><?= h($rol) ?></p>
      </div>
      <a href="logout.php" class="text-sm font-bold border-2 border-brand text-brand-dark hover:bg-mint-100 rounded-full px-4 py-1.5">Cerrar sesión</a>
    </div>
  </div>
</header>

<div class="md:flex">
  <nav class="md:w-64 md:min-h-[calc(100vh-4rem)] bg-white md:border-r border-b md:border-b-0 border-mint-100 p-3 flex md:flex-col gap-1 overflow-x-auto" aria-label="Menú principal">
    <?php
    echo tituloMenu('Registros');
    foreach ($tablas as $k => $etq) {
      if (isset($visibles[$k])) echo itemMenu('?t=' . urlencode($k), $etq, $k === $obj, $iconosTabla[$k]);
    }
    if ($vistas) {
      echo tituloMenu('Análisis');
      echo itemMenu('?t=reportes', 'Reportes y alertas', $verReportes || isset($vistas[$obj]), $iconoReportes);
    }
    if ($esAdmin) {
      echo tituloMenu('Administración');
      echo itemMenu('usuarios.php', 'Usuarios', false, $iconoUsuarios);
    }
    ?>
  </nav>

  <main class="flex-1 p-5 md:p-8 min-w-0">
<?php if ($verReportes): ?>
    <h1 class="text-2xl md:text-3xl font-extrabold text-brand-deep">Reportes y alertas</h1>
    <p class="text-sm text-ink-soft mt-1">Consultas listas para usar sobre tus pacientes y citas.</p>
    <div class="mt-6 grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
      <?php foreach ($vistas as $k => $etq): ?>
      <a href="?t=<?= urlencode($k) ?>" class="group bg-white rounded-3xl shadow-soft border border-mint-100 p-6 hover:border-brand hover:-translate-y-0.5 transition">
        <span class="w-12 h-12 rounded-2xl bg-mint-100 text-brand-dark grid place-items-center">
          <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iconoReportes ?></svg>
        </span>
        <h2 class="mt-4 font-extrabold text-lg"><?= h($etq) ?></h2>
        <p class="mt-1 text-sm text-ink-soft leading-relaxed"><?= h($infoVistas[$k][1] ?? 'Reporte de consulta.') ?></p>
        <span class="mt-4 inline-block text-sm font-bold text-brand-dark group-hover:underline">Abrir reporte</span>
      </a>
      <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php if (isset($vistas[$obj])): ?>
      <a href="?t=reportes" class="inline-block mb-3 text-sm font-bold text-brand-dark hover:underline">← Volver a reportes</a>
    <?php endif; ?>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <h1 class="text-2xl md:text-3xl font-extrabold text-brand-deep"><?= h($visibles[$obj] ?? 'Sin acceso') ?></h1>
        <p class="text-sm text-ink-soft mt-1"><?= count($filas) ?> registros<?= count($filas) === 200 ? ' (se muestran los primeros 200)' : '' ?><?= (!$insertable && !$editable && !$borrable) ? ' · Solo lectura' : '' ?></p>
      </div>
      <div class="flex gap-2">
        <?php if (!$verCalendario): ?><input id="buscar" type="search" placeholder="Buscar en la tabla" class="rounded-full border border-gray-300 px-4 py-2 text-sm w-48 focus:border-brand focus:ring-2 focus:ring-brand/30 outline-none"><?php endif; ?>
        <?php if ($insertable): ?><button id="btnNuevo" class="bg-brand hover:bg-brand-dark text-white font-bold text-sm px-5 py-2 rounded-full shadow-soft">Agregar registro</button><?php endif; ?>
      </div>
    </div>

    <?php if ($flash): ?>
      <p class="mt-4 rounded-xl px-4 py-3 text-sm font-semibold <?= $flash[0] === 'ok' ? 'bg-mint-100 text-brand-deep' : 'bg-red-50 text-red-700' ?>" role="alert"><?= h($flash[1]) ?></p>
    <?php endif; ?>
    <?php if ($errorCarga): ?>
      <p class="mt-4 rounded-xl px-4 py-3 text-sm font-semibold bg-red-50 text-red-700" role="alert"><?= h($errorCarga) ?></p>
    <?php endif; ?>

    <?php if ($verTarjetas): ?>
    <div class="mt-5 flex gap-2 text-sm font-bold">
      <span class="px-4 py-1.5 rounded-full bg-brand text-white">Tarjetas</span>
      <a href="?t=mascota&vista=tabla" class="px-4 py-1.5 rounded-full border-2 border-brand text-brand-dark hover:bg-mint-100">Ver como tabla</a>
    </div>
    <div class="mt-5 grid sm:grid-cols-2 xl:grid-cols-3 gap-5">
      <?php foreach ($tarjetas as $m): ?>
      <article data-tarjeta class="bg-white rounded-3xl shadow-soft border border-mint-100 p-5 flex items-center gap-4">
     <div class="relative shrink-0">
          <div class="w-20 h-20 rounded-full bg-mint-100 grid place-items-center overflow-hidden">
            <?php if (!empty($m['foto_v'])): ?>
              <img src="foto.php?id=<?= (int)$m['IdMascota'] ?>&v=<?= (int)$m['foto_v'] ?>" alt="Foto de <?= h($m['nombre']) ?>" class="w-full h-full object-cover" loading="lazy">
            <?php else: ?><?= ilustracion($m['especie']) ?><?php endif; ?>
          </div>
          <?php if ($puedeFoto): ?>
          <label class="absolute -bottom-1 -right-1 w-8 h-8 rounded-full bg-brand hover:bg-brand-dark text-white grid place-items-center cursor-pointer shadow-soft" title="Cambiar foto">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 8a2 2 0 0 1 2-2h2l2-2h6l2 2h2a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><circle cx="12" cy="13" r="3.5"/></svg>
            <input type="file" accept="image/*" class="sr-only" data-foto="<?= (int)$m['IdMascota'] ?>" aria-label="Cambiar foto de <?= h($m['nombre']) ?>">
          </label>
          <?php endif; ?>
        </div>
        <div class="min-w-0">
          <p class="font-extrabold text-lg truncate"><?= h($m['nombre']) ?></p>
          <p class="text-sm text-ink-soft truncate"><?= h($m['especie']) ?><?= $m['raza'] ? ' · ' . h($m['raza']) : '' ?></p>
          <p class="text-sm text-ink-soft truncate">Dueño: <?= h($m['dueno'] ?? '—') ?></p>
          <span class="inline-block mt-1.5 text-xs font-bold bg-mint-100 text-brand-dark rounded-full px-3 py-1"><?= h($m['sexo']) ?></span>
          <?php if (($m['estatus'] ?? '') === 'En clínica'): ?>
          <span class="inline-block mt-1.5 text-xs font-bold bg-amber-100 text-amber-800 rounded-full px-3 py-1">● En clínica</span>
          <?php endif; ?>
          <?php if ($puedeFicha): ?>
          <a href="mascota.php?id=<?= (int)$m['IdMascota'] ?>" class="block mt-2 text-sm font-bold text-brand-dark hover:underline">Ver mascota</a>
          <?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
    
    <?php elseif ($verCalendario): ?>
    <div class="mt-5 flex gap-2 text-sm font-bold">
      <span class="px-4 py-1.5 rounded-full bg-brand text-white">Calendario</span>
      <a href="?t=cita_medica&vista=tabla" class="px-4 py-1.5 rounded-full border-2 border-brand text-brand-dark hover:bg-mint-100">Ver como tabla</a>
    </div>
    <div id="cal" class="mt-5"></div>
    <?php if ($obj === 'mascota' || $obj === 'cita_medica' || $obj === 'veterinario'): ?>
    <div class="mt-5 flex gap-2 text-sm font-bold">
      <a href="?t=<?= h($obj) ?>" class="px-4 py-1.5 rounded-full border-2 border-brand text-brand-dark hover:bg-mint-100">
        <?= $obj === 'mascota' ? 'Ver como tarjetas' : ($obj === 'cita_medica' ? 'Ver como calendario' : 'Por veterinario') ?>
      </a>
      <span class="px-4 py-1.5 rounded-full bg-brand text-white">Tabla</span>
    </div>
    <?php endif; ?>
      <?php elseif ($verAgrupadoVet): ?>
    <div class="mt-5 flex gap-2 text-sm font-bold">
      <span class="px-4 py-1.5 rounded-full bg-brand text-white">Por veterinario</span>
      <a href="?t=veterinario&vista=tabla" class="px-4 py-1.5 rounded-full border-2 border-brand text-brand-dark hover:bg-mint-100">Ver como tabla</a>
    </div>

    <div class="mt-5 grid md:grid-cols-2 gap-5">
      <?php foreach ($vetsAgrupados as $idV => $grupo): $v = $grupo['info']; ?>
      <article data-tarjeta class="bg-white rounded-3xl shadow-soft border border-mint-100 p-6 flex flex-col justify-between">
        <div>
          <div class="flex items-start justify-between gap-3 border-b border-mint-100 pb-4">
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <h2 class="font-extrabold text-lg text-brand-deep truncate"><?= h($v['nombre']) ?></h2>
                <?php if (!empty($v['estado'])): ?>
                  <span class="text-xs font-bold rounded-full px-2.5 py-0.5 <?= strtolower($v['estado']) === 'activo' ? 'bg-mint-100 text-brand-dark' : 'bg-gray-200 text-gray-700' ?>">
                    <?= h($v['estado']) ?>
                  </span>
                <?php endif; ?>
              </div>
              <?php if (!empty($v['especialidad'])): ?>
                <span class="inline-block mt-1.5 text-xs font-bold bg-mint-50 text-brand-dark border border-mint-200 rounded-full px-3 py-0.5">
                  <?= h($v['especialidad']) ?>
                </span>
              <?php endif; ?>
              <p class="text-xs text-ink-soft mt-1.5">
                <?= !empty($v['cedula']) ? 'Cédula: ' . h($v['cedula']) . ' · ' : '' ?>
                <?= h($v['telefono'] ?? '') ?>
                <?= !empty($v['correo']) ? ' · ' . h($v['correo']) : '' ?>
              </p>
            </div>
            <span class="shrink-0 text-xs font-extrabold bg-mint-50 text-brand-deep border border-mint-200 rounded-full px-3 py-1">
              <?= count($grupo['citas']) ?> cita(s)
            </span>
          </div>

          <div class="mt-4">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Citas asignadas</p>
            <?php if (empty($grupo['citas'])): ?>
              <p class="text-sm text-ink-soft italic">Sin citas registradas.</p>
            <?php else: ?>
              <ul class="space-y-2 max-h-52 overflow-y-auto pr-1">
                <?php foreach ($grupo['citas'] as $c): ?>
                <li class="rounded-2xl bg-mint-50/70 border border-mint-100 px-3.5 py-2.5 flex items-center justify-between gap-2 text-sm">
                  <div class="min-w-0">
                    <p class="font-bold text-ink truncate">
                      <?= h($c['mascota'] ?? 'Mascota #' . $c['IdMascota']) ?>
                      <?php if (!empty($c['especie'])): ?>
                        <span class="font-normal text-xs text-ink-soft">(<?= h($c['especie']) ?>)</span>
                      <?php endif; ?>
                    </p>
                    <p class="text-xs text-ink-soft truncate">
                      <?= h(fmtCelda($c['fecha_hora'], 'datetime')) ?> · <?= h($c['motivo_consulta']) ?>
                    </p>
                  </div>
                  <span class="shrink-0 text-[11px] font-bold px-2.5 py-0.5 rounded-full
                    <?= $c['estatus_cita'] === 'Programada' ? 'bg-amber-100 text-amber-800' :
                       ($c['estatus_cita'] === 'Finalizada' ? 'bg-mint-100 text-brand-dark' : 'bg-gray-200 text-gray-700') ?>">
                    <?= h($c['estatus_cita']) ?>
                  </span>
                </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>

      <?php if (!$vetsAgrupados && !$errorCarga): ?>
        <p class="text-sm text-ink-soft">Aún no hay veterinarios registrados.</p>
      <?php endif; ?>
    </div> 
    <?php else: ?>
    <?php if ($obj === 'mascota' || $obj === 'cita_medica'): ?>
    <div class="mt-5 flex gap-2 text-sm font-bold">
      <a href="?t=<?= h($obj) ?>" class="px-4 py-1.5 rounded-full border-2 border-brand text-brand-dark hover:bg-mint-100"><?= $obj === 'mascota' ? 'Ver como tarjetas' : 'Ver como calendario' ?></a>
      <span class="px-4 py-1.5 rounded-full bg-brand text-white">Tabla</span>
    </div>
    <?php endif; ?>
    <div class="mt-5 bg-white rounded-3xl shadow-soft border border-mint-100 overflow-x-auto">
      <table class="w-full text-sm" id="tabla">
        <thead class="bg-mint-100 text-brand-deep text-left">
          <tr>
            <?php foreach ($cols as $c): ?><th class="px-4 py-3 font-bold whitespace-nowrap"><?= h($c['Field']) ?></th><?php endforeach; ?>
            <?php if ($editable || $borrable): ?><th class="px-4 py-3 font-bold">Acciones</th><?php endif; ?>
          </tr>
        </thead>
        <tbody class="divide-y divide-mint-100">
          <?php foreach ($filas as $i => $f): ?>
          <tr class="hover:bg-mint-50">
            <?php foreach ($cols as $c): $v = $f[$c['Field']]; ?>
              <td class="px-4 py-3 whitespace-nowrap max-w-xs truncate"><?= $v === null ? '<span class="text-gray-400">—</span>' : h(fmtCelda($v, $c['Type'])) ?></td>
            <?php endforeach; ?>
            <?php if ($editable || $borrable): ?>
            <td class="px-4 py-3 whitespace-nowrap">
              <?php if ($editable): ?><button data-editar="<?= $i ?>" class="font-bold text-brand-dark hover:underline mr-3">Editar</button><?php endif; ?>
              <?php if ($borrable): ?>
              <form method="post" class="inline" onsubmit="return confirm('¿Eliminar este registro?')">
                <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                <input type="hidden" name="accion" value="eliminar">
                <input type="hidden" name="id" value="<?= h($f[$pk]) ?>">
                <button class="font-bold text-red-600 hover:underline">Eliminar</button>
              </form>
              <?php endif; ?>
            </td>
            <?php endif; ?>
          </tr>
          <?php endforeach; ?>
          <?php if (!$filas && !$errorCarga): ?>
          <tr><td class="px-4 py-10 text-center text-ink-soft" colspan="99">Aún no hay registros en esta tabla.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
<?php endif; ?>
  </main>
</div>

<!-- Modal agregar / editar -->
<div id="modal" class="hidden fixed inset-0 z-50 bg-brand-deep/60 backdrop-blur-sm p-4 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modalTitulo">
  <div class="min-h-full grid place-items-center">
    <form method="post" class="w-full max-w-lg bg-white rounded-3xl shadow-2xl p-6 sm:p-8">
      <h2 id="modalTitulo" class="text-xl font-extrabold text-brand-deep"></h2>
      <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
      <input type="hidden" name="accion" value="guardar">
      <input type="hidden" name="modo" id="modo">
      <input type="hidden" name="id" id="rid">
      <div id="campos" class="mt-5 grid sm:grid-cols-2 gap-4"></div>
      <div class="mt-6 flex justify-end gap-3">
        <button type="button" id="cancelar" class="font-bold px-5 py-2.5 rounded-full border-2 border-gray-300 text-ink-soft hover:bg-gray-50">Cancelar</button>
        <button class="font-bold px-6 py-2.5 rounded-full bg-brand hover:bg-brand-dark text-white shadow-soft">Guardar</button>
      </div>
    </form>
  </div>
</div>

<script>
const COLS = <?= json_encode($cols, $JSON) ?>, ROWS = <?= json_encode($verCalendario ? $citasCal : $filas, $JSON) ?>, PK = <?= json_encode($pk, $JSON) ?>,
      LOOK = <?= json_encode($lookups, $JSON) ?>, TABLA = <?= json_encode($obj, $JSON) ?>, CAL = <?= json_encode($verCalendario) ?>,
      PUEDE_AGREGAR = <?= json_encode($insertable) ?>, PUEDE_EDITAR = <?= json_encode($editable) ?>;
const $ = (s) => document.querySelector(s), modal = $('#modal');
const cls = 'w-full rounded-xl border border-gray-300 px-3 py-2.5 focus:border-brand focus:ring-2 focus:ring-brand/30 outline-none';

const ESTATUS = ['Programada', 'Finalizada', 'Cancelada'];
const MOTIVOS = ['Consulta general', 'Vacunación', 'Desparasitación', 'Limpieza dental', 'Revisión de seguimiento',
                 'Alergia o problemas de piel', 'Baño y estética', 'Cirugía', 'Urgencia'];

function etiqueta(c) {
  if (c.Field === PK) return 'N.º de registro';
  const esp = { idmascota: 'Mascota', idveterinario: 'Veterinario', iddueño: 'Dueño', idcita: 'Cita', fecha_hora: 'Fecha y hora',
                motivo_consulta: 'Motivo de la consulta', estatus_cita: 'Estado de la cita',
                correo: 'Correo electrónico', cedula: 'Cédula profesional' };
  const k = c.Field.toLowerCase();
  if (esp[k]) return esp[k];
  const s = c.Field.replace(/_/g, ' ');
  return s.charAt(0).toUpperCase() + s.slice(1);
}
function selectCon(opciones, valor, vacio) {
  const el = document.createElement('select');
  el.add(new Option(vacio, ''));
  opciones.forEach(([v, t]) => el.add(new Option(t, v)));
  if (valor != null && valor !== '' && ![...el.options].some(o => o.value === String(valor))) el.add(new Option(valor, valor));
  if (valor != null) el.value = String(valor);
  return el;
}
function campoMotivo(c, valor, lab) {
  const wrap = document.createElement('div'); wrap.className = 'sm:col-span-2';
  const sel = selectCon([...MOTIVOS.map(x => [x, x]), ['__otro', 'Otro…']], null, 'Elige un motivo…');
  const otro = document.createElement('input'); otro.type = 'text'; otro.placeholder = 'Escribe el motivo';
  const fin = document.createElement('input'); fin.type = 'hidden'; fin.name = 'f[' + c.Field + ']';
  sel.className = cls; otro.className = cls + ' mt-2'; sel.required = c.Null === 'NO';
  if (valor) { if (MOTIVOS.includes(valor)) sel.value = valor; else { sel.value = '__otro'; otro.value = valor; } }
  const sync = () => { const o = sel.value === '__otro'; otro.hidden = !o; otro.required = o; fin.value = o ? otro.value : sel.value; };
  sel.addEventListener('change', sync); otro.addEventListener('input', sync); sync();
  wrap.append(lab, sel, otro, fin); return wrap;
}

function campo(c, valor, nuevo) {
  const t = c.Type.toLowerCase(), auto = c.Extra.includes('auto_increment'), clave = c.Field.toLowerCase();
  const lab = document.createElement('label'); lab.className = 'block text-sm font-bold mb-1.5'; lab.textContent = etiqueta(c);
  if (TABLA === 'cita_medica' && clave === 'motivo_consulta') return campoMotivo(c, valor, lab);
  const wrap = document.createElement('div');
  let el;
  const lk = LOOK[clave];
  if (c.Field !== PK && lk) {
    el = selectCon(lk.map(r => [r.id, r.etiqueta]), valor, 'Elige una opción…');
  } else if (TABLA === 'cita_medica' && clave === 'estatus_cita') {
    el = selectCon(ESTATUS.map(x => [x, x]), valor ?? (nuevo ? 'Programada' : null), 'Elige un estado…');
  } else if (t.startsWith('enum')) {
    el = document.createElement('select');
    el.add(new Option('', ''));
    (t.match(/'([^']*)'/g) || []).forEach(o => { o = o.slice(1, -1); el.add(new Option(o, o)); });
  } else if (t.includes('text')) { el = document.createElement('textarea'); el.rows = 3; }
  else { el = document.createElement('input');
    el.type = /^(datetime|timestamp)/.test(t) ? 'datetime-local' : t.startsWith('date') ? 'date' : /int|decimal|float|double/.test(t) ? 'number' : 'text';
    if (el.type === 'number') el.step = 'any'; }
  el.className = cls; el.name = 'f[' + c.Field + ']';
    if (clave === 'correo') el.type = 'email';
    if (clave === 'cedula') { el.inputMode = 'numeric'; el.pattern = '[0-9]{7,8}'; el.title = '7 u 8 dígitos'; }
  if (valor != null) el.value = el.type === 'datetime-local' ? String(valor).replace(' ', 'T').slice(0, 16) : valor;
  if (nuevo && c.Null === 'NO' && c.Default === null && !auto) el.required = true;
  if (c.Field === PK && (!nuevo || auto)) { el.readOnly = true; el.className += ' bg-gray-100'; el.placeholder = nuevo ? 'Automático' : ''; if (el.tagName === 'SELECT') el.disabled = true; }
  wrap.append(lab, el); return wrap;
}
function abrir(fila, pre) {
  const nuevo = !fila;
  $('#modalTitulo').textContent = nuevo ? 'Agregar registro' : 'Editar registro';
  $('#modo').value = nuevo ? 'insert' : 'update';
  $('#rid').value = nuevo ? '' : fila[PK];
  const cont = $('#campos'); cont.innerHTML = '';
  COLS.forEach(c => cont.append(campo(c, nuevo ? (pre?.[c.Field] ?? null) : fila[c.Field], nuevo)));
  modal.classList.remove('hidden'); document.body.classList.add('overflow-hidden');
  const first = cont.querySelector('input:not([readonly]):not([type=hidden]),select,textarea'); if (first) first.focus();
}
function cerrar() { modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }
$('#btnNuevo')?.addEventListener('click', () => abrir(null));
document.querySelectorAll('[data-editar]').forEach(b => b.addEventListener('click', () => abrir(ROWS[b.dataset.editar])));

/* ---------- Calendario de citas ---------- */
if (CAL && $('#cal')) {
  const MESES = ['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
  const DIAS = ['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'];
  const PALETA = [['#D1FAE5','#065F46'],['#DBEAFE','#1E40AF'],['#FEF3C7','#92400E'],['#FCE7F3','#9D174D'],
                  ['#EDE9FE','#5B21B6'],['#FFEDD5','#9A3412'],['#CFFAFE','#155E75'],['#FEE2E2','#991B1B']];
  const ESTILO = { Programada: ['#DCFCEB','#047857'], Finalizada: ['#E5E7EB','#4B5563'], Cancelada: ['#FEE2E2','#B91C1C'] };
  const pad = n => String(n).padStart(2, '0');
  const esc = s => String(s ?? '').replace(/[&<>"']/g, ch => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const hora12 = (hm, corta) => { const [h, m] = hm.split(':').map(Number); const n = (h % 12 || 12) + ':' + pad(m);
    return corta ? n + (h >= 12 ? 'p' : 'a') : n + ' ' + (h >= 12 ? 'p. m.' : 'a. m.'); };

  const citas = ROWS.map((r, i) => ({ ...r, i })).filter(r => r.fecha_hora).map(r => {
    const [f, hm] = String(r.fecha_hora).split(' ');
    return { ...r, fecha: f, hora: (hm || '00:00').slice(0, 5), vet: String(r.IdVeterinario) };
  });
  const vets = [...new Set(citas.map(c => c.vet))].sort((a, b) => a - b);
  const nombreVet = {}; citas.forEach(c => nombreVet[c.vet] = c.veterinario || 'Sin veterinario');
  const color = v => PALETA[vets.indexOf(v) % PALETA.length];

  const d = new Date(), hoy = d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
  const base = citas.some(c => c.fecha.slice(0, 7) === hoy.slice(0, 7)) ? hoy
             : (citas.find(c => c.fecha >= hoy) || citas[citas.length - 1] || { fecha: hoy }).fecha;
  let [Y, M] = base.slice(0, 7).split('-').map(Number); M -= 1;
  let sel = base;
  const root = $('#cal');

  function dibujar() {
    const offset = (new Date(Y, M, 1).getDay() + 6) % 7, dim = new Date(Y, M + 1, 0).getDate();
    const total = Math.ceil((offset + dim) / 7) * 7, porDia = {};
    citas.forEach(c => (porDia[c.fecha] ||= []).push(c));
    Object.values(porDia).forEach(l => l.sort((a, b) => a.hora.localeCompare(b.hora)));

    let h = '<div class="flex flex-wrap items-center justify-between gap-3">'
      + '<div class="flex items-center gap-2">'
      + '<button type="button" data-nav="-1" class="w-9 h-9 rounded-full border-2 border-brand text-brand-dark font-bold hover:bg-mint-100" aria-label="Mes anterior">‹</button>'
      + '<h2 class="text-xl font-extrabold text-brand-deep w-44 text-center capitalize">' + MESES[M] + ' ' + Y + '</h2>'
      + '<button type="button" data-nav="1" class="w-9 h-9 rounded-full border-2 border-brand text-brand-dark font-bold hover:bg-mint-100" aria-label="Mes siguiente">›</button>'
      + '<button type="button" data-nav="hoy" class="ml-2 px-4 py-1.5 rounded-full text-sm font-bold bg-mint-100 text-brand-dark hover:bg-mint-200">Hoy</button></div>'
      + '<div class="flex flex-wrap gap-2">' + vets.map(v => '<span class="rounded-full px-3 py-1 text-xs font-bold" style="background:' + color(v)[0] + ';color:' + color(v)[1] + '">' + esc(nombreVet[v]) + '</span>').join('') + '</div></div>';

    h += '<div class="mt-4 bg-white rounded-3xl shadow-soft border border-mint-100 overflow-hidden">'
      + '<div class="grid grid-cols-7 bg-mint-100 text-brand-deep text-xs font-bold text-center">' + DIAS.map(x => '<div class="py-2">' + x + '</div>').join('') + '</div>'
      + '<div class="grid grid-cols-7">';
    for (let i = 0; i < total; i++) {
      const n = i - offset + 1;
      if (n < 1 || n > dim) { h += '<div class="min-h-[4.5rem] md:min-h-[7rem] bg-gray-50 border-b border-r border-mint-100"></div>'; continue; }
      const f = Y + '-' + pad(M + 1) + '-' + pad(n), l = porDia[f] || [];
      const esHoy = f === hoy, esSel = f === sel;
      h += '<button type="button" data-dia="' + f + '" class="min-h-[4.5rem] md:min-h-[7rem] p-1.5 text-left flex flex-col gap-1 border-b border-r border-mint-100 hover:bg-mint-50 ' + (esSel ? 'bg-mint-50 ring-2 ring-inset ring-brand' : 'bg-white') + '">'
        + '<span class="text-xs font-bold ' + (esHoy ? 'bg-brand text-white rounded-full w-6 h-6 grid place-items-center' : 'text-ink-soft') + '">' + n + '</span>'
        + l.slice(0, 3).map(c => '<span class="hidden md:block truncate rounded-md px-1.5 py-0.5 text-[11px] font-semibold" style="background:' + color(c.vet)[0] + ';color:' + color(c.vet)[1]
            + (c.estatus_cita === 'Finalizada' ? ';opacity:.6' : '') + (c.estatus_cita === 'Cancelada' ? ';text-decoration:line-through;opacity:.6' : '') + '">' + hora12(c.hora, true) + ' ' + esc(c.mascota) + '</span>').join('')
        + (l.length > 3 ? '<span class="hidden md:block text-[11px] font-bold text-ink-soft">+' + (l.length - 3) + ' más</span>' : '')
        + (l.length ? '<span class="md:hidden flex flex-wrap gap-0.5">' + l.slice(0, 4).map(c => '<i class="w-2 h-2 rounded-full" style="background:' + color(c.vet)[1] + '"></i>').join('') + '</span>' : '')
        + '</button>';
    }
    h += '</div></div>';

    const [yy, mm, dd] = sel.split('-').map(Number);
    const titulo = new Date(yy, mm - 1, dd).toLocaleDateString('es-MX', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const lista = porDia[sel] || [];
    h += '<div class="mt-6 flex flex-wrap items-center justify-between gap-3"><h3 class="text-lg font-extrabold text-brand-deep capitalize">' + esc(titulo) + '</h3>'
      + (PUEDE_AGREGAR ? '<button type="button" data-nueva="' + sel + '" class="bg-brand hover:bg-brand-dark text-white font-bold text-sm px-5 py-2 rounded-full shadow-soft">Agregar cita este día</button>' : '') + '</div>';
    h += lista.length ? '<div class="mt-3 space-y-3">' + lista.map(c => {
      const e = ESTILO[c.estatus_cita] || ESTILO.Programada;
      return '<div class="flex flex-wrap items-center gap-4 bg-white rounded-2xl border border-mint-100 shadow-soft p-4" style="border-left:6px solid ' + color(c.vet)[1] + '">'
        + '<div class="w-24 shrink-0 font-extrabold">' + hora12(c.hora) + '</div>'
        + '<div class="min-w-0 flex-1"><p class="font-bold">' + esc(c.mascota || 'Mascota sin nombre') + ' <span class="font-normal text-ink-soft">· ' + esc(c.motivo_consulta) + '</span></p>'
        + '<p class="mt-1 flex flex-wrap gap-2 text-xs font-bold"><span class="rounded-full px-3 py-1" style="background:' + color(c.vet)[0] + ';color:' + color(c.vet)[1] + '">' + esc(c.veterinario || 'Sin veterinario') + '</span>'
        + '<span class="rounded-full px-3 py-1" style="background:' + e[0] + ';color:' + e[1] + '">' + esc(c.estatus_cita) + '</span></p></div>'
        + (PUEDE_EDITAR ? '<button type="button" data-editar-cal="' + c.i + '" class="font-bold text-brand-dark hover:underline">Editar</button>' : '')
        + '</div>';
    }).join('') + '</div>' : '<p class="mt-3 text-sm text-ink-soft bg-white rounded-2xl border border-mint-100 p-4">No hay citas este día.</p>';
    root.innerHTML = h;
  }

  root.addEventListener('click', e => {
    const b = e.target.closest('[data-dia],[data-nav],[data-editar-cal],[data-nueva]'); if (!b) return;
    if (b.dataset.editarCal !== undefined) return abrir(ROWS[b.dataset.editarCal]);
    if (b.dataset.nueva) return abrir(null, { fecha_hora: b.dataset.nueva + 'T09:00' });
    if (b.dataset.dia) sel = b.dataset.dia;
    else if (b.dataset.nav === 'hoy') { [Y, M] = hoy.slice(0, 7).split('-').map(Number); M -= 1; sel = hoy; }
    else { M += Number(b.dataset.nav); if (M < 0) { M = 11; Y--; } if (M > 11) { M = 0; Y++; } sel = Y + '-' + pad(M + 1) + '-01'; }
    dibujar();
  });
  dibujar();
}
  const CSRF = <?= json_encode($_SESSION['csrf']) ?>;
async function subirFoto(id, archivo) {
  const img = await new Promise((ok, no) => { const i = new Image(); i.onload = () => ok(i); i.onerror = () => no(new Error('No se pudo leer la imagen. Prueba con una foto JPG o PNG.')); i.src = URL.createObjectURL(archivo); });
  const L = Math.min(img.width, img.height), S = 320, c = document.createElement('canvas'); c.width = c.height = S;
  c.getContext('2d').drawImage(img, (img.width - L) / 2, (img.height - L) / 2, L, L, 0, 0, S, S);
  const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.85));
  const fd = new FormData(); fd.append('csrf', CSRF); fd.append('id', id); fd.append('accion', 'subir'); fd.append('foto', blob, 'foto.jpg');
  const j = await (await fetch('foto.php', { method: 'POST', body: fd })).json();
  if (!j.ok) throw new Error(j.error || 'No se pudo subir la foto.');
}
document.querySelectorAll('[data-foto]').forEach(inp => inp.addEventListener('change', async () => {
  const f = inp.files[0]; if (!f) return;
  try { await subirFoto(inp.dataset.foto, f); location.reload(); }
  catch (e) { alert(e.message || 'No se pudo subir la foto.'); inp.value = ''; }
}));
$('#cancelar').addEventListener('click', cerrar);
document.addEventListener('keydown', e => { if (e.key === 'Escape') cerrar(); });

$('#buscar')?.addEventListener('input', e => {
  const q = e.target.value.toLowerCase();
  document.querySelectorAll('#tabla tbody tr').forEach(tr => tr.hidden = q && !tr.textContent.toLowerCase().includes(q));
  document.querySelectorAll('[data-tarjeta]').forEach(t => t.style.display = (q && !t.textContent.toLowerCase().includes(q)) ? 'none' : '');
});
</script>
</body>
</html>
