import React, { useState, useCallback } from 'react';
import { View, Text, StyleSheet, TouchableOpacity, ActivityIndicator } from 'react-native';
import { useNavigation, useFocusEffect } from '@react-navigation/native';
import { BottomTabNavigationProp } from '@react-navigation/bottom-tabs';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { Header } from '../../components/navigation/Header';
import { MetricasGrid } from '../../components/viajes/MetricasGrid';
import { ViajeCard } from '../../components/viajes/ViajeCard';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { apiService } from '../../services/api';
import { Viaje, MetricasFlota } from '../../types/viaje.types';
import { MainTabParamList, RootStackParamList } from '../../types/navigation.types';
import { Ionicons } from '@expo/vector-icons';

type NavigationProp = BottomTabNavigationProp<MainTabParamList, 'Inicio'>;
type RootNavProp = NativeStackNavigationProp<RootStackParamList>;

export const DashboardScreen: React.FC = () => {
  const navigation = useNavigation<NavigationProp>();
  const rootNavigation = useNavigation<RootNavProp>();
  const [viajes, setViajes] = useState<Viaje[]>([]);
  const [metricas, setMetricas] = useState<MetricasFlota>({
    programados: 0,
    enCurso: 0,
    suspendidos: 0,
    finalizados: 0,
    cancelados: 0,
  });
  const [cargando, setCargando] = useState(true);

  const cargarDashboard = useCallback(async (silencioso = false) => {
    if (!silencioso) setCargando(true);
    try {
      const lista = await apiService.getViajes();
      setViajes(lista);
      setMetricas(apiService.calcularMetricas(lista));
    } catch (e) {
      console.warn('[DashboardScreen] Error al cargar viajes reales:', e);
    } finally {
      if (!silencioso) setCargando(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      cargarDashboard(false);
      const timer = setInterval(() => {
        cargarDashboard(true);
      }, 15000);
      return () => clearInterval(timer);
    }, [cargarDashboard])
  );

  const handleIrAViajes = () => {
    navigation.navigate('Viajes');
  };

  const handleNuevoViaje = () => {
    rootNavigation.navigate('CrearViaje');
  };

  const handleVerDetalle = (id_via: number) => {
    rootNavigation.navigate('DetalleViaje', { id_via });
  };

  return (
    <ScreenContainer>
      {/* Encabezado Principal SGET */}
      <Header />

      {/* Cuadrícula 2x2 de Métricas de Flota */}
      <MetricasGrid metricas={metricas} />

      {/* Acciones Rápidas */}
      <View style={styles.sectionContainer}>
        <View style={styles.sectionHeader}>
          <Ionicons name="flash" size={16} color={colors.warning} />
          <Text style={styles.sectionTitle}>Acciones rápidas</Text>
        </View>

        {/* Botón Primario: Programar nuevo viaje */}
        <TouchableOpacity
          activeOpacity={0.85}
          onPress={handleNuevoViaje}
          style={styles.primaryActionButton}
        >
          <View style={styles.actionButtonLeft}>
            <View style={styles.actionIconBadge}>
              <Ionicons name="add" size={22} color={colors.primary} />
            </View>
            <Text style={styles.primaryActionText}>Programar nuevo viaje</Text>
          </View>
          <Ionicons name="arrow-forward" size={20} color="#FFFFFF" />
        </TouchableOpacity>

        {/* Botón Secundario: Consultar viajes y despacho */}
        <TouchableOpacity
          activeOpacity={0.85}
          onPress={handleIrAViajes}
          style={styles.secondaryActionButton}
        >
          <View style={styles.actionButtonLeft}>
            <View style={styles.secondaryIconBadge}>
              <Ionicons name="search" size={18} color={colors.primary} />
            </View>
            <Text style={styles.secondaryActionText}>Consultar viajes y despacho</Text>
          </View>
          <Ionicons name="chevron-forward" size={18} color={colors.textSecondary} />
        </TouchableOpacity>
      </View>

      {/* Sección: Viajes Recientes */}
      <View style={styles.sectionContainer}>
        <View style={styles.recentHeader}>
          <Text style={styles.recentTitle}>Viajes recientes</Text>
          <TouchableOpacity activeOpacity={0.7} onPress={handleIrAViajes} style={styles.viewAllButton}>
            <Text style={styles.viewAllText}>Ver todos</Text>
            <Ionicons name="arrow-forward" size={14} color={colors.primary} />
          </TouchableOpacity>
        </View>

        {/* Renderiza los viajes más recientes */}
        {cargando ? (
          <ActivityIndicator size="small" color={colors.primary} style={{ marginVertical: spacing.lg }} />
        ) : viajes.length > 0 ? (
          viajes.slice(0, 2).map((viaje) => (
            <ViajeCard
              key={viaje.id_via}
              viaje={viaje}
              onPressDetalle={handleVerDetalle}
            />
          ))
        ) : (
          <Text style={{ color: colors.textSecondary, fontSize: typography.sizes.sm }}>
            No hay viajes registrados en la base de datos.
          </Text>
        )}
      </View>
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  sectionContainer: {
    marginBottom: spacing.xl,
  },
  sectionHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  sectionTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginLeft: 6,
  },
  primaryActionButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: colors.primary,
    borderRadius: borderRadius.md,
    paddingHorizontal: spacing.lg,
    paddingVertical: spacing.md + 2,
    marginBottom: spacing.sm,
    ...shadows.card,
  },
  actionButtonLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  actionIconBadge: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: '#FFFFFF',
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.md,
  },
  primaryActionText: {
    color: '#FFFFFF',
    fontSize: typography.sizes.base,
    fontWeight: typography.weights.bold,
  },
  secondaryActionButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    backgroundColor: colors.surface,
    borderRadius: borderRadius.md,
    paddingHorizontal: spacing.lg,
    paddingVertical: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  secondaryIconBadge: {
    width: 32,
    height: 32,
    borderRadius: 16,
    backgroundColor: colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.md,
  },
  secondaryActionText: {
    color: colors.text,
    fontSize: typography.sizes.base,
    fontWeight: typography.weights.semibold,
  },
  recentHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  recentTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  viewAllButton: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  viewAllText: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.primary,
    marginRight: 4,
  },
});
