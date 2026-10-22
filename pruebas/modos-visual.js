const { execFileSync } = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');
const chrome = 'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe';
const perfil = path.join(os.tmpdir(), 'sget-modos-' + process.pid);
const base = process.argv[2] || 'http://127.0.0.1:8899';
let output = '';
try {
  output = execFileSync(chrome, [
    '--headless=new', '--disable-gpu', '--no-sandbox', '--disable-dev-shm-usage',
    '--host-resolver-rules=MAP * 127.0.0.1, EXCLUDE 127.0.0.1, EXCLUDE cdn.tailwindcss.com',
    `--user-data-dir=${perfil}`, '--virtual-time-budget=40000', '--dump-dom',
    `${base}/pruebas/_modo_probe.html`
  ], { maxBuffer: 64 * 1024 * 1024, stdio: ['ignore', 'pipe', 'ignore'] }).toString();
} catch (e) {
  output = String(e.stdout || '');
  console.error('No se pudo ejecutar Chrome headless:', e.message);
}
const matches = [...output.matchAll(/MODE_START\s*([\s\S]*?)\s*MODE_END/g)];
const match = matches[matches.length - 1];
if (!match) {
  console.error(output.slice(-2500));
  process.exit(2);
}
console.log(match[1]);
const failures = Number((match[1].match(/FALLOS=(\d+)/) || [])[1] || '0');
process.exit(failures ? 1 : 0);
