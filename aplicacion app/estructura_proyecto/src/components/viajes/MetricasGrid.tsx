import React from 'react';
import { View, Text, StyleSheet } from 'react-native';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { Ionicons } from '@expo/vector-icons';
import { MetricasFlota } from '../../types/viaje.types';

interface MetricasGridProps {
  metricas: MetricasFlota;
}

export const MetricasGrid: React.FC<MetricasGridProps> = ({ metricas }) => {
  return (
    <View style={styles.container}>
      <View style={styles.sectionHeader}>
        <Text style={styles.sectionTitle}>MÉTRICAS DE FLOTA</Text>
        <View style={styles.todayBadge}>
          <View style={styles.todayDot} />
          <Text style={styles.todayText}>Hoy</Text>
        </View>
      </View>

      <View style={styles.grid}>
        {/* Programados */}
        <View style={styles.metricCard}>
          <View style={styles.cardTop}>
            <View style={[styles.iconWrapper, { backgroundColor: colors.status.programado.bg }]}>
              <Ionicons name="calendar-outline" size={20} color={colors.status.programado.text} />
            </View>
            <View style={[styles.tagBadge, { backgroundColor: colors.status.programado.bg }]}>
              <Text style={[styles.tagText, { color: colors.status.programado.text }]}>Plan</Text>
            </View>
          </View>
          <Text style={styles.countText}>{metricas.programados}</Text>
          <Text style={styles.labelText}>Programados</Text>
        </View>

        {/* En curso */}
        <View style={styles.metricCard}>
          <View style={styles.cardTop}>
            <View style={[styles.iconWrapper, { backgroundColor: colors.status.enCurso.bg }]}>
              <Ionicons name="bus-outline" size={20} color={colors.status.enCurso.text} />
            </View>
            <View style={[styles.tagBadge, { backgroundColor: colors.status.enCurso.bg }]}>
              <Text style={[styles.tagText, { color: colors.status.enCurso.text }]}>Activo</Text>
            </View>
          </View>
          <Text style={styles.countText}>{metricas.enCurso}</Text>
          <Text style={styles.labelText}>En curso</Text>
        </View>

        {/* Suspendidos */}
        <View style={styles.metricCard}>
          <View style={styles.cardTop}>
            <View style={[styles.iconWrapper, { backgroundColor: colors.status.suspendido.bg }]}>
              <Ionicons name="pause-circle-outline" size={20} color={colors.status.suspendido.text} />
            </View>
            <View style={[styles.tagBadge, { backgroundColor: colors.status.suspendido.bg }]}>
              <Text style={[styles.tagText, { color: colors.status.suspendido.text }]}>Pausa</Text>
            </View>
          </View>
          <Text style={styles.countText}>{metricas.suspendidos}</Text>
          <Text style={styles.labelText}>Suspendidos</Text>
        </View>

        {/* Finalizados */}
        <View style={styles.metricCard}>
          <View style={styles.cardTop}>
            <View style={[styles.iconWrapper, { backgroundColor: colors.status.finalizado.bg }]}>
              <Ionicons name="flag-outline" size={20} color={colors.status.finalizado.text} />
            </View>
            <View style={[styles.tagBadge, { backgroundColor: colors.status.finalizado.bg }]}>
              <Text style={[styles.tagText, { color: colors.status.finalizado.text }]}>Éxito</Text>
            </View>
          </View>
          <Text style={styles.countText}>{metricas.finalizados}</Text>
          <Text style={styles.labelText}>Finalizados</Text>
        </View>

        {/* Cancelados */}
        <View style={styles.metricCard}>
          <View style={styles.cardTop}>
            <View style={[styles.iconWrapper, { backgroundColor: colors.status.cancelado.bg }]}>
              <Ionicons name="close-circle-outline" size={20} color={colors.status.cancelado.text} />
            </View>
            <View style={[styles.tagBadge, { backgroundColor: colors.status.cancelado.bg }]}>
              <Text style={[styles.tagText, { color: colors.status.cancelado.text }]}>0%</Text>
            </View>
          </View>
          <Text style={styles.countText}>{metricas.cancelados}</Text>
          <Text style={styles.labelText}>Cancelados</Text>
        </View>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  container: {
    marginBottom: spacing.xl,
  },
  sectionHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  sectionTitle: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.textSecondary,
    letterSpacing: 0.8,
  },
  todayBadge: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  todayDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: colors.success,
    marginRight: 4,
  },
  todayText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.semibold,
    color: colors.textSecondary,
  },
  grid: {
    flexDirection: 'row',
    flexWrap: 'wrap',
    justifyContent: 'space-between',
  },
  metricCard: {
    width: '48%',
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
    marginBottom: spacing.md,
    ...shadows.card,
  },
  cardTop: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.sm,
  },
  iconWrapper: {
    width: 36,
    height: 36,
    borderRadius: borderRadius.md,
    alignItems: 'center',
    justifyContent: 'center',
  },
  tagBadge: {
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.full,
  },
  tagText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
  },
  countText: {
    fontSize: typography.sizes.xl,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginBottom: 2,
  },
  labelText: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    fontWeight: typography.weights.medium,
  },
});
