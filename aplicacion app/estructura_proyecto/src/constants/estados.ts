// Estados de viaje sincronizados con core/Config.php de SGET
export const ESTADOS_VIAJE = {
  PROGRAMADO: 'Programado',
  EN_CURSO: 'En curso',
  SUSPENDIDO: 'Suspendido',
  FINALIZADO: 'Finalizado',
  CANCELADO: 'Cancelado',
} as const;

export type EstadoViaje = (typeof ESTADOS_VIAJE)[keyof typeof ESTADOS_VIAJE];

export const ESTADOS_LISTA: EstadoViaje[] = [
  ESTADOS_VIAJE.PROGRAMADO,
  ESTADOS_VIAJE.EN_CURSO,
  ESTADOS_VIAJE.SUSPENDIDO,
  ESTADOS_VIAJE.FINALIZADO,
  ESTADOS_VIAJE.CANCELADO,
];
