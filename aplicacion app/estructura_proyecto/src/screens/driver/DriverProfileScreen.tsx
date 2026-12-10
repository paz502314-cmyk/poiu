import React from 'react';
import { View, Text, StyleSheet, Alert, Platform } from 'react-native';
import { ScreenContainer } from '../../components/common/ScreenContainer';
import { Card } from '../../components/common/Card';
import { Button } from '../../components/common/Button';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { useAuth } from '../../hooks/useAuth';
import { useNotification } from '../../context/NotificationContext';
import { Ionicons } from '@expo/vector-icons';

export const DriverProfileScreen: React.FC = () => {
  const { usuario, logout, cargando } = useAuth();
  const { showNotification } = useNotification();

  const handleCerrarSesion = async () => {
    if (Platform.OS === 'web') {
      const confirmar = typeof window !== 'undefined'
        ? window.confirm('¿Estás seguro de que deseas cerrar tu sesión de Conductor?')
        : true;
      if (!confirmar) return;
      try {
        await logout();
        showNotification('Has cerrado sesión correctamente.', 'info', 'Sesión finalizada');
      } catch {
        showNotification('No se pudo sincronizar el cierre con el servidor. Revisa tu conexión e inténtalo de nuevo.', 'error', 'No se cerró la sesión');
        return;
      }
      if (typeof window !== 'undefined') {
        window.history.replaceState(null, '', '/');
      }
    } else {
      Alert.alert(
        'Cerrar Sesión',
        '¿Estás seguro de que deseas cerrar tu sesión de Conductor?',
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
        <Text style={styles.title}>Perfil del Conductor</Text>
        <Text style={styles.subtitle}>Información de la cuenta y sesión actual</Text>
      </View>

      {/* Tarjeta de Conductor */}
      <Card style={styles.userCard}>
        <View style={styles.avatarLarge}>
          <Text style={styles.avatarLargeText}>
            {usuario?.nom_usu ? usuario.nom_usu.charAt(0).toUpperCase() : 'C'}
          </Text>
        </View>

        <Text style={styles.userName}>{usuario?.nom_usu || 'Conductor'}</Text>
        <Text style={styles.userEmail}>{usuario?.corre_usu || 'conductor@sget.local'}</Text>

        <View style={styles.roleBadge}>
          <Ionicons name="car" size={14} color={colors.primary} />
          <Text style={styles.roleText}>Conductor Oficial</Text>
        </View>

        <View style={styles.detailsDivider} />

        <View style={styles.detailRow}>
          <Text style={styles.detailLabel}>Documento:</Text>
          <Text style={styles.detailValue}>{usuario?.num_doc_usu || 'N/A'}</Text>
        </View>

        <View style={styles.detailRow}>
          <Text style={styles.detailLabel}>Rol ID:</Text>
          <Text style={styles.detailValue}>2 (Conductor)</Text>
        </View>

        <View style={styles.detailRow}>
          <Text style={styles.detailLabel}>Estado:</Text>
          <View style={styles.statusActiveBadge}>
            <Text style={styles.statusActiveText}>Activo</Text>
          </View>
        </View>
      </Card>

      {/* Botón de Cierre de Sesión */}
      <Button
        title="Cerrar Sesión"
        variant="outline"
        loading={cargando}
        onPress={handleCerrarSesion}
        icon={<Ionicons name="log-out-outline" size={20} color={colors.danger} />}
      />
    </ScreenContainer>
  );
};

const styles = StyleSheet.create({
  header: {
    marginBottom: spacing.lg,
  },
  title: {
    fontSize: typography.sizes['2xl'],
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  subtitle: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.regular,
    color: colors.textSecondary,
    marginTop: 2,
  },
  userCard: {
    alignItems: 'center',
    paddingVertical: spacing.xl,
    marginBottom: spacing.lg,
  },
  avatarLarge: {
    width: 80,
    height: 80,
    borderRadius: 40,
    backgroundColor: colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.md,
    ...shadows.card,
  },
  avatarLargeText: {
    fontSize: typography.sizes.xl,
    fontWeight: typography.weights.bold,
    color: colors.surface,
  },
  userName: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  userEmail: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.regular,
    color: colors.textSecondary,
    marginTop: 2,
    marginBottom: spacing.sm,
  },
  roleBadge: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 4,
    borderRadius: borderRadius.full,
    gap: 4,
    marginBottom: spacing.md,
    borderWidth: 1,
    borderColor: colors.border,
  },
  roleText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.medium,
    color: colors.primaryDark,
  },
  detailsDivider: {
    height: 1,
    backgroundColor: colors.border,
    width: '100%',
    marginVertical: spacing.md,
  },
  detailRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    width: '100%',
    paddingVertical: spacing.xs,
  },
  detailLabel: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.regular,
    color: colors.textSecondary,
  },
  detailValue: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.medium,
    color: colors.text,
  },
  statusActiveBadge: {
    backgroundColor: colors.successLight,
    paddingHorizontal: spacing.sm,
    paddingVertical: 2,
    borderRadius: borderRadius.sm,
  },
  statusActiveText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.medium,
    color: colors.success,
  },
});
