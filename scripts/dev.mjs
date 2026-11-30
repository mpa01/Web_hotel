/**
 * AI Hotels · arranque en local con un solo comando: `npm run dev`
 *
 * Qué hace, en orden:
 *   1. Comprueba Node y busca el PHP de Laragon (o PHP_BINARY / el PATH).
 *   2. Comprueba que PHP tiene las extensiones necesarias.
 *   3. La primera vez: instala las dependencias de Laravel con el Composer
 *      incluido en tools/, crea backend/.env y genera la clave de la app.
 *   4. Crea la base de datos si falta, ejecuta migraciones y carga datos
 *      de prueba (comando `php artisan app:install`). MySQL debe estar
 *      arrancado en Laragon («Iniciar todo»).
 *   5. Instala las dependencias del frontend si faltan (cuando exista).
 *   6. Arranca el backend (http://127.0.0.1:8000) y el frontend
 *      (http://localhost:5173) a la vez. Ctrl+C para todo.
 *
 * Opciones: `npm run db:reset` (= --fresh) borra la base de datos y la recrea.
 *
 * No usa dependencias externas: solo módulos de Node.
 */
import { spawn, spawnSync } from 'node:child_process';
import { copyFileSync, existsSync, readdirSync, readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const ROOT = join(dirname(fileURLToPath(import.meta.url)), '..');
const BACKEND = join(ROOT, 'backend');
const FRONTEND = join(ROOT, 'frontend');
const COMPOSER = join(ROOT, 'tools', 'composer.phar');
// Carpeta de Laragon: C:\laragon por defecto, o la indicada en LARAGON_ROOT.
const LARAGON = process.env.LARAGON_ROOT || 'C:\\laragon';
const IS_WINDOWS = process.platform === 'win32';
const FRESH = process.argv.includes('--fresh');
// `npm test`: solo ejecuta los tests del backend (no toca MySQL ni arranca servidores).
const TEST = process.argv.includes('--test');

const BACKEND_URL = 'http://127.0.0.1:8000';
const FRONTEND_URL = 'http://localhost:5173';

// Extensiones de PHP que necesitan Laravel y Composer.
const REQUIRED_EXTENSIONS = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'tokenizer', 'ctype', 'dom'];

/* ---------- Utilidades de salida por consola ---------- */

const color = (code) => (text) => `\x1b[${code}m${text}\x1b[0m`;
const pink = color('95');
const green = color('32');
const yellow = color('33');
const red = color('31');
const bold = color('1');

const step = (text) => console.log(`\n${pink('▸')} ${bold(text)}`);
const ok = (text) => console.log(`  ${green('✓')} ${text}`);
const warn = (text) => console.log(`  ${yellow('!')} ${text}`);

/** Muestra un error con sus posibles soluciones y termina. */
function fail(message, hints = []) {
  console.error(`\n${red('✗ ' + message)}`);
  for (const hint of hints) console.error(`  · ${hint}`);
  console.error('');
  process.exit(1);
}

/** Ejecuta un comando mostrando su salida; si falla, termina con un mensaje. */
function run(command, args, cwd, errorMessage, hints = []) {
  const result = needsShell(command)
    ? spawnSync(shellLine(command, args), { cwd, stdio: 'inherit', shell: true })
    : spawnSync(command, args, { cwd, stdio: 'inherit' });
  if (result.status !== 0) fail(errorMessage, hints);
}

/** En Windows, npm es un .cmd y necesita ejecutarse a través de la shell. */
function needsShell(command) {
  return IS_WINDOWS && command === 'npm';
}

/**
 * Con shell, Node pide el comando en una sola línea (pasar args aparte está
 * desaconsejado). Los argumentos son fijos de este script, sin datos del usuario.
 */
function shellLine(command, args) {
  return [command, ...args].join(' ');
}

/* ---------- 1. Node y PHP ---------- */

function checkNode() {
  const major = Number(process.versions.node.split('.')[0]);
  if (major < 20) {
    fail(`Tienes Node ${process.versions.node} y hace falta la versión 20 o superior.`, [
      'Descarga la versión LTS desde https://nodejs.org y vuelve a abrir VS Code.',
    ]);
  }
  ok(`Node ${process.versions.node}`);
}

/** ¿La versión es PHP 8.2 o superior? */
function isSupportedPhp(version) {
  const [major, minor] = version.split('.').map(Number);
  return major > 8 || (major === 8 && minor >= 2);
}

/**
 * Devuelve los php.exe de Laragon: primero el que está activo en Laragon
 * (usr/laragon.ini → [php] Version) y después el resto, del más nuevo al más antiguo.
 */
function laragonPhpCandidates() {
  const phpDir = join(LARAGON, 'bin', 'php');
  if (!existsSync(phpDir)) return [];

  // Versión elegida en el menú de Laragon (PHP → Versión).
  let active = null;
  const ini = join(LARAGON, 'usr', 'laragon.ini');
  if (existsSync(ini)) {
    const section = readFileSync(ini, 'utf8').split(/\[php\]/i)[1] ?? '';
    active = section.match(/^\s*Version\s*=\s*(.+?)\s*$/m)?.[1] ?? null;
  }

  // Ordena las carpetas por número de versión, de mayor a menor.
  const versionOf = (dir) => (dir.match(/\d+\.\d+\.\d+/)?.[0] ?? '0.0.0').split('.').map(Number);
  const dirs = readdirSync(phpDir)
    .filter((dir) => dir.toLowerCase().startsWith('php'))
    .sort((a, b) => {
      const [va, vb] = [versionOf(a), versionOf(b)];
      return vb[0] - va[0] || vb[1] - va[1] || vb[2] - va[2];
    });
  if (active && dirs.includes(active)) dirs.unshift(...dirs.splice(dirs.indexOf(active), 1));

  return dirs.map((dir) => join(phpDir, dir, 'php.exe')).filter((bin) => existsSync(bin));
}

/**
 * Busca un PHP 8.2+ que funcione: variable PHP_BINARY, Laragon o el PATH.
 * Si encuentra un PHP antiguo (por ejemplo, el 8.1 de Laragon), sigue buscando.
 */
function findPhp() {
  const candidates = [process.env.PHP_BINARY, ...(IS_WINDOWS ? laragonPhpCandidates() : []), 'php'];

  let oldest = null;
  for (const bin of candidates.filter(Boolean)) {
    const result = spawnSync(bin, ['-r', 'echo PHP_VERSION;'], { encoding: 'utf8' });
    if (result.status === 0 && result.stdout) {
      const found = { bin, version: result.stdout.trim() };
      if (isSupportedPhp(found.version)) return found;
      oldest ??= found;
    }
  }

  // Solo hay PHP antiguos: checkPhp() explicará que hay que actualizar.
  if (oldest) return oldest;

  fail('No se encuentra PHP.', [
    'Instala Laragon (https://laragon.org) en C:\\laragon: incluye PHP y MySQL.',
    'Si Laragon está en otra carpeta, indícala con la variable LARAGON_ROOT (o la ruta de php.exe con PHP_BINARY).',
  ]);
}

function checkPhp() {
  const php = findPhp();
  if (!isSupportedPhp(php.version)) {
    fail(`Tienes PHP ${php.version} y Laravel 12 necesita PHP 8.2 o superior.`, [
      'En Laragon: menú PHP → Versión → elige una 8.2 o superior.',
    ]);
  }
  ok(`PHP ${php.version} (${php.bin})`);

  const modules = spawnSync(php.bin, ['-m'], { encoding: 'utf8' }).stdout.toLowerCase().split(/\r?\n/);
  const needed = [...REQUIRED_EXTENSIONS];
  // zip solo hace falta para que Composer descargue las dependencias la primera vez.
  if (!existsSync(join(BACKEND, 'vendor', 'autoload.php'))) needed.push('zip');
  // Los tests usan una base de datos SQLite en memoria.
  if (TEST) needed.push('pdo_sqlite');

  const missing = needed.filter((ext) => !modules.includes(ext));
  if (missing.length > 0) {
    const ini = spawnSync(php.bin, ['-r', 'echo php_ini_loaded_file();'], { encoding: 'utf8' }).stdout.trim();
    fail(`A PHP le faltan estas extensiones: ${missing.join(', ')}`, [
      'En Laragon: menú PHP → Extensiones → marca las que faltan. O, a mano:',
      `Abre el archivo de configuración de PHP: ${ini || 'php.ini'}`,
      ...missing.map((ext) => `Busca la línea ";extension=${ext}" y borra el ";" del principio.`),
      'Guarda el archivo y vuelve a ejecutar npm run dev.',
    ]);
  }
  ok('Extensiones de PHP correctas');

  return php.bin;
}

/* ---------- 2. Backend: dependencias, .env y base de datos ---------- */

function setupBackend(php) {
  const firstRun = !existsSync(join(BACKEND, '.env'));
  if (firstRun) {
    copyFileSync(join(BACKEND, '.env.example'), join(BACKEND, '.env'));
    ok('Creado backend/.env (configuración local)');
  }

  if (!existsSync(join(BACKEND, 'vendor', 'autoload.php'))) {
    step('Instalando dependencias de Laravel (solo la primera vez, tarda unos minutos)…');
    run(php, [COMPOSER, 'install', '--no-interaction', '--prefer-dist', '--no-progress'], BACKEND,
      'No se pudieron instalar las dependencias de Laravel.', [
        'Comprueba tu conexión a internet y vuelve a intentarlo.',
      ]);
  }
  ok('Dependencias de Laravel instaladas');

  // Genera la clave de cifrado si todavía está vacía en .env.
  if (/^APP_KEY=\s*$/m.test(readFileSync(join(BACKEND, '.env'), 'utf8'))) {
    run(php, ['artisan', 'key:generate', '--ansi'], BACKEND, 'No se pudo generar la clave de la aplicación.');
  }

  step(FRESH ? 'Recreando la base de datos desde cero…' : 'Preparando la base de datos…');
  run(php, ['artisan', 'app:install', ...(FRESH ? ['--fresh'] : [])], BACKEND,
    'No se pudo preparar la base de datos.', [
      'Abre Laragon y pulsa «Iniciar todo» para arrancar MySQL.',
      'Si otro MySQL o MariaDB ocupa el puerto 3306, páralo antes (services.msc).',
      'Si tu MySQL tiene contraseña, ponla en DB_PASSWORD dentro de backend/.env.',
    ]);
}

/* ---------- 3. Frontend ---------- */

function hasFrontend() {
  return existsSync(join(FRONTEND, 'package.json'));
}

function setupFrontend() {
  if (!hasFrontend()) {
    warn('El frontend todavía no existe (llega en la fase 3): solo se arranca el backend.');
    return;
  }
  if (!existsSync(join(FRONTEND, 'node_modules'))) {
    step('Instalando dependencias del frontend (solo la primera vez)…');
    run('npm', ['install', '--no-audit', '--no-fund'], FRONTEND, 'No se pudieron instalar las dependencias del frontend.', [
      'Comprueba tu conexión a internet y vuelve a intentarlo.',
    ]);
  }
  ok('Dependencias del frontend instaladas');
}

/* ---------- 4. Arrancar los servidores ---------- */

const children = [];

/** Lanza un proceso y antepone una etiqueta de color a cada línea de su salida. */
function launch(label, paint, command, args, cwd) {
  const child = needsShell(command)
    ? spawn(shellLine(command, args), { cwd, shell: true, env: process.env })
    : spawn(command, args, { cwd, env: process.env });
  const prefix = paint(`[${label}]`);
  const pipe = (stream, out) => {
    let buffer = '';
    stream.on('data', (chunk) => {
      buffer += chunk.toString();
      const lines = buffer.split(/\r?\n/);
      buffer = lines.pop();
      for (const line of lines) if (line.trim()) out.write(`${prefix} ${line}\n`);
    });
  };
  pipe(child.stdout, process.stdout);
  pipe(child.stderr, process.stderr);
  child.on('exit', (code) => {
    if (!shuttingDown) {
      console.error(red(`\n${label} se ha detenido (código ${code}). Parando todo…`));
      shutdown(code ?? 1);
    }
  });
  children.push(child);
}

let shuttingDown = false;

/** Para todos los procesos hijos (en Windows hay que matar el árbol completo). */
function shutdown(code = 0) {
  if (shuttingDown) return;
  shuttingDown = true;
  for (const child of children) {
    if (child.exitCode !== null) continue;
    if (IS_WINDOWS) spawnSync('taskkill', ['/pid', String(child.pid), '/T', '/F'], { stdio: 'ignore' });
    else child.kill('SIGTERM');
  }
  process.exit(code);
}

process.on('SIGINT', () => shutdown(0));
process.on('SIGTERM', () => shutdown(0));

function startServers(php) {
  step('Arrancando servidores…');
  launch('backend', pink, php, ['artisan', 'serve', '--host=127.0.0.1', '--port=8000'], BACKEND);
  if (hasFrontend()) launch('frontend', color('36'), 'npm', ['run', 'dev'], FRONTEND);

  const url = hasFrontend() ? FRONTEND_URL : BACKEND_URL;
  const banner = [
    '',
    bold(pink('  ☀  AI Hotels está en marcha')),
    '',
    `  Web:      ${bold(url)}`,
    hasFrontend() ? `  API:      ${BACKEND_URL}` : `  Estado:   ${BACKEND_URL}  (fase 1: solo backend)`,
    '',
    '  Verlo dentro de VS Code: Ctrl+Shift+P → «Simple Browser: Show» → pega la dirección de arriba.',
    '  (O Ctrl+clic en la dirección para abrirla en tu navegador.)',
    '',
    '  Para parar: Ctrl+C',
    '',
  ];
  // Espera un momento para que el banner salga después de los mensajes de arranque.
  setTimeout(() => console.log(banner.join('\n')), 2500);
}

/* ---------- Programa principal ---------- */

/** `npm test`: instala dependencias si faltan y ejecuta los tests del backend. */
function runTests(php) {
  if (!existsSync(join(BACKEND, 'vendor', 'autoload.php'))) {
    step('Instalando dependencias de Laravel (solo la primera vez)…');
    run(php, [COMPOSER, 'install', '--no-interaction', '--prefer-dist', '--no-progress'], BACKEND,
      'No se pudieron instalar las dependencias de Laravel.', ['Comprueba tu conexión a internet y vuelve a intentarlo.']);
  }
  step('Ejecutando los tests del backend…');
  const result = spawnSync(php, ['artisan', 'test'], { cwd: BACKEND, stdio: 'inherit' });
  process.exit(result.status ?? 1);
}

console.log(bold(pink(TEST ? '\n☀  AI Hotels · tests' : '\n☀  AI Hotels · arranque en local')));
step('Comprobando requisitos…');
checkNode();
const php = checkPhp();
if (!existsSync(COMPOSER)) fail('Falta tools/composer.phar. Vuelve a descargar el proyecto completo.');

if (TEST) runTests(php);

setupBackend(php);
setupFrontend();
startServers(php);
