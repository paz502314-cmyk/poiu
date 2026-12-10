import React, { useState, useEffect, useRef } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ScrollView,
  TouchableOpacity,
  ActivityIndicator,
  RefreshControl,
  LayoutChangeEvent,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { AuthStackParamList } from '../../types/navigation.types';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { Button } from '../../components/common/Button';
import { apiService, LandingStats, ViajePublico } from '../../services/api';
import { formatCurrency, formatDate, formatTime } from '../../utils/formatters';
import { Ionicons } from '@expo/vector-icons';

type NavigationProp = NativeStackNavigationProp<AuthStackParamList, 'Welcome'>;

export const WelcomeScreen: React.FC = () => {
  const navigation = useNavigation<NavigationProp>();
  const scrollRef = useRef<any>(null);
  const [viajesY, setViajesY] = useState(0);

  const [stats, setStats] = useState<LandingStats | null>(null);
  const [viajes, setViajes] = useState<ViajePublico[]>([]);
  const [cargando, setCargando] = useState(true);
  const [refrescando, setRefrescando] = useState(false);
  const [errorConexion, setErrorConexion] = useState(false);

  const cargarDatos = async (mostrarCargando = true) => {
    if (mostrarCargando) setCargando(true);
    setErrorConexion(false);
    try {
      const [resStats, resViajes] = await Promise.all([
        apiService.getLandingStats(),
        apiService.getLandingViajes(),
      ]);
      setStats(resStats);
      setViajes(resViajes);
    } catch {
      setErrorConexion(true);
    } finally {
      setCargando(false);
      setRefrescando(false);
    }
  };

  useEffect(() => {
    cargarDatos();
  }, []);

  const onRefresh = () => {
    setRefrescando(true);
    cargarDatos(false);
  };

  const handleIrALogin = () => {
    navigation.navigate('Login');
  };

  const handleScrollAViajes = () => {
    scrollRef.current?.scrollTo({
      y: viajesY > 0 ? viajesY - 20 : 450,
      animated: true,
    });
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <ScrollView
        ref={scrollRef}
        showsVerticalScrollIndicator={false}
        contentContainerStyle={styles.scrollContent}
        refreshControl={
          <RefreshControl
            refreshing={refrescando}
            onRefresh={onRefresh}
            colors={[colors.primary]}
            tintColor={colors.primary}
          />
        }
      >
        {/* ============================================================== */}
        {/* ENCABEZADO INSTITUCIONAL                                        */}
        {/* ============================================================== */}
        <View style={styles.topHeader}>
          <View style={styles.brandRow}>
            <View style={styles.logoBadge}>
              <Ionicons name="bus" size={24} color={colors.primary} />
            </View>
            <View>
              <Text style={styles.brandName}>SGET Móvil</Text>
              <Text style={styles.brandTagline}>Sistema de Gestión de Transporte</Text>
            </View>
          </View>

          <TouchableOpacity
            activeOpacity={0.8}
            onPress={handleIrALogin}
            style={styles.headerLoginBtn}
          >
            <Ionicons name="log-in-outline" size={16} color={colors.primary} />
            <Text style={styles.headerLoginBtnText}>Acceso</Text>
          </TouchableOpacity>
        </View>

        {/* ============================================================== */}
        {/* SECCIÓN HERO                                                   */}
        {/* ============================================================== */}
        <View style={styles.heroCard}>
          <View style={styles.heroBadge}>
            <Ionicons name="shield-checkmark" size={14} color={colors.primary} />
            <Text style={styles.heroBadgeText}>Plataforma Líder en Transporte</Text>
          </View>

          <Text style={styles.heroTitle}>Viaja Seguro y Monitorea tu Flota</Text>

          <Text style={styles.heroDescription}>
            Consulta información de rutas y viajes disponibles a través de la plataforma integral
            de SGET.
          </Text>

          <View style={styles.heroActionsRow}>
            <Button
              title="Iniciar sesión"
              onPress={handleIrALogin}
              icon={<Ionicons name="key-outline" size={18} color="#FFFFFF" />}
              style={styles.heroLoginBtn}
            />

            <TouchableOpacity
              activeOpacity={0.8}
              onPress={handleScrollAViajes}
              style={styles.heroExploreBtn}
            >
              <Ionicons name="bus-outline" size={18} color={colors.primary} />
              <Text style={styles.heroExploreBtnText}>Ver viajes disponibles</Text>
            </TouchableOpacity>
          </View>
        </View>

        {/* ============================================================== */}
        {/* SECCIÓN DE ESTADÍSTICAS EN VIVO (BASE DE DATOS REAL)            */}
        {/* ============================================================== */}
        <View style={styles.statsSection}>
          <View style={styles.sectionHeaderRow}>
            <Text style={styles.sectionOverline}>DATOS OFICIALES DE FLOTA</Text>
            <TouchableOpacity onPress={() => cargarDatos(true)} style={styles.reloadBtn}>
              <Ionicons name="sync-outline" size={14} color={colors.textSecondary} />
              <Text style={styles.reloadBtnText}>En vivo</Text>
            </TouchableOpacity>
          </View>

          {cargando && !stats ? (
            <View style={styles.loadingBox}>
              <ActivityIndicator size="small" color={colors.primary} />
              <Text style={styles.loadingText}>Consultando base de datos SGET...</Text>
            </View>
          ) : errorConexion && !stats ? (
            <View style={styles.errorBox}>
              <Ionicons name="cloud-offline-outline" size={24} color={colors.warning} />
              <Text style={styles.errorBoxTitle}>Conectando con el servidor</Text>
              <Text style={styles.errorBoxText}>
                No se pudo consultar el backend en XAMPP. Verifica que Apache esté encendido.
              </Text>
              <TouchableOpacity onPress={() => cargarDatos(true)} style={styles.retryBtn}>
                <Text style={styles.retryBtnText}>Reintentar consulta</Text>
              </TouchableOpacity>
            </View>
          ) : (
            <View style={styles.statsGrid}>
              {/* Tarjeta 1: Rutas Activas */}
              <View style={styles.statCard}>
                <View style={[styles.statIconBadge, { backgroundColor: colors.primaryLight }]}>
                  <Ionicons name="map-outline" size={22} color={colors.primary} />
                </View>
                <Text style={styles.statNumber}>{stats?.rutas_activas ?? 0}</Text>
                <Text style={styles.statLabel}>Rutas activas</Text>
                <Text style={styles.statSub}>Cobertura intermunicipal</Text>
              </View>

              {/* Tarjeta 2: Viajes Publicados */}
              <View style={styles.statCard}>
                <View
                  style={[
                    styles.statIconBadge,
                    { backgroundColor: (stats?.viajes_publicados ?? 0) > 0 ? '#DCFCE7' : '#F1F5F9' },
                  ]}
                >
                  <Ionicons
                    name="calendar-outline"
                    size={22}
                    color={(stats?.viajes_publicados ?? 0) > 0 ? colors.success : colors.textSecondary}
                  />
                </View>
                <Text style={styles.statNumber}>{stats?.viajes_publicados ?? 0}</Text>
                <Text style={styles.statLabel}>Viajes publicados</Text>
                <Text style={styles.statSub}>Salidas programadas</Text>
              </View>
            </View>
          )}
        </View>

        {/* ============================================================== */}
        {/* SECCIÓN VIAJES DISPONIBLES                                     */}
        {/* ============================================================== */}
        <View
          style={styles.viajesSection}
          onLayout={(e: LayoutChangeEvent) => setViajesY(e.nativeEvent.layout.y)}
        >
          <View style={styles.viajesSectionHeader}>
            <View style={styles.badgeSalidas}>
              <View style={styles.salidasDot} />
              <Text style={styles.badgeSalidasText}>SALIDAS PROGRAMADAS</Text>
            </View>
            <Text style={styles.viajesTitle}>Viajes Disponibles Ahora</Text>
            <Text style={styles.viajesSubtitle}>
              Información de frecuencias y asignación de flota intermunicipal en tiempo real.
            </Text>
          </View>

          {viajes.length > 0 ? (
            viajes.map((viaje) => (
              <View key={viaje.id_via} style={styles.viajeCard}>
                {/* Cabecera de la tarjeta: ID y Horario */}
                <View style={styles.viajeCardHeader}>
                  <View style={styles.viajeIdBadge}>
                    <Text style={styles.viajeIdText}>#{viaje.id_via}</Text>
                  </View>
                  <View style={styles.viajeHorarioWrapper}>
                    <Ionicons name="time-outline" size={14} color={colors.textSecondary} />
                    <Text style={styles.viajeHorarioText}>
                      {formatDate(viaje.fec_via)} • {formatTime(viaje.hor_sal_via)}
                    </Text>
                  </View>
                  <View style={styles.viajeEstadoPill}>
                    <Text style={styles.viajeEstadoText}>{viaje.est_via.toUpperCase()}</Text>
                  </View>
                </View>

                {/* Recorrido */}
                <View style={styles.viajeRutaRow}>
                  <Ionicons name="navigate-circle" size={20} color={colors.primary} />
                  <Text style={styles.viajeRutaText}>
                    {viaje.ruta.ori_rut} → {viaje.ruta.des_rut}
                  </Text>
                </View>

                {/* Recursos y Cupos */}
                <View style={styles.viajeInfoGrid}>
                  {viaje.vehiculo ? (
                    <View style={styles.viajeInfoCol}>
                      <Ionicons name="bus-outline" size={14} color={colors.textSecondary} />
                      <Text style={styles.viajeInfoLabel}>Vehículo</Text>
                      <Text style={styles.viajeInfoValue} numberOfLines={1}>
                        {viaje.vehiculo.pla_veh} ({viaje.vehiculo.mode_veh})
                      </Text>
                    </View>
                  ) : null}

                  <View style={styles.viajeInfoCol}>
                    <Ionicons name="people-outline" size={14} color={colors.textSecondary} />
                    <Text style={styles.viajeInfoLabel}>Cupos disponibles</Text>
                    <Text style={styles.viajeInfoValue}>
                      {viaje.cup_dis} / {viaje.cup_tot} puestos
                    </Text>
                  </View>
                </View>

                {/* Tarifa Footer */}
                <View style={styles.viajeCardFooter}>
                  <View>
                    <Text style={styles.tarifaLabel}>TARIFA OFICIAL</Text>
                    <Text style={styles.tarifaValue}>{formatCurrency(viaje.val_via)}</Text>
                  </View>
                  <View style={styles.infoOnlyTag}>
                    <Ionicons name="information-circle-outline" size={14} color={colors.textSecondary} />
                    <Text style={styles.infoOnlyText}>Consulta informativa</Text>
                  </View>
                </View>
              </View>
            ))
          ) : (
            <View style={styles.emptyViajesCard}>
              <View style={styles.emptyIconCircle}>
                <Ionicons name="bus-outline" size={36} color={colors.textSecondary} />
              </View>
              <Text style={styles.emptyTitle}>No hay salidas programadas en este momento</Text>
              <Text style={styles.emptyDescription}>
                Todos los viajes registrados en la base de datos se encuentran en estado cerrado o
                finalizado. Las nuevas frecuencias se publican directamente en la plataforma.
              </Text>
              <TouchableOpacity activeOpacity={0.8} onPress={handleIrALogin} style={styles.emptyAdminBtn}>
                <Ionicons name="key-outline" size={16} color={colors.primary} />
                <Text style={styles.emptyAdminBtnText}>Acceso Administrador de Transporte</Text>
              </TouchableOpacity>
            </View>
          )}
        </View>

        {/* ============================================================== */}
        {/* AVISO INSTITUCIONAL DE CIERRE                                  */}
        {/* ============================================================== */}
        <View style={styles.footerNotice}>
          <Ionicons name="shield-outline" size={16} color={colors.textSecondary} />
          <Text style={styles.footerNoticeText}>
            SGET Móvil es una herramienta de supervisión operativa intermunicipal. La gestión de
            programación y auditoría de flota es exclusiva para el Administrador autorizado.
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: colors.background,
  },
  scrollContent: {
    padding: spacing.lg,
    paddingBottom: spacing['3xl'] + 20,
  },
  topHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.lg,
  },
  brandRow: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  logoBadge: {
    width: 44,
    height: 44,
    borderRadius: borderRadius.md,
    backgroundColor: colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.sm,
    ...shadows.card,
  },
  brandName: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.text,
    letterSpacing: -0.3,
  },
  brandTagline: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
  },
  headerLoginBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    paddingVertical: spacing.xs + 2,
    paddingHorizontal: spacing.md,
    borderRadius: borderRadius.full,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
  },
  headerLoginBtnText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primary,
    marginLeft: 4,
  },
  heroCard: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.xl,
    padding: spacing.xl,
    marginBottom: spacing.xl,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  heroBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs,
    borderRadius: borderRadius.full,
    marginBottom: spacing.md,
  },
  heroBadgeText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primary,
    marginLeft: 6,
    textTransform: 'uppercase',
    letterSpacing: 0.5,
  },
  heroTitle: {
    fontSize: typography.sizes['2xl'],
    fontWeight: typography.weights.bold,
    color: colors.text,
    lineHeight: 32,
    letterSpacing: -0.5,
    marginBottom: spacing.sm,
  },
  heroDescription: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    lineHeight: 22,
    marginBottom: spacing.lg,
  },
  heroActionsRow: {
    gap: spacing.sm,
  },
  heroLoginBtn: {
    marginBottom: spacing.xs,
  },
  heroExploreBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: spacing.md,
    borderRadius: borderRadius.md,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
  },
  heroExploreBtnText: {
    fontSize: typography.sizes.base,
    fontWeight: typography.weights.bold,
    color: colors.primary,
    marginLeft: 8,
  },
  statsSection: {
    marginBottom: spacing.xl,
  },
  sectionHeaderRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  sectionOverline: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.textSecondary,
    letterSpacing: 0.8,
  },
  reloadBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  reloadBtnText: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    fontWeight: typography.weights.medium,
  },
  loadingBox: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.xl,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: colors.border,
  },
  loadingText: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    marginTop: spacing.sm,
  },
  errorBox: {
    backgroundColor: '#FEF3C7',
    borderRadius: borderRadius.lg,
    padding: spacing.lg,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: '#FDE68A',
  },
  errorBoxTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: '#92400E',
    marginTop: 4,
  },
  errorBoxText: {
    fontSize: typography.sizes.xs,
    color: '#B45309',
    textAlign: 'center',
    marginTop: 2,
    marginBottom: spacing.md,
  },
  retryBtn: {
    backgroundColor: '#F59E0B',
    paddingVertical: spacing.xs + 2,
    paddingHorizontal: spacing.md,
    borderRadius: borderRadius.md,
  },
  retryBtnText: {
    color: '#FFFFFF',
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
  },
  statsGrid: {
    flexDirection: 'row',
    gap: spacing.md,
  },
  statCard: {
    flex: 1,
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.lg,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  statIconBadge: {
    width: 40,
    height: 40,
    borderRadius: borderRadius.md,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.sm,
  },
  statNumber: {
    fontSize: typography.sizes['2xl'],
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  statLabel: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.text,
    marginTop: 2,
  },
  statSub: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  viajesSection: {
    marginBottom: spacing.xl,
  },
  viajesSectionHeader: {
    marginBottom: spacing.md,
  },
  badgeSalidas: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: spacing.xs,
  },
  salidasDot: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: colors.success,
    marginRight: 6,
  },
  badgeSalidasText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.success,
    letterSpacing: 0.8,
  },
  viajesTitle: {
    fontSize: typography.sizes.xl,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  viajesSubtitle: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  viajeCard: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.lg,
    marginBottom: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  viajeCardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    marginBottom: spacing.sm,
  },
  viajeIdBadge: {
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.sm,
  },
  viajeIdText: {
    color: colors.primary,
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
  },
  viajeHorarioWrapper: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  viajeHorarioText: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    fontWeight: typography.weights.medium,
  },
  viajeEstadoPill: {
    backgroundColor: '#DCFCE7',
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.full,
  },
  viajeEstadoText: {
    fontSize: typography.sizes.xs - 2,
    fontWeight: typography.weights.bold,
    color: colors.success,
  },
  viajeRutaRow: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 8,
    marginVertical: spacing.xs,
  },
  viajeRutaText: {
    fontSize: typography.sizes.base,
    fontWeight: typography.weights.bold,
    color: colors.text,
    flex: 1,
  },
  viajeInfoGrid: {
    flexDirection: 'row',
    backgroundColor: colors.background,
    borderRadius: borderRadius.md,
    padding: spacing.sm + 2,
    marginVertical: spacing.sm,
    gap: spacing.md,
  },
  viajeInfoCol: {
    flex: 1,
  },
  viajeInfoLabel: {
    fontSize: typography.sizes.xs - 1,
    color: colors.textSecondary,
    marginTop: 2,
  },
  viajeInfoValue: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.semibold,
    color: colors.text,
  },
  viajeCardFooter: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'flex-end',
    borderTopWidth: 1,
    borderTopColor: colors.border,
    paddingTop: spacing.sm,
    marginTop: spacing.xs,
  },
  tarifaLabel: {
    fontSize: typography.sizes.xs - 2,
    fontWeight: typography.weights.bold,
    color: colors.textSecondary,
    letterSpacing: 0.5,
  },
  tarifaValue: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.primary,
  },
  infoOnlyTag: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 4,
  },
  infoOnlyText: {
    fontSize: typography.sizes.xs - 1,
    color: colors.textSecondary,
  },
  emptyViajesCard: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.xl,
    padding: spacing.xl,
    alignItems: 'center',
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.card,
  },
  emptyIconCircle: {
    width: 64,
    height: 64,
    borderRadius: 32,
    backgroundColor: colors.background,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.md,
  },
  emptyTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    textAlign: 'center',
    marginBottom: spacing.xs,
  },
  emptyDescription: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    textAlign: 'center',
    lineHeight: 18,
    marginBottom: spacing.lg,
  },
  emptyAdminBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 6,
    paddingVertical: spacing.sm,
    paddingHorizontal: spacing.md,
    borderRadius: borderRadius.md,
    backgroundColor: colors.primaryLight,
  },
  emptyAdminBtnText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primary,
  },
  footerNotice: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    backgroundColor: colors.surface,
    borderRadius: borderRadius.md,
    padding: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
    gap: spacing.sm,
  },
  footerNoticeText: {
    flex: 1,
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    lineHeight: 16,
  },
});
