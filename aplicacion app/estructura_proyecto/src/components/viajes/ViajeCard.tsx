import React from 'react';
import { View, Text, StyleSheet, TouchableOpacity } from 'react-native';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { StatusBadge } from '../common/StatusBadge';
import { Viaje } from '../../types/viaje.types';
import { formatCurrency, formatDate, formatTime } from '../../utils/formatters';
import { Ionicons } from '@expo/vector-icons';

interface ViajeCardProps {
  viaje: Viaje;
  onPressDetalle?: (id_via: number) => void;
}

export const ViajeCard: React.FC<ViajeCardProps> = ({ viaje, onPressDetalle }) => {
  return (
    <View style={styles.cardContainer}>
      {/* Cabecera superior: ID, Fecha/Hora, Estado */}
      <View style={styles.headerRow}>
        <View style={styles.idBadge}>
          <Text style={styles.idText}>#{viaje.id_via}</Text>
        </View>

        <View style={styles.timeWrapper}>
          <Ionicons name="time-outline" size={14} color={colors.textSecondary} />
          <Text style={styles.timeText} numberOfLines={1}>
            {formatDate(viaje.fec_via)} • {formatTime(viaje.hor_sal_via)}
            {viaje.hor_lleg_via ? ` → ${formatTime(viaje.hor_lleg_via)}` : ''}
          </Text>
        </View>

        <StatusBadge status={viaje.est_via} />
      </View>

      {/* Recorrido / Ruta */}
      <View style={styles.routeRow}>
        <View style={styles.routeIconWrapper}>
          <Ionicons name="navigate-outline" size={18} color={colors.primary} />
        </View>
        <Text style={styles.routeName} numberOfLines={2}>
          {viaje.ruta.ori_rut} → {viaje.ruta.des_rut}
        </Text>
      </View>

      {/* Caja de Recursos Asignados */}
      <View style={styles.resourcesBox}>
        {/* Conductor */}
        <View style={styles.resourceItem}>
          <Ionicons name="person-outline" size={14} color={colors.textSecondary} />
          <View style={styles.resourceTextWrapper}>
            <Text style={styles.resourceLabel}>Conductor</Text>
            <Text style={styles.resourceValue} numberOfLines={1}>
              {viaje.conductor.nom_usu}
            </Text>
          </View>
        </View>

        {/* Vehículo */}
        <View style={styles.resourceItem}>
          <Ionicons name="bus-outline" size={14} color={colors.textSecondary} />
          <View style={styles.resourceTextWrapper}>
            <Text style={styles.resourceLabel}>Vehículo</Text>
            <Text style={styles.resourceValue} numberOfLines={1}>
              {viaje.vehiculo.pla_veh}
            </Text>
          </View>
        </View>

        {/* Cupos */}
        <View style={styles.resourceItem}>
          <Ionicons name="people-outline" size={14} color={colors.textSecondary} />
          <View style={styles.resourceTextWrapper}>
            <Text style={styles.resourceLabel}>Cupos</Text>
            <Text style={styles.resourceValue} numberOfLines={1}>
              {viaje.cup_tot} puestos
            </Text>
          </View>
        </View>
      </View>

      {/* Fila Inferior: Tarifa y Botón de Acción */}
      <View style={styles.footerRow}>
        <View>
          <Text style={styles.tarifaLabel}>TARIFA BASE</Text>
          <Text style={styles.tarifaValue}>{formatCurrency(viaje.val_via)}</Text>
        </View>

        <TouchableOpacity
          activeOpacity={0.75}
          onPress={() => onPressDetalle && onPressDetalle(viaje.id_via)}
          style={styles.detailButton}
        >
          <Text style={styles.detailButtonText}>Ver detalle</Text>
          <Ionicons name="chevron-forward" size={16} color={colors.primary} />
        </TouchableOpacity>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  cardContainer: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.lg,
    borderWidth: 1,
    borderColor: colors.border,
    marginBottom: spacing.md,
    ...shadows.card,
  },
  headerRow: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: spacing.md,
  },
  idBadge: {
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.sm,
  },
  idText: {
    color: colors.primary,
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
  },
  timeWrapper: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
    marginHorizontal: spacing.sm,
  },
  timeText: {
    color: colors.textSecondary,
    fontSize: typography.sizes.xs,
    marginLeft: 4,
    fontWeight: typography.weights.medium,
  },
  routeRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  routeIconWrapper: {
    marginRight: spacing.sm,
  },
  routeName: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    flex: 1,
  },
  resourcesBox: {
    backgroundColor: colors.input,
    borderRadius: borderRadius.md,
    padding: spacing.md,
    flexDirection: 'row',
    justifyContent: 'space-between',
    marginBottom: spacing.md,
  },
  resourceItem: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
  },
  resourceTextWrapper: {
    marginLeft: 6,
  },
  resourceLabel: {
    fontSize: 10,
    color: colors.textSecondary,
    textTransform: 'uppercase',
    fontWeight: typography.weights.medium,
  },
  resourceValue: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  footerRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingTop: spacing.xs,
    borderTopWidth: 1,
    borderTopColor: colors.border,
  },
  tarifaLabel: {
    fontSize: 10,
    fontWeight: typography.weights.bold,
    color: colors.textSecondary,
    letterSpacing: 0.5,
  },
  tarifaValue: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  detailButton: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm,
    borderRadius: borderRadius.full,
  },
  detailButtonText: {
    color: colors.primary,
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    marginRight: 2,
  },
});
