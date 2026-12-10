/*
 * pruebas/calificaciones-visual.js
 * -----------------------------------------------------------------------------
 * Verifica que las acciones de calificación ya no estén en los paneles
 * del pasajero y que el servicio/API existente se conserve.
 *
 * Uso:
 *     node pruebas/calificaciones-visual.js
 * -----------------------------------------------------------------------------
 */
const fs = require('fs');

let ok = 0, fallos = 0;
function check(t, c, d = '') {
    if (c) { ok++; console.log('  [OK]    ' + t); }
    else { fallos++; console.log('  [FALLA] ' + t + (d ? ' -> ' + d : '')); }
}

/* --------------------------------------------------------------------------
   1) Estructura
   -------------------------------------------------------------------------- */
console.log('\n=== Acciones de calificación del pasajero retiradas ===');
check('Existe services/CalificacionService.php', fs.existsSync('services/CalificacionService.php'));
check('El bootstrap lo carga', /CalificacionService\.php/.test(fs.readFileSync('core/bootstrap.php', 'utf8')));
check('El API expone el módulo calificacion',
      /case 'calificacion'/.test(fs.readFileSync('api/index.php', 'utf8')));

for (const pagina of ['Pasajero/pasajero.php', 'Pasajero/historial_pasajero.php']) {
    const src = fs.readFileSync(pagina, 'utf8');
    check(pagina + ' ya no muestra acciones para calificar',
          !/modalCalificar|>\s*Calificar\s*<\/button>|Calificar este viaje/.test(src));
}
check('El servicio notifica al conductor', /notificarCalificacion/.test(fs.readFileSync('services/CalificacionService.php', 'utf8')));

console.log('\n' + '='.repeat(64));
console.log(' RESULTADO: ' + ok + ' correctas, ' + fallos + ' fallidas');
console.log('='.repeat(64) + '\n');
process.exit(fallos ? 1 : 0);
