const { execFileSync } = require('child_process');
const os = require('os');
const path = require('path');

const chrome = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const perfil = path.join(os.tmpdir(), 'sget-edicion-' + process.pid);
const base = process.argv[2] || 'http://127.0.0.1:8899';
let dom = '';
try {
  dom = execFileSync(chrome, [
    '--headless=new', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage',
    '--host-resolver-rules=MAP * 127.0.0.1, EXCLUDE 127.0.0.1, EXCLUDE cdn.tailwindcss.com',
    `--user-data-dir=${perfil}`, '--virtual-time-budget=30000', '--dump-dom',
    `${base}/pruebas/_edicion_probe.html`
  ], { maxBuffer: 64 * 1024 * 1024, stdio: ['ignore', 'pipe', 'ignore'] }).toString();
} catch (error) {
  dom = String(error.stdout || '');
  console.error('No se pudo ejecutar Chrome headless:', error.message);
}

const resultado = [...dom.matchAll(/EDICION_START\s*([\s\S]*?)\s*EDICION_END/g)].pop();
if (!resultado) {
  console.error(dom.slice(-2500));
  process.exit(2);
}
console.log(resultado[1]);
const fallos = Number((resultado[1].match(/FALLOS=(\d+)/) || [])[1] || '0');
process.exit(fallos ? 1 : 0);
