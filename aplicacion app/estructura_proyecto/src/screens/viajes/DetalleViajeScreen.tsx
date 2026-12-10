import React, { useState, useEffect, useCallback } from 'react';
import {
  View,
  Text,
  StyleSheet,
  ActivityIndicator,
  Modal,
  TextInput,
  Alert,
  Platform,
} from 'react-native';
import { useNavigation, useRoute, useFocusEffect, RouteProp } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { Header } from '../../components/navigation/Header';
import { Card } from '../../components/common/Card';
import { StatusBadge } from '../../components/common/StatusBadge';
import { Button } from '../../components/common/Button';
import { apiService } from '../../services/api';
import { Viaje } from '../../types/viaje.types';
import { ESTADOS_VIAJE } from '../../constants/estados';
import { RootStackParamList } from '../../types/navigation.types';
import { useNotification } from '../../context/NotificationContext';
import { formatCurrency, formatDate, formatTime, formatDuration } from '../../utils/formatters';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { Ionicons } from '@expo/vector-icons';

type NavigationProp = NativeStackNavigationProp<RootStackParamList, 'DetalleViaje'>;
type DetalleRouteProp = RouteProp<RootStackParamList, 'DetalleViaje'>;

export const DetalleViajeScreen: React.FC = () => {
  const navigation = useNavigation<NavigationProp>();
  const route = useRoute<DetalleRouteProp>();
  const { id_via } = route.params;
  const { showNotification } = useNotification();

  const [viaje, setViaje] = useState<Viaje | null>(null);
  const [cargando, setCargando] = useState(true);
  const [procesando, setProcesando] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  // Modal de despacho anticipado (motivo obligatorio)
  const [modalDespachoVisible, setModalDespachoVisible] = useState(false);
  const [motivoDespacho, setMotivoDespacho] = useState('');
  const [errorDespacho, setErrorDespacho] = useState('');

  // Modal de cancelación de viaje
  const [modalCancelarVisible, setModalCancelarVisible] = useState(false);
  const [motivoCancelacion, setMotivoCancelacion] = useState('');
  const [errorCancelacion, setErrorCancelacion] = useState('');

  const cargarDetalle = useCallback(async (silencioso = false) => {
    if (!silencioso) {
      setCargando(true);
      setErrorMsg('');
    }
    try {
      const data = await apiService.getViajeDetalle(id_via);
      setViaje(data);
    } catch (e: any) {
      if (!silencioso) {
        setErrorMsg(e?.message || 'No se pudo cargar el detalle del viaje.');
      }
    } finally {
      if (!silencioso) setCargando(false);
    }
  }, [id_via]);

  useFocusEffect(
    useCallback(() => {
      cargarDetalle(false);
      const timer = setInterval(() => {
        cargarDetalle(true);
      }, 15000);
      return () => clearInterval(timer);
    }, [cargarDetalle])
  );

  const ejecutarReanudar = async () => {
    if (!viaje) return;
    setProcesando(true);
    try {
      const res = await apiService.reactivarViaje(viaje.id_via);
      setViaje(res.viaje);
      showNotification(res.mensaje, 'success', 'Viaje reactivado');
    } catch (e: any) {
      showNotification(e?.message || 'No se pudo reactivar el viaje.', 'error', 'Error');
    } finally {
      setProcesando(false);
    }
  };

  const handleReanudar = () => {
    if (!viaje || procesando) return;
    const msg = `¿Deseas reanudar el viaje #${viaje.id_via}? Volverá al estado Programado o En curso según la hora actual.`;
    if (Platform.OS === 'web') {
      if (typeof window !== 'undefined' && window.confirm(msg)) ejecutarReanudar();
    } else {
      Alert.alert('Reanudar Viaje', msg, [
        { text: 'Cancelar', style: 'cancel' },
        { text: 'Reanudar', onPress: ejecutarReanudar },
      ]);
    }
  };

  const ejecutarSuspension = async () => {
    if (!viaje) return;
    setProcesando(true);
    try {
      const res = await apiService.suspenderViaje(viaje.id_via);
      setViaje(res.viaje);
      showNotification(res.mensaje, 'warning', 'Viaje suspendido');
    } catch (e: any) {
      showNotification(e?.message || 'No se pudo suspender el viaje.', 'error', 'Error');
    } finally {
      setProcesando(false);
    }
  };

  const handleSuspender = () => {
    if (!viaje || procesando) return;
    const msg = `¿Deseas suspender el viaje #${viaje.id_via}? Se conservarán las reservas e historial y se liberará al conductor y vehículo.`;
    if (Platform.OS === 'web') {
      const ok = typeof window !== 'undefined' ? window.confirm(msg) : true;
      if (ok) ejecutarSuspension();
    } else {
      Alert.alert('Suspender Viaje', msg, [
        { text: 'Cancelar', style: 'cancel' },
        { text: 'Suspender', style: 'destructive', onPress: ejecutarSuspension },
      ]);
    }
  };

  const handleAbrirDespacho = () => {
    setMotivoDespacho('');
    setErrorDespacho('');
    setModalDespachoVisible(true);
  };

  const handleConfirmarDespacho = async () => {
    if (!viaje) return;
    const limpio = motivoDespacho.trim();
    if (limpio.length < 10) {
      const msg = 'Debes explicar el motivo del adelanto con al menos 10 caracteres.';
      setErrorDespacho(msg);
      showNotification(msg, 'warning', 'Motivo obligatorio');
      return;
    }

    setProcesando(true);
    setErrorDespacho('');
    try {
      const res = await apiService.despacharViaje(viaje.id_via, limpio);
      setViaje(res.viaje);
      setModalDespachoVisible(false);
      showNotification(res.mensaje, 'success', 'Viaje despachado');
    } catch (e: any) {
      const msg = e?.message || 'No se pudo despachar el viaje.';
      setErrorDespacho(msg);
      showNotification(msg, 'error', 'Error al despachar');
    } finally {
      setProcesando(false);
    }
  };

  const handleAbrirCancelar = () => {
    setMotivoCancelacion('');
    setErrorCancelacion('');
    setModalCancelarVisible(true);
  };

  const handleConfirmarCancelar = async () => {
    if (!viaje) return;
    const limpio = motivoCancelacion.trim();
    if (limpio.length < 5) {
      const msg = 'Debes indicar el motivo de la cancelación (mínimo 5 caracteres).';
      setErrorCancelacion(msg);
      showNotification(msg, 'warning', 'Motivo obligatorio');
      return;
    }

    setProcesando(true);
    setErrorCancelacion('');
    try {
      const res = await apiService.cancelarViaje(viaje.id_via, limpio);
      if (res.viaje) {
        setViaje(res.viaje);
      } else {
        await cargarDetalle();
      }
      setModalCancelarVisible(false);
      showNotification(res.mensaje, 'success', 'Viaje cancelado');
    } catch (e: any) {
      const msg = e?.message || 'No se pudo cancelar el viaje.';
      setErrorCancelacion(msg);
      showNotification(msg, 'error', 'Error al cancelar');
    } finally {
      setProcesando(false);
    }
  };

  return (
    <ScreenContainer>
      <Header
        title={`Detalle del Viaje #${id_via}`}
        subtitle="Información operativa completa"
        showBack
        onBack={() => navigation.goBack()}
      />

      {cargando ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.loadingText}>Consultando información del viaje...</Text>
        </View>
      ) : errorMsg || !viaje ? (
        <Card>
          <Text style={styles.errorText}>{errorMsg || 'Viaje no encontrado'}</Text>
          <Button title="Reintentar" onPress={() => cargarDetalle(false)} style={{ marginTop: spacing.md }} />
        </Card>
      ) : (
        <>
          {/* Resumen principal */}
          <Card>
            <View style={styles.topRow}>
              <View style={styles.idPill}>
                <Text style={styles.idPillText}>VIAJE #{viaje.id_via}</Text>
              </View>
              <StatusBadge status={viaje.est_via} />
            </View>

            <Text style={styles.routeTitle}>
              {viaje.ruta.ori_rut} → {viaje.ruta.des_rut}
            </Text>
            <Text style={styles.routeName}>{viaje.ruta.nom_rut}</Text>

            <View style={styles.divider} />

            <View style={styles.row}>
              <Text style={styles.label}>Fecha de salida:</Text>
              <Text style={styles.value}>{formatDate(viaje.fec_via)}</Text>
            </View>
            <View style={styles.row}>
              <Text style={styles.label}>Hora de salida:</Text>
              <Text style={styles.value}>{formatTime(viaje.hor_sal_via)}</Text>
            </View>
            {viaje.hor_lleg_via ? (
              <View style={styles.row}>
                <Text style={styles.label}>Hora estimada de llegada:</Text>
                <Text style={styles.value}>{formatTime(viaje.hor_lleg_via)}</Text>
              </View>
            ) : null}
            <View style={styles.row}>
              <Text style={styles.label}>Duración estimada:</Text>
              <Text style={styles.value}>{formatDuration(viaje.ruta.duracion_min)}</Text>
            </View>
            <View style={styles.row}>
              <Text style={styles.label}>Tarifa base:</Text>
              <Text style={[styles.value, styles.priceValue]}>{formatCurrency(viaje.val_via)}</Text>
            </View>
          </Card>

          {/* Conductor y Vehículo */}
          <Card>
            <Text style={styles.cardHeading}>Recursos Asignados</Text>

            <View style={styles.resourceRow}>
              <View style={styles.iconCircle}>
                <Ionicons name="person-outline" size={20} color={colors.primary} />
              </View>
              <View style={styles.resourceInfo}>
                <Text style={styles.resourceLabel}>Conductor</Text>
                <Text style={styles.resourceValue}>{viaje.conductor.nom_usu}</Text>
                <Text style={styles.resourceSub}>Documento: {viaje.conductor.num_doc_usu || 'N/A'}</Text>
              </View>
            </View>

            <View style={styles.divider} />

            <View style={styles.resourceRow}>
              <View style={styles.iconCircle}>
                <Ionicons name="bus-outline" size={20} color={colors.primary} />
              </View>
              <View style={styles.resourceInfo}>
                <Text style={styles.resourceLabel}>Vehículo</Text>
                <Text style={styles.resourceValue}>
                  Placa {viaje.vehiculo.pla_veh} • {viaje.vehiculo.mode_veh || 'Estándar'}
                </Text>
                <Text style={styles.resourceSub}>
                  Cupos: {viaje.cup_dis} disponibles de {viaje.cup_tot} puestos
                </Text>
              </View>
            </View>
          </Card>

          {/* Motivo de cancelación si aplica */}
          {viaje.motivo_cancelacion || viaje.anotacion_cancelacion ? (
            <Card style={styles.cancelCard}>
              <Text style={styles.cancelTitle}>Detalles de Cancelación</Text>
              {viaje.motivo_cancelacion ? (
                <Text style={styles.cancelText}>Motivo: {viaje.motivo_cancelacion}</Text>
              ) : null}
              {viaje.anotacion_cancelacion ? (
                <Text style={styles.cancelText}>Anotación: {viaje.anotacion_cancelacion}</Text>
              ) : null}
            </Card>
          ) : null}

          {/* Acciones administrativas del viaje */}
          {viaje.est_via === ESTADOS_VIAJE.PROGRAMADO ? (
            <View style={styles.actionsBox}>
              <Button
                title="Editar Viaje"
                variant="secondary"
                onPress={() => navigation.navigate('ModificarViaje', { id_via: viaje.id_via })}
                icon={<Ionicons name="create-outline" size={18} color={colors.text} />}
              />
              <Button
                title="Despachar Viaje (Adelantar Salida)"
                variant="primary"
                onPress={handleAbrirDespacho}
                loading={procesando}
                icon={<Ionicons name="send-outline" size={18} color="#FFFFFF" />}
              />
              <Button
                title="Suspender Viaje"
                variant="destructive"
                onPress={handleSuspender}
                loading={procesando}
                icon={<Ionicons name="pause-circle-outline" size={18} color="#FFFFFF" />}
              />
              <Button
                title="Cancelar Viaje"
                variant="destructive"
                onPress={handleAbrirCancelar}
                loading={procesando}
                icon={<Ionicons name="close-circle-outline" size={18} color="#FFFFFF" />}
              />
            </View>
          ) : viaje.est_via === ESTADOS_VIAJE.EN_CURSO ? (
            <View style={styles.actionsBox}>
              <Button
                title="Suspender Viaje"
                variant="destructive"
                onPress={handleSuspender}
                loading={procesando}
                icon={<Ionicons name="pause-circle-outline" size={18} color="#FFFFFF" />}
              />
              <Button
                title="Cancelar Viaje"
                variant="destructive"
                onPress={handleAbrirCancelar}
                loading={procesando}
                icon={<Ionicons name="close-circle-outline" size={18} color="#FFFFFF" />}
              />
            </View>
          ) : viaje.est_via === ESTADOS_VIAJE.SUSPENDIDO ? (
            <View style={styles.actionsBox}>
              <Button
                title="Reanudar Viaje"
                variant="primary"
                onPress={handleReanudar}
                loading={procesando}
                icon={<Ionicons name="play-circle-outline" size={18} color="#FFFFFF" />}
              />
              <Button
                title="Cancelar Viaje"
                variant="destructive"
                onPress={handleAbrirCancelar}
                loading={procesando}
                icon={<Ionicons name="close-circle-outline" size={18} color="#FFFFFF" />}
              />
            </View>
          ) : null}

          <Button
            title="Volver al listado"
            variant="secondary"
            onPress={() => navigation.goBack()}
            icon={<Ionicons name="arrow-back-outline" size={18} color={colors.text} />}
          />

          {/* Modal obligatorio para explicar motivo al despachar antes de tiempo */}
          <Modal
            visible={modalDespachoVisible}
            transparent
            animationType="fade"
            onRequestClose={() => setModalDespachoVisible(false)}
          >
            <View style={styles.modalBackdrop}>
              <View style={styles.modalCard}>
                <View style={styles.modalHeader}>
                  <Ionicons name="warning-outline" size={24} color={colors.warning} />
                  <Text style={styles.modalTitle}>Adelantar salida del viaje #{viaje.id_via}</Text>
                </View>

                <View style={styles.modalNotice}>
                  <Text style={styles.modalNoticeText}>
                    Este viaje aún está programado. Es obligatorio indicar el motivo por el cual deseas adelantarlo; el conductor y los pasajeros serán notificados.
                  </Text>
                </View>

                <Text style={styles.modalLabel}>Motivo del despacho anticipado *</Text>
                <TextInput
                  style={styles.modalInput}
                  placeholder="Ej. Alta demanda de pasajeros en terminal, vehículo completo..."
                  placeholderTextColor={colors.textSecondary}
                  value={motivoDespacho}
                  onChangeText={setMotivoDespacho}
                  multiline
                  numberOfLines={3}
                  maxLength={500}
                />
                <Text style={styles.charCount}>
                  {motivoDespacho.trim().length} / 500 caracteres (mínimo 10)
                </Text>

                {errorDespacho ? (
                  <Text style={styles.modalError}>{errorDespacho}</Text>
                ) : null}

                <View style={styles.modalActions}>
                  <Button
                    title="Cancelar"
                    variant="secondary"
                    onPress={() => setModalDespachoVisible(false)}
                    style={styles.modalBtn}
                    disabled={procesando}
                  />
                  <Button
                    title="Confirmar Despacho"
                    variant="primary"
                    onPress={handleConfirmarDespacho}
                    loading={procesando}
                    style={styles.modalBtn}
                  />
                </View>
              </View>
            </View>
          </Modal>

          {/* Modal para cancelar viaje con motivo obligatorio */}
          <Modal
            visible={modalCancelarVisible}
            transparent
            animationType="fade"
            onRequestClose={() => setModalCancelarVisible(false)}
          >
            <View style={styles.modalBackdrop}>
              <View style={styles.modalCard}>
                <View style={styles.modalHeader}>
                  <Ionicons name="close-circle-outline" size={24} color={colors.danger} />
                  <Text style={styles.modalTitle}>Cancelar viaje #{viaje.id_via}</Text>
                </View>

                <View style={[styles.modalNotice, { backgroundColor: colors.dangerLight, borderLeftColor: colors.danger }]}>
                  <Text style={styles.modalNoticeText}>
                    Esta acción cancelará el viaje definitivamente y también cancelará las reservas asociadas.
                  </Text>
                </View>

                <Text style={styles.modalLabel}>Motivo de la cancelación *</Text>
                <TextInput
                  style={styles.modalInput}
                  placeholder="Ej. Falla mecánica en el vehículo, baja demanda..."
                  placeholderTextColor={colors.textSecondary}
                  value={motivoCancelacion}
                  onChangeText={setMotivoCancelacion}
                  multiline
                  numberOfLines={3}
                  maxLength={200}
                />
                <Text style={styles.charCount}>
                  {motivoCancelacion.trim().length} / 200 caracteres (mínimo 5)
                </Text>

                {errorCancelacion ? (
                  <Text style={styles.modalError}>{errorCancelacion}</Text>
                ) : null}

                <View style={styles.modalActions}>
                  <Button
                    title="Volver"
                    variant="secondary"
                    onPress={() => setModalCancelarVisible(false)}
                    style={styles.modalBtn}
                    disabled={procesando}
                  />
                  <Button
                    title="Confirmar Cancelación"
                    variant="destructive"
                    onPress={handleConfirmarCancelar}
                    loading={procesando}
                    style={styles.modalBtn}
                  />
                </View>
              </View>
            </View>
          </Modal>
        </>
      )}
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  centerBox: {
    alignItems: 'center',
    justifyContent: 'center',
    paddingVertical: spacing['3xl'],
  },
  loadingText: {
    marginTop: spacing.md,
    color: colors.textSecondary,
    fontSize: typography.sizes.sm,
  },
  errorText: {
    color: colors.danger,
    fontSize: typography.sizes.sm,
  },
  topRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.md,
  },
  idPill: {
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 4,
    borderRadius: borderRadius.sm,
  },
  idPillText: {
    color: colors.primary,
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
  },
  routeTitle: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  routeName: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    marginTop: 2,
  },
  divider: {
    height: 1,
    backgroundColor: colors.border,
    marginVertical: spacing.md,
  },
  row: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: spacing.xs,
  },
  label: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
  },
  value: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.text,
  },
  priceValue: {
    color: colors.primary,
    fontWeight: typography.weights.bold,
  },
  cardHeading: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginBottom: spacing.md,
  },
  resourceRow: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  iconCircle: {
    width: 42,
    height: 42,
    borderRadius: 21,
    backgroundColor: colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.md,
  },
  resourceInfo: {
    flex: 1,
  },
  resourceLabel: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    textTransform: 'uppercase',
  },
  resourceValue: {
    fontSize: typography.sizes.base,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  resourceSub: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  cancelCard: {
    backgroundColor: colors.dangerLight,
    borderColor: colors.danger,
  },
  cancelTitle: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.bold,
    color: colors.danger,
    marginBottom: spacing.xs,
  },
  cancelText: {
    fontSize: typography.sizes.xs,
    color: colors.text,
    marginTop: 2,
  },
  actionsBox: {
    gap: spacing.sm,
    marginBottom: spacing.md,
  },
  modalBackdrop: {
    flex: 1,
    backgroundColor: 'rgba(15, 23, 42, 0.55)',
    alignItems: 'center',
    justifyContent: 'center',
    padding: spacing.lg,
  },
  modalCard: {
    width: '100%',
    maxWidth: 460,
    backgroundColor: colors.surface,
    borderRadius: borderRadius.xl,
    padding: spacing.lg,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.modal,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    marginBottom: spacing.md,
  },
  modalTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    flex: 1,
  },
  modalNotice: {
    backgroundColor: colors.warningLight,
    borderLeftWidth: 4,
    borderLeftColor: colors.warning,
    padding: spacing.md,
    borderRadius: borderRadius.md,
    marginBottom: spacing.md,
  },
  modalNoticeText: {
    fontSize: typography.sizes.xs,
    color: colors.text,
    lineHeight: 18,
  },
  modalLabel: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.text,
    marginBottom: spacing.xs,
  },
  modalInput: {
    backgroundColor: colors.input,
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: borderRadius.md,
    padding: spacing.md,
    fontSize: typography.sizes.sm,
    color: colors.text,
    minHeight: 88,
    textAlignVertical: 'top',
  },
  charCount: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 4,
    marginBottom: spacing.sm,
    textAlign: 'right',
  },
  modalError: {
    fontSize: typography.sizes.xs,
    color: colors.danger,
    marginBottom: spacing.sm,
    fontWeight: typography.weights.medium,
  },
  modalActions: {
    flexDirection: 'row',
    gap: spacing.sm,
    marginTop: spacing.xs,
  },
  modalBtn: {
    flex: 1,
  },
});
