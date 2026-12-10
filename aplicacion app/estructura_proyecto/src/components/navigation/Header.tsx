import React from 'react';
import { View, Text, StyleSheet, TouchableOpacity } from 'react-native';
import { colors } from '../../theme/colors';
import { spacing, borderRadius } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../../hooks/useAuth';
import { useNotification } from '../../context/NotificationContext';
import { useNavigation, NavigationProp } from '@react-navigation/native';
import { RootStackParamList } from '../../types/navigation.types';

interface HeaderProps {
  title?: string;
  subtitle?: string;
  showBack?: boolean;
  onBack?: () => void;
}

export const Header: React.FC<HeaderProps> = ({
  title,
  subtitle,
  showBack = false,
  onBack,
}) => {
  const { usuario } = useAuth();
  const { showNotification } = useNotification();
  const navigation = useNavigation<NavigationProp<RootStackParamList>>();
  const nombreAdmin = usuario?.nom_usu ? usuario.nom_usu.split(' ')[0] : 'Usuario';

  const handleAvatarPress = () => {
    // Navega a la pestaña de perfil según el rol: 1 = Admin, 2 = Conductor
    if (usuario?.id_rol_usu === 2) {
      navigation.navigate('Driver', { screen: 'DriverPerfil' });
    } else {
      navigation.navigate('Main', { screen: 'Perfil' });
    }
  };

  return (
    <View style={styles.headerContainer}>
      <View style={styles.leftContent}>
        {showBack ? (
          <TouchableOpacity activeOpacity={0.7} onPress={onBack} style={styles.backButton}>
            <Ionicons name="arrow-back" size={24} color={colors.text} />
          </TouchableOpacity>
        ) : (
          <View style={styles.logoBadge}>
            <Ionicons name="bus" size={20} color={colors.primary} />
          </View>
        )}

        <View style={styles.titlesWrapper}>
          <Text style={styles.greetingTitle} numberOfLines={1}>
            {title || `¡Hola, ${nombreAdmin}!`}
          </Text>
          <Text style={styles.greetingSubtitle} numberOfLines={1}>
            {subtitle || 'Gestiona y supervisa tus viajes'}
          </Text>
        </View>
      </View>

      <View style={styles.rightContent}>
        {/* Campana de notificaciones con badge */}
        <TouchableOpacity
          activeOpacity={0.7}
          style={styles.iconButton}
          onPress={() =>
            showNotification(
              `Sesión activa como ${usuario?.nom_usu || 'Usuario'}.`,
              'info',
              'Estado del sistema'
            )
          }
        >
          <Ionicons name="notifications-outline" size={22} color={colors.text} />
          <View style={styles.notificationBadge} />
        </TouchableOpacity>

        {/* Avatar — toca para ir al perfil */}
        <TouchableOpacity
          activeOpacity={0.8}
          onPress={handleAvatarPress}
          style={styles.avatarContainer}
          accessibilityLabel="Ver mi perfil"
          accessibilityRole="button"
        >
          <Text style={styles.avatarText}>
            {nombreAdmin.charAt(0).toUpperCase()}
          </Text>
          <View style={styles.onlineDot} />
        </TouchableOpacity>
      </View>
    </View>
  );
};

const styles = StyleSheet.create({
  headerContainer: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'space-between',
    paddingVertical: spacing.md,
    marginBottom: spacing.md,
  },
  leftContent: {
    flexDirection: 'row',
    alignItems: 'center',
    flex: 1,
    marginRight: spacing.sm,
  },
  backButton: {
    width: 40,
    height: 40,
    borderRadius: borderRadius.md,
    backgroundColor: colors.surface,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.sm,
    borderWidth: 1,
    borderColor: colors.border,
  },
  logoBadge: {
    width: 40,
    height: 40,
    borderRadius: borderRadius.md,
    backgroundColor: colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.sm,
  },
  titlesWrapper: {
    flex: 1,
  },
  greetingTitle: {
    fontSize: typography.sizes.md,
    fontWeight: typography.weights.bold,
    color: colors.text,
  },
  greetingSubtitle: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginTop: 2,
  },
  rightContent: {
    flexDirection: 'row',
    alignItems: 'center',
  },
  iconButton: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: colors.surface,
    alignItems: 'center',
    justifyContent: 'center',
    marginRight: spacing.sm,
    borderWidth: 1,
    borderColor: colors.border,
    position: 'relative',
  },
  notificationBadge: {
    width: 8,
    height: 8,
    borderRadius: 4,
    backgroundColor: colors.danger,
    position: 'absolute',
    top: 8,
    right: 8,
  },
  avatarContainer: {
    width: 38,
    height: 38,
    borderRadius: 19,
    backgroundColor: colors.primary,
    alignItems: 'center',
    justifyContent: 'center',
    position: 'relative',
  },
  avatarText: {
    color: '#FFFFFF',
    fontWeight: typography.weights.bold,
    fontSize: typography.sizes.base,
  },
  onlineDot: {
    width: 10,
    height: 10,
    borderRadius: 5,
    backgroundColor: colors.success,
    borderWidth: 2,
    borderColor: colors.surface,
    position: 'absolute',
    bottom: -1,
    right: -1,
  },
});
