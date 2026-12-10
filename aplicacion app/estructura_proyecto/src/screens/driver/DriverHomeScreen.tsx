import React, { useState, useCallback } from 'react';
import {
  View, Text, StyleSheet, ActivityIndicator, TouchableOpacity,
  Modal, TextInput, KeyboardAvoidingView, Platform, ScrollView, Alert,
} from 'react-native';
import { useFocusEffect } from '@react-navigation/native';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { Card } from '../../components/common/Card';
import { StatusBadge } from '../../components/common/StatusBadge';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { useAuth } from '../../hooks/useAuth';
import { apiService } from '../../services/api';
import { Viaje } from '../../types/viaje.types';
import { formatCurrency, formatDate, formatTime } from '../../utils/formatters';
import { Ionicons } from '@expo/vector-icons';

export const DriverHomeScreen: React.FC = () => {
  const { usuario } = useAuth();
  const [asignaciones, setAsignaciones] = useState<Viaje[]>([]);
  const [cargando, setCargando] = useState(true);
  const [errorMsg, setErrorMsg] = useState('');

  // Modal finalizar viaje
  const [modalFinalizar, setModalFinalizar] = useState(false);
  const [viajeFinalizar, setViajeFinalizar] = useState<Viaje | null>(null);
  const [motivo, setMotivo] = useState('');
  const [finalizando, setFinalizando] = useState(false);

  const cargarAsignaciones = useCallback(async (silencioso = false) => {
    if (!silencioso) setCargando(true);
    setErrorMsg('');
    try {
      const lista = await apiService.getMisAsignaciones();
      setAsignaciones(lista);
    } catch (e: any) {
      if (!silencioso) {
        setErrorMsg(e?.message || 'No se pudieron consultar tus viajes asignados.');
      }
    } finally {
      if (!silencioso) setCargando(false);
    }
  }, []);

  const abrirModalFinalizar = (viaje: Viaje) => {
    setViajeFinalizar(viaje);
    setMotivo('');
    setModalFinalizar(true);
  };

  const confirmarFinalizacion = async () => {
    if (!viajeFinalizar) return;
    if (!motivo.trim()) {
      Alert.alert('Motivo requerido', 'Debes indicar el motivo de por qué finalizas el viaje.');
      return;
    }
    setFinalizando(true);
    try {
      await apiService.finalizarViaje(viajeFinalizar.id_via, motivo.trim());
      setModalFinalizar(false);
      setViajeFinalizar(null);
      setMotivo('');
      await cargarAsignaciones(false);
      Alert.alert('Viaje finalizado', 'El viaje se ha marcado como finalizado correctamente.');
    } catch (e: any) {
      Alert.alert('Error', e?.message || 'No se pudo finalizar el viaje. Intenta de nuevo.');
    } finally {
      setFinalizando(false);
    }
  };

  useFocusEffect(
    useCallback(() => {
      cargarAsignaciones(false);
      const timer = setInterval(() => {
        cargarAsignaciones(true);
      }, 15000);
      return () => clearInterval(timer);
    }, [cargarAsignaciones])
  );

  return (
    <ScreenContainer>
      {/* Header Principal del Conductor */}
      <View style={styles.header}>
        <View style={styles.badgeRol}>
          <Ionicons name="car" size={16} color={colors.primary} />
          <Text style={styles.badgeRolText}>MÓDULO CONDUCTOR OFICIAL</Text>
        </View>
        <Text style={styles.title}>Mis Viajes Asignados</Text>
        <Text style={styles.subtitle}>
          Conductor: <Text style={styles.highlight}>{usuario?.nom_usu || 'Conductor'}</Text>
        </Text>
      </View>

      {/* Tarjeta compacta de identificación */}
      <Card style={styles.idCard}>
        <View style={styles.idCardHeader}>
          <View style={styles.avatarBadge}>
            <Text style={styles.avatarText}>
              {usuario?.nom_usu ? usuario.nom_usu.charAt(0).toUpperCase() : 'C'}
            </Text>
          </View>
          <View style={styles.idCardInfo}>
            <Text style={styles.conductorName}>{usuario?.nom_usu}</Text>
            <Text style={styles.conductorDoc}>Doc: {usuario?.num_doc_usu}</Text>
          </View>
          <TouchableOpacity activeOpacity={0.7} onPress={() => cargarAsignaciones(false)} style={styles.refreshBtn}>
            <Ionicons name="reload-outline" size={18} color={colors.primary} />
          </TouchableOpacity>
        </View>
      </Card>

      {/* Aviso informativo */}
      <View style={styles.readOnlyBanner}>
        <Ionicons name="information-circle-outline" size={16} color={colors.primary} />
        <Text style={styles.readOnlyText}>
          Viajes asignados por el Administrador. Si completaste un viaje en curso, puedes marcarlo como terminado.
        </Text>
      </View>

      {/* Listado de Viajes Asignados */}
      {cargando ? (
        <View style={styles.centerBox}>
          <ActivityIndicator size="large" color={colors.primary} />
          <Text style={styles.loadingText}>Consultando viajes asignados...</Text>
        </View>
      ) : errorMsg ? (
        <Card>
          <Text style={styles.errorText}>{errorMsg}</Text>
        </Card>
      ) : asignaciones.length === 0 ? (
        <Card style={styles.emptyCard}>
          <Ionicons name="bus-outline" size={40} color={colors.textSecondary} />
          <Text style={styles.emptyTitle}>Sin viajes asignados</Text>
          <Text style={styles.emptyDesc}>
            Aún no tienes viajes programados o asignados por el Administrador.
          </Text>
        </Card>
      ) : (
        asignaciones.map((viaje) => {
          const puedeFinalizar = viaje.est_via === 'En curso';
          return (
            <Card key={viaje.id_via} style={styles.tripCard}>
              <View style={styles.tripHeader}>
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

              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Fecha:</Text>
                <Text style={styles.infoValue}>{formatDate(viaje.fec_via)}</Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Hora de salida:</Text>
                <Text style={styles.infoValue}>{formatTime(viaje.hor_sal_via)}</Text>
              </View>
              {viaje.hor_lleg_via ? (
                <View style={styles.infoRow}>
                  <Text style={styles.infoLabel}>Llegada estimada:</Text>
                  <Text style={styles.infoValue}>{formatTime(viaje.hor_lleg_via)}</Text>
                </View>
              ) : null}
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Vehículo:</Text>
                <Text style={styles.infoValue}>
                  {viaje.vehiculo.pla_veh} ({viaje.vehiculo.mode_veh || 'Estándar'})
                </Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Cupos:</Text>
                <Text style={styles.infoValue}>
                  {viaje.cup_dis} / {viaje.cup_tot} disponibles
                </Text>
              </View>
              <View style={styles.infoRow}>
                <Text style={styles.infoLabel}>Tarifa:</Text>
                <Text style={[styles.infoValue, { color: colors.primary }]}>
                  {formatCurrency(viaje.val_via)}
                </Text>
              </View>

              {/* Botón Ya terminó viaje */}
              {puedeFinalizar && (
                <TouchableOpacity
                  style={styles.finishBtn}
                  onPress={() => abrirModalFinalizar(viaje)}
                  activeOpacity={0.8}
                >
                  <Ionicons name="checkmark-circle-outline" size={18} color={colors.surface} />
                  <Text style={styles.finishBtnText}>Ya terminó viaje</Text>
                </TouchableOpacity>
              )}
            </Card>
          );
        })
      )}

      {/* Modal Finalizar Viaje */}
      <Modal
        visible={modalFinalizar}
        transparent
        animationType="fade"
        onRequestClose={() => { if (!finalizando) setModalFinalizar(false); }}
      >
        <KeyboardAvoidingView
          style={styles.modalOverlay}
          behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
        >
          <View style={styles.modalBox}>
            <View style={styles.modalHeader}>
              <Ionicons name="checkmark-circle-outline" size={24} color={colors.success} />
              <Text style={styles.modalTitle}>Ya terminó viaje</Text>
            </View>

            {viajeFinalizar && (
              <Text style={styles.modalSubtitle}>
                Viaje #{viajeFinalizar.id_via} — {viajeFinalizar.ruta.ori_rut} → {viajeFinalizar.ruta.des_rut}
              </Text>
            )}

            <Text style={styles.modalLabel}>Motivo de finalización *</Text>
            <TextInput
              style={styles.modalInput}
              placeholder="Ej: Llegamos al destino antes de lo previsto, recorrido completado..."
              placeholderTextColor={colors.textSecondary}
              value={motivo}
              onChangeText={setMotivo}
              multiline
              numberOfLines={3}
              maxLength={300}
              editable={!finalizando}
            />
            <Text style={styles.charCount}>{motivo.length}/300 caracteres</Text>

            <View style={styles.modalActions}>
              <TouchableOpacity
                style={styles.btnSecondary}
                onPress={() => setModalFinalizar(false)}
                disabled={finalizando}
                activeOpacity={0.8}
              >
                <Text style={styles.btnSecondaryText}>Volver</Text>
              </TouchableOpacity>
              <TouchableOpacity
                style={[styles.btnSuccess, finalizando && { opacity: 0.6 }]}
                onPress={confirmarFinalizacion}
                disabled={finalizando}
                activeOpacity={0.8}
              >
                {finalizando ? (
                  <ActivityIndicator color={colors.surface} size="small" />
                ) : (
                  <>
                    <Ionicons name="checkmark-circle" size={16} color={colors.surface} />
                    <Text style={styles.btnSuccessText}>Confirmar finalización</Text>
                  </>
                )}
              </TouchableOpacity>
            </View>
          </View>
        </KeyboardAvoidingView>
      </Modal>
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  header: {
    marginBottom: spacing.md,
  },
  badgeRol: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 4,
    borderRadius: borderRadius.sm,
    gap: 6,
    marginBottom: spacing.xs,
    borderWidth: 1,
    borderColor: colors.border,
  },
  badgeRolText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primaryDark,
    letterSpacing: 0.5,
  },
  title: {
    fontSize: typography.sizes.xl,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  subtitle: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    marginTop: 2,
  },
  highlight: {
    color: colors.primary,
    fontWeight: typography.weights.bold,
  },
  idCard: {
    marginBottom: spacing.md,
  },
  idCardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.md,
  },
  avatarBadge: {
    width: 44,
    height: 44,
    borderRadius: 22,
    backgroundColor: colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
    ...shadows.card,
  },
  avatarText: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.surface,
  },
  idCardInfo: {
    flex: 1,
  },
  conductorName: {
    fontSize: typography.sizes.base,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  conductorDoc: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
  },
  refreshBtn: {
    width: 36,
    height: 36,
    borderRadius: borderRadius.md,
    backgroundColor: colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
  },
  readOnlyBanner: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primaryLight,
    borderRadius: borderRadius.md,
    padding: spacing.sm,
    marginBottom: spacing.md,
    gap: spacing.xs,
  },
  readOnlyText: {
    flex: 1,
    fontSize: typography.sizes.xs,
    color: colors.primaryDark,
  },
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
  emptyCard: {
    alignItems: 'center',
    paddingVertical: spacing['2xl'],
  },
  emptyTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginTop: spacing.md,
  },
  emptyDesc: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    textAlign: 'center',
    marginTop: spacing.xs,
  },
  tripCard: {
    marginBottom: spacing.md,
  },
  tripHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: spacing.sm,
  },
  idPill: {
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.sm,
  },
  idPillText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primary,
  },
  routeTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  routeName: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  divider: {
    height: 1,
    backgroundColor: colors.border,
    marginVertical: spacing.sm,
  },
  infoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 3,
  },
  infoLabel: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
  },
  infoValue: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.semibold,
    color: colors.text,
  },
  finishBtn: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.success,
    borderRadius: borderRadius.md,
    paddingVertical: spacing.sm,
    marginTop: spacing.md,
    gap: spacing.xs,
  },
  finishBtnText: {
    color: colors.surface,
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.bold,
  },
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0,0,0,0.55)',
    justifyContent: 'center',
    padding: spacing.lg,
  },
  modalBox: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.lg,
    padding: spacing.lg,
  },
  modalHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: spacing.sm,
    marginBottom: spacing.xs,
  },
  modalTitle: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.success,
  },
  modalSubtitle: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    marginBottom: spacing.md,
  },
  modalLabel: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.text,
    marginBottom: spacing.xs,
  },
  modalInput: {
    borderWidth: 1,
    borderColor: colors.border,
    borderRadius: borderRadius.md,
    padding: spacing.sm,
    fontSize: typography.sizes.sm,
    color: colors.text,
    textAlignVertical: 'top',
    minHeight: 80,
    backgroundColor: colors.background,
  },
  charCount: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    textAlign: 'right',
    marginTop: 4,
    marginBottom: spacing.md,
  },
  modalActions: {
    flexDirection: 'row',
    gap: spacing.sm,
  },
  btnSecondary: {
    flex: 1,
    paddingVertical: spacing.sm,
    borderRadius: borderRadius.md,
    borderWidth: 1,
    borderColor: colors.border,
    alignItems: 'center',
    justifyContent: 'center',
  },
  btnSecondaryText: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    fontWeight: typography.weights.semibold,
  },
  btnSuccess: {
    flex: 2,
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: colors.success,
    paddingVertical: spacing.sm,
    borderRadius: borderRadius.md,
    gap: spacing.xs,
  },
  btnSuccessText: {
    color: colors.surface,
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.bold,
  },
});
