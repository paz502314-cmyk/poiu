export const colors = {
  // Colores principales de DESIGN.md
  primary: '#079FE3',
  primaryDark: '#057DB3',
  primaryLight: '#EBF6FC',
  text: '#111827',
  textSecondary: '#64748B',
  background: '#F5F8FC',
  surface: '#FFFFFF',
  border: '#E5EAF1',
  input: '#F1F4FA',

  // Colores de estado
  success: '#10B981',
  successLight: '#E8F8F2',
  warning: '#F59E0B',
  warningLight: '#FEF6EB',
  danger: '#EF4444',
  dangerLight: '#FEECEC',

  // Estados de viaje (asociación directa con DESIGN.md §3.2)
  status: {
    programado: {
      text: '#079FE3',
      bg: '#EBF6FC',
      border: '#BAE6FD',
    },
    enCurso: {
      text: '#10B981',
      bg: '#E8F8F2',
      border: '#A7F3D0',
    },
    suspendido: {
      text: '#7C3AED',
      bg: '#F3E8FF',
      border: '#DDD6FE',
    },
    finalizado: {
      text: '#D97706',
      bg: '#FEF6EB',
      border: '#FDE68A',
    },
    cancelado: {
      text: '#EF4444',
      bg: '#FEECEC',
      border: '#FECACA',
    },
  },
} as const;

export type Colors = typeof colors;
