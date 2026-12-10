import React from 'react';
import { View, Text, StyleSheet, Alert, Platform, TouchableOpacity } from 'react-native';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { Card } from '../../components/common/Card';
import { Button } from '../../components/common/Button';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { useAuth } from '../../hooks/useAuth';
import { useNotification } from '../../context/NotificationContext';
import { ENV } from '../../config/env';
import { Ionicons } from '@expo/vector-icons';

export const ProfileScreen: React.FC = () => {
  const { usuario, logout, cargando } = useAuth();
  const { showNotification } = useNotification();

  const handleCerrarSesion = async () => {
    if (Platform.OS === 'web') {
      // En web, Alert no es modal bloqueante — usar window.confirm nativo
      const confirmar = typeof window !== 'undefined'
        ? window.confirm('¿Estás seguro de que deseas cerrar la sesión de SGET Móvil?')
        : true;
      if (!confirmar) return;
      try {
        await logout();
        showNotification('Has cerrado sesión correctamente.', 'info', 'Sesión finalizada');
      } catch {
        showNotification('No se pudo sincronizar el cierre con el servidor. Revisa tu conexión e inténtalo de nuevo.', 'error', 'No se cerró la sesión');
        return;
      }
      // Redirigir y limpiar historial en web para impedir el botón Atrás
      if (typeof window !== 'undefined') {
        window.history.replaceState(null, '', '/');
      }
    } else {
      Alert.alert(
        'Cerrar Sesión',
        '¿Estás seguro de que deseas salir de SGET Móvil?',
        [
          { text: 'Cancelar', style: 'cancel' },
          {
            text: 'Cerrar Sesión',
            style: 'destructive',
            onPress: async () => {
              try {
                await logout();
                showNotification('Has cerrado sesión correctamente.', 'info', 'Sesión finalizada');
              } catch {
                showNotification('No se pudo sincronizar el cierre con el servidor. Revisa tu conexión e inténtalo de nuevo.', 'error', 'No se cerró la sesión');
              }
            },
          },
        ]
      );
    }
  };

  return (
    <ScreenContainer>
      {/* Título de la pantalla */}
      <View style={styles.header}>
        <Text style={styles.title}>Perfil</Text>
        <Text style={styles.subtitle}>Información de la cuenta y sesión actual</Text>
      </View>

      {/* Tarjeta de Usuario */}
      <Card style={styles.userCard}>
        <View style={styles.avatarLarge}>
          <Text style={styles.avatarLargeText}>
            {usuario?.nom_usu ? usuario.nom_usu.charAt(0).toUpperCase() : 'A'}
          </Text>
        </View>

        <Text style={styles.userName}>{usuario?.nom_usu || 'Administrador'}</Text>
        <Text style={styles.userEmail}>{usuario?.corre_usu || 'admin@sget.com'}</Text>

        <View style={styles.roleBadge}>
          <Ionicons name="shield-checkmark" size={14} color={colors.primary} />
          <Text style={styles.roleText}>Administrador de Transporte</Text>
        </View>

        <View style={styles.detailsDivider} />

        <View style={styles.detailRow}>
          <Text style={styles.detailLabel}>Documento:</Text>
          <Text style={styles.detailValue}>{usuario?.num_doc_usu || '1.020.345.678'}</Text>
        </View>

        <View style={styles.detailRow}>
          <Text style={styles.detailLabel}>Estado de cuenta:</Text>
          <View style={styles.statusPill}>
            <View style={styles.statusDot} />
            <Text style={styles.statusPillText}>Activa y Autorizada</Text>
          </View>
        </View>

        <View style={styles.detailRow}>
          <Text style={styles.detailLabel}>Permiso operativo:</Text>
          <Text style={styles.detailValue}>Gestión de Viajes (CRUD)</Text>
        </View>
      </Card>

      {/* Información del Sistema y Entorno */}
      <Card style={styles.infoCard}>
        <Text style={styles.infoTitle}>Información de la Aplicación</Text>

        <View style={styles.infoItem}>
          <Text style={styles.infoLabel}>Versión:</Text>
          <Text style={styles.infoValue}>{ENV.APP_VERSION} (Build 1)</Text>
        </View>

        <View style={styles.infoItem}>
          <Text style={styles.infoLabel}>Plataforma:</Text>
          <Text style={styles.infoValue}>React Native + Expo SDK 58</Text>
        </View>

        <View style={styles.infoItem}>
          <Text style={styles.infoLabel}>Seguridad:</Text>
          <Text style={styles.infoValue}>Expo SecureStore (Cifrado local)</Text>
        </View>

        <View style={styles.infoItem}>
          <Text style={styles.infoLabel}>Backend:</Text>
          <Text style={styles.infoValue}>PHP 8 + MySQL/MariaDB</Text>
        </View>
      </Card>

      {/* Botón de Cierre de Sesión */}
      <Button
        title="Cerrar Sesión"
        variant="destructive"
        onPress={handleCerrarSesion}
        loading={cargando}
        icon={<Ionicons name="log-out-outline" size={20} color="#FFFFFF" />}
        style={styles.logoutButton}
      />
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  header: {
    marginBottom: spacing.lg,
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
  userCard: {
    alignItems: 'center',
    paddingVertical: spacing.xl,
  },
  avatarLarge: {
    width: 72,
    height: 72,
    borderRadius: 36,
    backgroundColor: colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.md,
    ...shadows.card,
  },
  avatarLargeText: {
    color: '#FFFFFF',
    fontSize: typography.sizes['2xl'],
    fontWeight: typography.weights.bold,
  },
  userName: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  userEmail: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
    marginTop: 2,
    marginBottom: spacing.md,
  },
  roleBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs,
    borderRadius: borderRadius.full,
    marginBottom: spacing.md,
  },
  roleText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.primary,
    marginLeft: 4,
  },
  detailsDivider: {
    width: '100%',
    height: 1,
    backgroundColor: colors.border,
    marginVertical: spacing.md,
  },
  detailRow: {
    width: '100%',
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    paddingVertical: spacing.xs,
  },
  detailLabel: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
  },
  detailValue: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.semibold,
    color: colors.text,
  },
  statusPill: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.status.enCurso.bg,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.full,
  },
  statusDot: {
    width: 6,
    height: 6,
    borderRadius: 3,
    backgroundColor: colors.success,
    marginRight: 4,
  },
  statusPillText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    color: colors.success,
  },
  infoCard: {
    marginBottom: spacing.xl,
  },
  infoTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginBottom: spacing.md,
  },
  infoItem: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: spacing.xs,
  },
  infoLabel: {
    fontSize: typography.sizes.sm,
    color: colors.textSecondary,
  },
  infoValue: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.medium,
    color: colors.text,
  },
  logoutButton: {
    marginBottom: spacing.xl,
  },
});
