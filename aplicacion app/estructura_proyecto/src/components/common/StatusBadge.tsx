import React from 'react';
import { View, Text, StyleSheet, ViewStyle } from 'react-native';
import { colors } from '../../theme/colors';
import { spacing, borderRadius } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { EstadoViaje, ESTADOS_VIAJE } from '../../constants/estados';

interface StatusBadgeProps {
  status: EstadoViaje | string;
  style?: ViewStyle;
}

export const StatusBadge: React.FC<StatusBadgeProps> = ({ status, style }) => {
  const getStatusStyles = () => {
    switch (status) {
      case ESTADOS_VIAJE.PROGRAMADO:
        return {
          bg: colors.status.programado.bg,
          text: colors.status.programado.text,
          border: colors.status.programado.border,
          dotColor: colors.status.programado.text,
        };
      case ESTADOS_VIAJE.EN_CURSO:
        return {
          bg: colors.status.enCurso.bg,
          text: colors.status.enCurso.text,
          border: colors.status.enCurso.border,
          dotColor: colors.status.enCurso.text,
        };
      case ESTADOS_VIAJE.SUSPENDIDO:
        return {
          bg: colors.status.suspendido.bg,
          text: colors.status.suspendido.text,
          border: colors.status.suspendido.border,
          dotColor: colors.status.suspendido.text,
        };
      case ESTADOS_VIAJE.FINALIZADO:
        return {
          bg: colors.status.finalizado.bg,
          text: colors.status.finalizado.text,
          border: colors.status.finalizado.border,
          dotColor: colors.status.finalizado.text,
        };
      case ESTADOS_VIAJE.CANCELADO:
        return {
          bg: colors.status.cancelado.bg,
          text: colors.status.cancelado.text,
          border: colors.status.cancelado.border,
          dotColor: colors.status.cancelado.text,
        };
      default:
        return {
          bg: colors.input,
          text: colors.textSecondary,
          border: colors.border,
          dotColor: colors.textSecondary,
        };
    }
  };

  const statusStyle = getStatusStyles();

  return (
    <View
      style={[
        styles.badge,
        {
          backgroundColor: statusStyle.bg,
          borderColor: statusStyle.border,
        },
        style,
      ]}
    >
      <View style={[styles.dot, { backgroundColor: statusStyle.dotColor }]} />
      <Text style={[styles.text, { color: statusStyle.text }]}>
        {status.toUpperCase()}
      </Text>
    </View>
  );
};

const styles = StyleSheet.create({
  badge: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingHorizontal: spacing.sm + 2,
    paddingVertical: spacing.xs,
    borderRadius: borderRadius.full,
    borderWidth: 1,
    alignSelf: 'flex-start',
  },
  dot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    marginRight: spacing.xs + 2,
  },
  text: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    letterSpacing: 0.5,
  },
});
