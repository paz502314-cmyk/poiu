import React, {
  createContext,
  useContext,
  useState,
  useCallback,
  useRef,
  useEffect,
  ReactNode,
} from 'react';
import {
  View,
  Text,
  StyleSheet,
  TouchableOpacity,
  Platform,
} from 'react-native';
import { Ionicons } from '@expo/vector-icons';
import { colors } from '../theme/colors';
import { spacing, borderRadius, shadows } from '../theme/spacing';
import { typography } from '../theme/typography';

export type NotificationType = 'success' | 'error' | 'warning' | 'info';

export interface AppNotification {
  id: string;
  type: NotificationType;
  title?: string;
  message: string;
  createdAt: number;
}

interface NotificationContextType {
  notifications: AppNotification[];
  showNotification: (
    message: string,
    type?: NotificationType,
    title?: string
  ) => void;
  dismissNotification: (id: string) => void;
}

const DURATION_MS = 20000; // 20 segundos exactos

const NotificationContext = createContext<NotificationContextType | undefined>(
  undefined
);

export const NotificationProvider: React.FC<{ children: ReactNode }> = ({
  children,
}) => {
  const [notifications, setNotifications] = useState<AppNotification[]>([]);
  const timersRef = useRef<Map<string, ReturnType<typeof setTimeout>>>(
    new Map()
  );

  const dismissNotification = useCallback((id: string) => {
    const timer = timersRef.current.get(id);
    if (timer) {
      clearTimeout(timer);
      timersRef.current.delete(id);
    }
    setNotifications((prev) => prev.filter((n) => n.id !== id));
  }, []);

  const showNotification = useCallback(
    (message: string, type: NotificationType = 'info', title?: string) => {
      const cleanMsg = message.trim();
      if (!cleanMsg) return;

      setNotifications((prev) => {
        // Evitar notificaciones duplicadas activas con el mismo tipo y mensaje
        const existe = prev.some(
          (n) => n.type === type && n.message === cleanMsg
        );
        if (existe) return prev;

        const id = `${Date.now()}_${Math.random().toString(36).slice(2, 8)}`;
        const nueva: AppNotification = {
          id,
          type,
          title,
          message: cleanMsg,
          createdAt: Date.now(),
        };

        const timer = setTimeout(() => {
          timersRef.current.delete(id);
          setNotifications((curr) => curr.filter((item) => item.id !== id));
        }, DURATION_MS);

        timersRef.current.set(id, timer);
        return [nueva, ...prev].slice(0, 4);
      });
    },
    []
  );

  useEffect(() => {
    const timers = timersRef.current;
    return () => {
      timers.forEach((t) => clearTimeout(t));
      timers.clear();
    };
  }, []);

  const getVisuals = (type: NotificationType) => {
    switch (type) {
      case 'success':
        return {
          bg: '#ECFDF5',
          border: colors.success,
          text: '#065F46',
          icon: 'checkmark-circle' as const,
          iconColor: colors.success,
          defaultTitle: 'Operación exitosa',
        };
      case 'error':
        return {
          bg: '#FEF2F2',
          border: colors.danger,
          text: '#991B1B',
          icon: 'alert-circle' as const,
          iconColor: colors.danger,
          defaultTitle: 'Error',
        };
      case 'warning':
        return {
          bg: '#FFFBEB',
          border: colors.warning,
          text: '#92400E',
          icon: 'warning' as const,
          iconColor: colors.warning,
          defaultTitle: 'Atención',
        };
      case 'info':
      default:
        return {
          bg: '#EFF6FF',
          border: colors.primary,
          text: '#1E40AF',
          icon: 'information-circle' as const,
          iconColor: colors.primary,
          defaultTitle: 'Notificación',
        };
    }
  };

  return (
    <NotificationContext.Provider
      value={{ notifications, showNotification, dismissNotification }}
    >
      {children}

      {notifications.length > 0 ? (
        <View pointerEvents="box-none" style={styles.overlayContainer}>
          {notifications.map((n) => {
            const v = getVisuals(n.type);
            return (
              <View
                key={n.id}
                style={[
                  styles.banner,
                  { backgroundColor: v.bg, borderLeftColor: v.border },
                ]}
              >
                <Ionicons
                  name={v.icon}
                  size={22}
                  color={v.iconColor}
                  style={styles.bannerIcon}
                />
                <View style={styles.bannerContent}>
                  <Text style={[styles.bannerTitle, { color: v.text }]}>
                    {n.title || v.defaultTitle}
                  </Text>
                  <Text style={[styles.bannerMessage, { color: v.text }]}>
                    {n.message}
                  </Text>
                </View>
                <TouchableOpacity
                  onPress={() => dismissNotification(n.id)}
                  style={styles.closeBtn}
                  hitSlop={{ top: 8, bottom: 8, left: 8, right: 8 }}
                >
                  <Ionicons name="close" size={18} color={v.text} />
                </TouchableOpacity>
              </View>
            );
          })}
        </View>
      ) : null}
    </NotificationContext.Provider>
  );
};

export function useNotification(): NotificationContextType {
  const ctx = useContext(NotificationContext);
  if (!ctx) {
    throw new Error(
      'useNotification debe utilizarse dentro de un NotificationProvider'
    );
  }
  return ctx;
}

const styles = StyleSheet.create({
  overlayContainer: {
    position: Platform.OS === 'web' ? ('fixed' as any) : 'absolute',
    top: Platform.OS === 'web' ? 16 : 48,
    left: 16,
    right: 16,
    zIndex: 99999,
    elevation: 99999,
    alignItems: 'center',
    gap: spacing.sm,
  },
  banner: {
    width: '100%',
    maxWidth: 520,
    flexDirection: 'row',
    alignItems: 'flex-start',
    padding: spacing.md,
    borderRadius: borderRadius.md,
    borderLeftWidth: 4,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.modal,
  },
  bannerIcon: {
    marginRight: spacing.sm,
    marginTop: 1,
  },
  bannerContent: {
    flex: 1,
  },
  bannerTitle: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.bold,
    marginBottom: 2,
  },
  bannerMessage: {
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.medium,
  },
  closeBtn: {
    marginLeft: spacing.sm,
    padding: 2,
  },
});
