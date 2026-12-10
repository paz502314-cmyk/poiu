import React, { useState, useEffect, useMemo, useCallback } from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  ActivityIndicator,
  Alert,
  Platform,
} from 'react-native';
import { useNavigation, useRoute, RouteProp } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { Header } from '../../components/navigation/Header';
import { Input } from '../../components/common/Input';
import { Button } from '../../components/common/Button';
import {
  apiService,
  CatalogoRuta,
  CatalogoConductor,
  CatalogoVehiculo,
} from '../../services/api';
import { RootStackParamList } from '../../types/navigation.types';
import { formatTime, formatDuration } from '../../utils/formatters';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { Ionicons } from '@expo/vector-icons';
import { useNotification } from '../../context/NotificationContext';

type NavigationProp = NativeStackNavigationProp<RootStackParamList, 'ModificarViaje'>;
type ModificarRouteProp = RouteProp<RootStackParamList, 'ModificarViaje'>;

function parse12hTo24h(horaStr: string, periodo: 'AM' | 'PM'): string | null {
  const match = horaStr.trim().match(/^(\d{1,2}):(\d{2})$/);
  if (!match) return null;
  let hours = parseInt(match[1], 10);
  const minutes = parseInt(match[2], 10);
  if (hours < 1 || hours > 12 || minutes < 0 || minutes > 59) return null;
  if (periodo === 'AM') {
    if (hours === 12) hours = 0;
  } else {
    if (hours !== 12) hours += 12;
  }
  return `${String(hours).padStart(2, '0')}:${String(minutes).padStart(2, '0')}:00`;
}

function parse24hTo12h(hora24: string): { hora: string; periodo: 'AM' | 'PM' } {
  const parts = hora24.split(':');
  let h = parseInt(parts[0] ?? '0', 10);
  const m = parts[1] ?? '00';
  const periodo: 'AM' | 'PM' = h >= 12 ? 'PM' : 'AM';
  h = h % 12;
  if (h === 0) h = 12;
  return { hora: `${String(h).padStart(2, '0')}:${m}`, periodo };
}

function calcularHoraLlegada(horaSalida24: string, duracionMin: number): string {
  const [hStr, mStr] = horaSalida24.split(':');
  const totalMin = (parseInt(hStr, 10) * 60 + parseInt(mStr, 10) + duracionMin) % (24 * 60);
  const h = Math.floor(totalMin / 60);
  const m = totalMin % 60;
  return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:00`;
}

export const ModificarViajeScreen: React.FC = () => {
  const navigation = useNavigation<NavigationProp>();
  const route = useRoute<ModificarRouteProp>();
  const { id_via } = route.params;
  const { showNotification } = useNotification();

  const [cargando, setCargando] = useState(true);
  const [guardando, setGuardando] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  const [rutas, setRutas] = useState<CatalogoRuta[]>([]);
  const [conductores, setConductores] = useState<CatalogoConductor[]>([]);
  const [vehiculos, setVehiculos] = useState<CatalogoVehiculo[]>([]);

  const [idRuta, setIdRuta] = useState<number | null>(null);
  const [idVehiculo, setIdVehiculo] = useState<number | null>(null);
  const [idConductor, setIdConductor] = useState<number | null>(null);

  const [fecha, setFecha] = useState('');
  const [hora12, setHora12] = useState('12:00');
  const [periodo, setPeriodo] = useState<'AM' | 'PM'>('AM');
  const [precio, setPrecio] = useState('');

  const cargarDatos = useCallback(async () => {
    setCargando(true);
    setErrorMsg('');
    try {
      // Load trip details first
      const viaje = await apiService.getViajeDetalle(id_via);
      const fec = viaje.fec_via;
      const hor = viaje.hor_sal_via;
      const { hora: h12, periodo: per } = parse24hTo12h(hor);

      setFecha(fec);
      setHora12(h12);
      setPeriodo(per);
      setPrecio(String(Math.round(viaje.val_via)));
      setIdRuta(viaje.ruta.id_rut ?? null);
      setIdConductor(viaje.conductor.id_usu ?? null);
      setIdVehiculo(viaje.vehiculo.id_veh ?? null);

      // Load catalogs using the existing trip's date/time
      const horaSalida24 = parse12hTo24h(h12, per) ?? hor;
      const res = await apiService.getCatalogosViajes({
        fecha: fec,
        hora_salida: horaSalida24,
        duracion_min: viaje.ruta.duracion_min ?? 60,
      });
      setRutas(res.rutas);
      setConductores(res.conductores);
      setVehiculos(res.vehiculos);
    } catch (e: any) {
      setErrorMsg(e?.message || 'No se pudieron cargar los datos del viaje.');
    } finally {
      setCargando(false);
    }
  }, [id_via]);

  useEffect(() => {
    cargarDatos();
  }, [cargarDatos]);

  const rutaSeleccionada = useMemo(
    () => rutas.find((r) => r.id_ruta === idRuta) ?? null,
    [rutas, idRuta]
  );

  const duracionMinutos = useMemo(() => {
    if (!rutaSeleccionada) return 60;
    const match = String(rutaSeleccionada.duracion_estimada ?? '').match(/\d+/);
    return match ? parseInt(match[0], 10) : 60;
  }, [rutaSeleccionada]);

  // Auto-fill price when route changes
  useEffect(() => {
    if (rutaSeleccionada && rutaSeleccionada.precio > 0) {
      setPrecio(String(Math.round(rutaSeleccionada.precio)));
    }
  }, [idRuta]); // eslint-disable-line react-hooks/exhaustive-deps

  const horaSalida24 = useMemo(() => parse12hTo24h(hora12, periodo), [hora12, periodo]);

  const horaLlegada24 = useMemo(() => {
    if (!horaSalida24) return null;
    return calcularHoraLlegada(horaSalida24, duracionMinutos);
  }, [horaSalida24, duracionMinutos]);

  // Refresh availability when date/time/route changes (debounced)
  useEffect(() => {
    if (cargando) return;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(fecha.trim()) || !horaSalida24) return;

    let activo = true;
    const timer = setTimeout(async () => {
      try {
        const res = await apiService.getCatalogosViajes({
          fecha: fecha.trim(),
          hora_salida: horaSalida24,
          duracion_min: duracionMinutos,
        });
        if (!activo) return;
        setConductores(res.conductores);
        setVehiculos(res.vehiculos);
      } catch {
        // ignore transient errors
      }
    }, 350);

    return () => {
      activo = false;
      clearTimeout(timer);
    };
  }, [cargando, fecha, horaSalida24, duracionMinutos]); // eslint-disable-line react-hooks/exhaustive-deps

  const handleGuardar = async () => {
    setErrorMsg('');

    if (!idRuta || !idVehiculo || !idConductor) {
      setErrorMsg('Debes seleccionar ruta, vehículo y conductor.');
      return;
    }
    if (!/^\d{4}-\d{2}-\d{2}$/.test(fecha.trim())) {
      setErrorMsg('La fecha debe tener el formato YYYY-MM-DD.');
      return;
    }
    if (!horaSalida24) {
      setErrorMsg('Ingresa una hora válida en formato 12h (ej. 9:00 o 02:30) y elige AM o PM.');
      return;
    }
    const precioNum = Number(precio.replace(/[^0-9.]/g, ''));
    if (!precioNum || precioNum <= 0) {
      setErrorMsg('Ingresa una tarifa válida mayor a 0.');
      return;
    }

    setGuardando(true);
    try {
      await apiService.actualizarViaje(id_via, {
        id_ruta: idRuta,
        id_vehiculo: idVehiculo,
        id_conductor: idConductor,
        fecha: fecha.trim(),
        hora_salida: horaSalida24,
        hora_llegada: horaLlegada24 || undefined,
        precio: precioNum,
      });

      showNotification(`Viaje #${id_via} actualizado correctamente.`, 'success', 'Viaje actualizado');

      if (Platform.OS === 'web') {
        navigation.replace('DetalleViaje', { id_via });
      } else {
        Alert.alert('Viaje Actualizado', `El viaje #${id_via} fue modificado correctamente.`, [
          { text: 'Ver detalle', onPress: () => navigation.replace('DetalleViaje', { id_via }) },
        ]);
      }
    } catch (e: any) {
      const msg = e?.message || 'No se pudo actualizar el viaje.';
      setErrorMsg(msg);
      showNotification(msg, 'error', 'Error al actualizar');
    } finally {
      setGuardando(false);
    }
  };

  return (
    <ScreenContainer>
      <Header
        title={`Editar Viaje #${id_via}`}
        subtitle="Modifica los datos del viaje programado"
        showBack
        onBack={() => navigation.goBack()}
      />

      {cargando ? (
        <View style={styles.loadingBox}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.loadingText}>Cargando datos del viaje...</Text>
        </View>
      ) : (
        <>
          {/* 1. Ruta */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>1. Seleccionar Ruta *</Text>
            {rutas.length === 0 ? (
              <Text style={styles.emptyText}>No hay rutas activas disponibles.</Text>
            ) : (
              rutas.map((ruta) => {
                const selected = idRuta === ruta.id_ruta;
                return (
                  <TouchableOpacity
                    key={ruta.id_ruta}
                    activeOpacity={0.8}
                    onPress={() => setIdRuta(ruta.id_ruta)}
                    style={[styles.optionCard, selected && styles.optionCardSelected]}
                  >
                    <View style={styles.optionLeft}>
                      <Ionicons
                        name={selected ? 'radio-button-on' : 'radio-button-off'}
                        size={20}
                        color={selected ? colors.primary : colors.textSecondary}
                      />
                      <View style={styles.optionTextBox}>
                        <Text style={styles.optionTitle}>{ruta.nombre}</Text>
                        <Text style={styles.optionSub}>
                          {ruta.origen} → {ruta.destino} •{' '}
                          {formatDuration(parseInt(String(ruta.duracion_estimada).match(/\d+/)?.[0] ?? '60', 10))}
                        </Text>
                      </View>
                    </View>
                  </TouchableOpacity>
                );
              })
            )}
          </View>

          {/* 2. Vehículo */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>2. Seleccionar Vehículo *</Text>
            {vehiculos.length === 0 ? (
              <Text style={styles.emptyText}>No hay vehículos operativos disponibles.</Text>
            ) : (
              vehiculos.map((veh) => {
                const selected = idVehiculo === veh.id_vehiculo;
                const disponible = veh.disponible ?? veh.estado === 'Disponible';
                return (
                  <TouchableOpacity
                    key={veh.id_vehiculo}
                    activeOpacity={disponible ? 0.8 : 1}
                    onPress={() => {
                      if (!disponible) {
                        const msg = veh.motivo
                          ? `Vehículo no disponible: ${veh.motivo}`
                          : `El vehículo ${veh.placa} ya está asignado y no puede usarse en este horario.`;
                        setErrorMsg(msg);
                        showNotification(msg, 'warning', 'Vehículo ocupado');
                        return;
                      }
                      setErrorMsg('');
                      setIdVehiculo(veh.id_vehiculo);
                    }}
                    style={[
                      styles.optionCard,
                      selected && styles.optionCardSelected,
                      !disponible && styles.optionCardDisabled,
                    ]}
                  >
                    <View style={styles.optionLeft}>
                      <Ionicons
                        name={selected ? 'radio-button-on' : 'radio-button-off'}
                        size={20}
                        color={!disponible ? colors.textSecondary : selected ? colors.primary : colors.textSecondary}
                      />
                      <View style={styles.optionTextBox}>
                        <Text style={[styles.optionTitle, !disponible && styles.textDisabled]}>
                          {veh.placa} — {veh.modelo}
                        </Text>
                        <Text style={styles.optionSub}>
                          Capacidad: {veh.capacidad} puestos •{' '}
                          <Text style={disponible ? styles.statusAvailable : styles.statusUnavailable}>
                            {disponible ? 'Disponible' : 'OCUPADO'}
                          </Text>
                        </Text>
                        {!disponible && veh.motivo ? (
                          <Text style={styles.conflictText}>{veh.motivo}</Text>
                        ) : null}
                      </View>
                    </View>
                  </TouchableOpacity>
                );
              })
            )}
          </View>

          {/* 3. Conductor */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>3. Seleccionar Conductor *</Text>
            {conductores.length === 0 ? (
              <Text style={styles.emptyText}>No hay conductores activos registrados.</Text>
            ) : (
              conductores.map((cond) => {
                const selected = idConductor === cond.id_conductor;
                const disponible = cond.disponible !== false;
                return (
                  <TouchableOpacity
                    key={cond.id_conductor}
                    activeOpacity={disponible ? 0.8 : 1}
                    onPress={() => {
                      if (!disponible) {
                        const msg = cond.motivo
                          ? `Conductor no disponible: ${cond.motivo}`
                          : `${cond.nombre} ya está asignado a un viaje en este horario.`;
                        setErrorMsg(msg);
                        showNotification(msg, 'warning', 'Conductor ocupado');
                        return;
                      }
                      setErrorMsg('');
                      setIdConductor(cond.id_conductor);
                    }}
                    style={[
                      styles.optionCard,
                      selected && styles.optionCardSelected,
                      !disponible && styles.optionCardDisabled,
                    ]}
                  >
                    <View style={styles.optionLeft}>
                      <Ionicons
                        name={selected ? 'radio-button-on' : 'radio-button-off'}
                        size={20}
                        color={!disponible ? colors.textSecondary : selected ? colors.primary : colors.textSecondary}
                      />
                      <View style={styles.optionTextBox}>
                        <Text style={[styles.optionTitle, !disponible && styles.textDisabled]}>{cond.nombre}</Text>
                        <Text style={styles.optionSub}>
                          Doc: {cond.documento} •{' '}
                          <Text style={disponible ? styles.statusAvailable : styles.statusUnavailable}>
                            {disponible ? 'Disponible' : 'OCUPADO'}
                          </Text>
                        </Text>
                        {!disponible && cond.motivo ? (
                          <Text style={styles.conflictText}>{cond.motivo}</Text>
                        ) : null}
                      </View>
                    </View>
                  </TouchableOpacity>
                );
              })
            )}
          </View>

          {/* 4. Horario y Tarifa */}
          <View style={styles.formCard}>
            <Text style={styles.sectionTitle}>4. Horario y Tarifa</Text>

            <Input
              label="Fecha de salida (YYYY-MM-DD)"
              placeholder="2026-11-25"
              value={fecha}
              onChangeText={setFecha}
              icon="calendar-outline"
              required
            />

            <View style={styles.timeRow}>
              <View style={styles.timeInputCol}>
                <Input
                  label="Hora de salida (12h)"
                  placeholder="Ej. 9:00 o 02:30"
                  value={hora12}
                  onChangeText={setHora12}
                  icon="time-outline"
                  required
                />
              </View>
              <View style={styles.ampmCol}>
                <Text style={styles.ampmLabel}>Jornada</Text>
                <View style={styles.ampmToggle}>
                  <TouchableOpacity
                    activeOpacity={0.8}
                    onPress={() => setPeriodo('AM')}
                    style={[styles.ampmBtn, periodo === 'AM' && styles.ampmBtnActive]}
                  >
                    <Text style={[styles.ampmText, periodo === 'AM' && styles.ampmTextActive]}>AM</Text>
                  </TouchableOpacity>
                  <TouchableOpacity
                    activeOpacity={0.8}
                    onPress={() => setPeriodo('PM')}
                    style={[styles.ampmBtn, periodo === 'PM' && styles.ampmBtnActive]}
                  >
                    <Text style={[styles.ampmText, periodo === 'PM' && styles.ampmTextActive]}>PM</Text>
                  </TouchableOpacity>
                </View>
              </View>
            </View>

            {/* Arrival preview */}
            <View style={styles.arrivalPreview}>
              <Ionicons name="navigate-circle-outline" size={20} color={colors.primary} />
              <View style={styles.arrivalTextBox}>
                <Text style={styles.arrivalTitle}>
                  Salida: {horaSalida24 ? formatTime(horaSalida24) : '--:--'}  •  Llegada aprox.:{' '}
                  {horaLlegada24 ? formatTime(horaLlegada24) : '--:--'}
                </Text>
                <Text style={styles.arrivalSub}>
                  Duración estimada de la ruta: {formatDuration(duracionMinutos)}
                </Text>
              </View>
            </View>

            <Input
              label="Tarifa base (COP)"
              placeholder="25000"
              value={precio}
              onChangeText={setPrecio}
              keyboardType="numeric"
              icon="cash-outline"
              required
            />

            {errorMsg ? (
              <View style={styles.errorBox}>
                <Ionicons name="alert-circle" size={18} color={colors.danger} />
                <Text style={styles.errorText}>{errorMsg}</Text>
              </View>
            ) : null}

            <Button
              title="Guardar Cambios"
              onPress={handleGuardar}
              loading={guardando}
              icon={<Ionicons name="save-outline" size={20} color="#FFFFFF" />}
              style={styles.submitBtn}
            />
          </View>
        </>
      )}
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  loadingBox: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: spacing['3xl'],
  },
  loadingText: {
    marginTop: spacing.md,
    color: colors.textSecondary,
    fontSize: typography.sizes.sm,
  },
  errorBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.dangerLight,
    padding: spacing.md,
    borderRadius: borderRadius.md,
    marginBottom: spacing.md,
  },
  errorText: {
    color: colors.danger,
    fontSize: typography.sizes.xs,
    marginLeft: spacing.sm,
    flex: 1,
  },
  section: {
    marginBottom: spacing.lg,
  },
  sectionTitle: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginBottom: spacing.sm,
  },
  emptyText: {
    color: colors.textSecondary,
    fontSize: typography.sizes.sm,
    fontStyle: 'italic',
  },
  optionCard: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.md,
    padding: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
    marginBottom: spacing.sm,
    ...shadows.card,
  },
  optionCardSelected: {
    borderColor: colors.primary,
    backgroundColor: colors.primaryLight,
  },
  optionCardDisabled: {
    opacity: 0.65,
    backgroundColor: '#F8F8F8',
  },
  optionLeft: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  optionTextBox: {
    marginLeft: spacing.sm,
    flex: 1,
  },
  optionTitle: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  optionSub: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  textDisabled: {
    color: colors.textSecondary,
  },
  statusAvailable: {
    color: colors.success,
    fontWeight: typography.weights.semibold,
  },
  statusUnavailable: {
    color: colors.danger,
    fontWeight: typography.weights.semibold,
  },
  conflictText: {
    fontSize: typography.sizes.xs,
    color: colors.danger,
    marginTop: 2,
  },
  formCard: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.lg,
    borderWidth: 1,
    borderColor: colors.border,
    marginBottom: spacing.xl,
    ...shadows.card,
  },
  timeRow: {
    flexDirection: 'row',
    alignItems: 'flex-start',
    gap: spacing.sm,
  },
  timeInputCol: {
    flex: 1,
  },
  ampmCol: {
    width: 112,
  },
  ampmLabel: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.medium,
    color: colors.text,
    marginBottom: spacing.xs,
  },
  ampmToggle: {
    flexDirection: 'row',
    height: 48,
    backgroundColor: colors.input,
    borderRadius: borderRadius.md,
    borderWidth: 1,
    borderColor: colors.border,
    padding: 4,
  },
  ampmBtn: {
    flex: 1,
    borderRadius: borderRadius.sm,
    alignItems: 'center',
    justifyContent: 'center',
  },
  ampmBtnActive: {
    backgroundColor: colors.primary,
  },
  ampmText: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.bold,
    color: colors.textSecondary,
  },
  ampmTextActive: {
    color: '#FFFFFF',
  },
  arrivalPreview: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primaryLight,
    borderRadius: borderRadius.md,
    padding: spacing.md,
    marginBottom: spacing.md,
    gap: spacing.sm,
  },
  arrivalTextBox: {
    flex: 1,
  },
  arrivalTitle: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primaryDark,
  },
  arrivalSub: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  submitBtn: {
    marginTop: spacing.sm,
  },
});
