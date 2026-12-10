import React, { useState, useMemo, useCallback } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TextInput,
  ScrollView,
  TouchableOpacity,
  ActivityIndicator,
} from 'react-native';
import { useNavigation, useFocusEffect } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { ViajeCard } from '../../components/viajes/ViajeCard';
import { colors } from '../../theme/colors';
import { spacing, borderRadius } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { apiService } from '../../services/api';
import { Viaje } from '../../types/viaje.types';
import { RootStackParamList } from '../../types/navigation.types';
import { ESTADOS_LISTA } from '../../constants/estados';
import { Ionicons } from '@expo/vector-icons';

type RootNavProp = NativeStackNavigationProp<RootStackParamList>;

export const ViajesListScreen: React.FC = () => {
  const navigation = useNavigation<RootNavProp>();
  const [viajes, setViajes] = useState<Viaje[]>([]);
  const [cargando, setCargando] = useState(true);
  const [busqueda, setBusqueda] = useState('');
  const [estadoFiltro, setEstadoFiltro] = useState<string>('Todos');

  const cargarViajes = useCallback(async (silencioso = false) => {
    if (!silencioso) setCargando(true);
    try {
      const lista = await apiService.getViajes();
      setViajes(lista);
    } catch (e) {
      console.warn('[ViajesListScreen] Error al cargar viajes:', e);
    } finally {
      if (!silencioso) setCargando(false);
    }
  }, []);

  useFocusEffect(
    useCallback(() => {
      cargarViajes(false);
      const timer = setInterval(() => {
        cargarViajes(true);
      }, 15000);
      return () => clearInterval(timer);
    }, [cargarViajes])
  );

  // Filtrado reactivo en tiempo real
  const viajesFiltrados = useMemo(() => {
    return viajes.filter((viaje) => {
      // Filtro por estado
      const coincideEstado =
        estadoFiltro === 'Todos' || viaje.est_via === estadoFiltro;

      // Filtro por texto (ruta o número)
      const termino = busqueda.toLowerCase().trim();
      const coincideBusqueda =
        !termino ||
        viaje.id_via.toString().includes(termino) ||
        viaje.ruta.nom_rut.toLowerCase().includes(termino) ||
        viaje.ruta.ori_rut.toLowerCase().includes(termino) ||
        viaje.ruta.des_rut.toLowerCase().includes(termino) ||
        viaje.conductor.nom_usu.toLowerCase().includes(termino) ||
        viaje.vehiculo.pla_veh.toLowerCase().includes(termino);

      return coincideEstado && coincideBusqueda;
    });
  }, [viajes, busqueda, estadoFiltro]);

  const handleVerDetalle = (id_via: number) => {
    navigation.navigate('DetalleViaje', { id_via });
  };

  const handleNuevoViaje = () => {
    navigation.navigate('CrearViaje');
  };

  return (
    <ScreenContainer>
      {/* Cabecera de la sección */}
      <View style={styles.headerContainer}>
        <View style={styles.badgeFlota}>
          <View style={styles.flotaDot} />
          <Text style={styles.badgeFlotaText}>SGET • FLOTA ACTIVA</Text>
        </View>

        <View style={styles.titleRow}>
          <View>
            <Text style={styles.pageTitle}>Viajes</Text>
            <Text style={styles.pageSubtitle}>Administra y consulta tus despachos</Text>
          </View>

          <TouchableOpacity
            activeOpacity={0.7}
            onPress={() => {
              setBusqueda('');
              setEstadoFiltro('Todos');
              cargarViajes(false);
            }}
            style={styles.refreshButton}
          >
            <Ionicons name="reload-outline" size={20} color={colors.text} />
          </TouchableOpacity>
        </View>
      </View>

      {/* Buscador Interactivo */}
      <View style={styles.searchContainer}>
        <Ionicons name="search-outline" size={20} color={colors.textSecondary} style={styles.searchIcon} />
        <TextInput
          style={styles.searchInput}
          placeholder="Buscar por ruta o número de viaje..."
          placeholderTextColor={colors.textSecondary}
          value={busqueda}
          onChangeText={setBusqueda}
        />
        {busqueda ? (
          <TouchableOpacity onPress={() => setBusqueda('')} style={styles.clearSearch}>
            <Ionicons name="close-circle" size={18} color={colors.textSecondary} />
          </TouchableOpacity>
        ) : null}
      </View>

      {/* Píldoras de Filtro Horizontal Desplazables */}
      <ScrollView
        horizontal
        showsHorizontalScrollIndicator={false}
        contentContainerStyle={styles.filterScrollContent}
        style={styles.filterScroll}
      >
        {/* Opción Todos */}
        <TouchableOpacity
          activeOpacity={0.7}
          onPress={() => setEstadoFiltro('Todos')}
          style={[styles.filterChip, estadoFiltro === 'Todos' && styles.filterChipActive]}
        >
          <Text
            style={[styles.filterChipText, estadoFiltro === 'Todos' && styles.filterChipTextActive]}
          >
            Todos ({viajes.length})
          </Text>
        </TouchableOpacity>

        {/* Estados de Config.php */}
        {ESTADOS_LISTA.map((est) => {
          const count = viajes.filter((v) => v.est_via === est).length;
          const isActive = estadoFiltro === est;
          return (
            <TouchableOpacity
              key={est}
              activeOpacity={0.7}
              onPress={() => setEstadoFiltro(est)}
              style={[styles.filterChip, isActive && styles.filterChipActive]}
            >
              <Text
                style={[styles.filterChipText, isActive && styles.filterChipTextActive]}
              >
                {est} ({count})
              </Text>
            </TouchableOpacity>
          );
        })}
      </ScrollView>

      {/* Botón rápido "+ Nuevo viaje" superior */}
      <View style={styles.nuevoViajeRow}>
        <Text style={styles.resultadosCount}>
          Mostrando {viajesFiltrados.length} resultado{viajesFiltrados.length !== 1 ? 's' : ''}
        </Text>
        <TouchableOpacity
          activeOpacity={0.8}
          onPress={handleNuevoViaje}
          style={styles.nuevoViajePill}
        >
          <Ionicons name="add" size={16} color="#FFFFFF" />
          <Text style={styles.nuevoViajePillText}>Nuevo viaje</Text>
        </TouchableOpacity>
      </View>

      {/* Lista de Tarjetas de Viaje */}
      {cargando ? (
        <View style={styles.emptyContainer}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.emptySubtitle}>Cargando viajes desde MariaDB...</Text>
        </View>
      ) : viajesFiltrados.length > 0 ? (
        viajesFiltrados.map((viaje) => (
          <ViajeCard
            key={viaje.id_via}
            viaje={viaje}
            onPressDetalle={handleVerDetalle}
          />
        ))
      ) : (
        <View style={styles.emptyContainer}>
          <Ionicons name="file-tray-outline" size={48} color={colors.textSecondary} />
          <Text style={styles.emptyTitle}>No se encontraron viajes</Text>
          <Text style={styles.emptySubtitle}>
            Prueba ajustando los filtros o el texto de búsqueda.
          </Text>
        </View>
      )}
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  headerContainer: {
    marginBottom: spacing.md,
  },
  badgeFlota: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: spacing.xs,
  },
  flotaDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: colors.success,
    marginRight: 6,
  },
  badgeFlotaText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.textSecondary,
    letterSpacing: 0.8,
  },
  titleRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },
  pageTitle: {
    fontSize: typography.sizes.xl,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  pageSubtitle: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    marginTop: 2,
  },
  refreshButton: {
    width: 38,
    height: 38,
    borderRadius: borderRadius.md,
    backgroundColor: colors.surface,
    alignItems: 'center',
    justifyContent: 'center',
    borderWidth: 1,
    borderColor: colors.border,
  },
  searchContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.surface,
    borderRadius: borderRadius.md,
    paddingHorizontal: spacing.md,
    height: 48,
    borderWidth: 1,
    borderColor: colors.border,
    marginBottom: spacing.md,
  },
  searchIcon: {
    marginRight: spacing.sm,
  },
  searchInput: {
    flex: 1,
    fontSize: typography.sizes.base,
    color: colors.text,
  },
  clearSearch: {
    padding: spacing.xs,
  },
  filterScroll: {
    marginBottom: spacing.md,
  },
  filterScrollContent: {
    paddingRight: spacing.lg,
  },
  filterChip: {
    backgroundColor: colors.surface,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.sm,
    borderRadius: borderRadius.full,
    borderWidth: 1,
    borderColor: colors.border,
    marginRight: spacing.sm,
  },
  filterChipActive: {
    backgroundColor: colors.primary,
    borderColor: colors.primary,
  },
  filterChipText: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.text,
  },
  filterChipTextActive: {
    color: '#FFFFFF',
  },
  nuevoViajeRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  resultadosCount: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    fontWeight: typography.weights.medium,
  },
  nuevoViajePill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primary,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs + 2,
    borderRadius: borderRadius.full,
  },
  nuevoViajePillText: {
    color: '#FFFFFF',
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    marginLeft: 2,
  },
  emptyContainer: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: spacing['3xl'],
  },
  emptyTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginTop: spacing.md,
    marginBottom: 4,
  },
  emptySubtitle: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    textAlign: 'center',
  },
});
