import React, { useState, useEffect, useRef } from 'react';
import { View, Text, StyleSheet, KeyboardAvoidingView, Platform, TouchableOpacity } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { useNavigation } from '@react-navigation/native';
import { NativeStackNavigationProp } from '@react-navigation/native-stack';
import { AuthStackParamList } from '../../types/navigation.types';
import { colors } from '../../theme/colors';
import { spacing, borderRadius, shadows } from '../../theme/spacing';
import { typography } from '../../theme/typography';
import { Input } from '../../components/common/Input';
import { Button } from '../../components/common/Button';
import { Ionicons } from '@expo/vector-icons';
import { useAuth } from '../../hooks/useAuth';
import { useNotification } from '../../context/NotificationContext';
import { authService } from '../../services/authService';

type NavigationProp = NativeStackNavigationProp<AuthStackParamList, 'Login'>;

const MAX_INTENTOS = 3;
const BLOQUEO_SEGUNDOS = 60;

export const LoginScreen: React.FC = () => {
  const navigation = useNavigation<NavigationProp>();
  const { login, cargando } = useAuth();
  const { showNotification } = useNotification();
  const [identificador, setIdentificador] = useState('100001');
  const [password, setPassword] = useState('123456789');
  const [errorMsg, setErrorMsg] = useState('');

  // Control de intentos y bloqueo sincronizado con el backend
  const [intentosRestantes, setIntentosRestantes] = useState(MAX_INTENTOS);
  const [bloqueadoHasta, setBloqueadoHasta] = useState<number | null>(null);
  const [countdown, setCountdown] = useState(0);
  const timerRef = useRef<ReturnType<typeof setInterval> | null>(null);

  // Consultar estado real del bloqueo en el backend al cargar o cambiar identificador
  useEffect(() => {
    const idTrim = identificador.trim();
    if (!idTrim) {
      setIntentosRestantes(MAX_INTENTOS);
      setBloqueadoHasta(null);
      setCountdown(0);
      return;
    }

    let activo = true;
    const checkTimer = setTimeout(async () => {
      const status = await authService.getLoginStatus(idTrim);
      if (!activo) return;
      if (status.bloqueado && status.bloqueadoSegundos > 0) {
        setBloqueadoHasta(Date.now() + status.bloqueadoSegundos * 1000);
        setIntentosRestantes(0);
        setErrorMsg(
          `Has agotado tus intentos. Tu acceso está bloqueado durante ${status.bloqueadoSegundos} segundos`
        );
      } else {
        setBloqueadoHasta(null);
        setCountdown(0);
        setIntentosRestantes(status.intentosRestantes);
      }
    }, 250);

    return () => {
      activo = false;
      clearTimeout(checkTimer);
    };
  }, [identificador]);

  // Countdown timer mientras está bloqueado
  useEffect(() => {
    if (bloqueadoHasta === null) return;

    const tick = () => {
      const remaining = Math.ceil((bloqueadoHasta - Date.now()) / 1000);
      if (remaining <= 0) {
        setCountdown(0);
        setBloqueadoHasta(null);
        setIntentosRestantes(MAX_INTENTOS);
        setErrorMsg('');
        if (timerRef.current) clearInterval(timerRef.current);
      } else {
        setCountdown(remaining);
      }
    };

    tick();
    timerRef.current = setInterval(tick, 1000);
    return () => {
      if (timerRef.current) clearInterval(timerRef.current);
    };
  }, [bloqueadoHasta]);

  const estaBloqueado = bloqueadoHasta !== null && Date.now() < bloqueadoHasta;

  const handleLogin = async () => {
    if (estaBloqueado) return;

    setErrorMsg('');
    if (!identificador.trim() || !password.trim()) {
      const msg = 'Debes ingresar tu documento o correo y contraseña';
      setErrorMsg(msg);
      showNotification(msg, 'warning', 'Campos requeridos');
      return;
    }

    const res = await login(identificador, password);
    if (!res.success) {
      if (res.bloqueado) {
        const seg = res.bloqueadoSegundos && res.bloqueadoSegundos > 0 ? res.bloqueadoSegundos : BLOQUEO_SEGUNDOS;
        setBloqueadoHasta(Date.now() + seg * 1000);
        setIntentosRestantes(0);
        const msg = res.error || `Has agotado tus intentos. Tu acceso está bloqueado durante ${seg} segundos`;
        setErrorMsg(msg);
        showNotification(msg, 'error', 'Acceso bloqueado');
      } else if (res.intentosRestantes !== undefined) {
        setIntentosRestantes(res.intentosRestantes);
        const msg =
          res.error ||
          (res.intentosRestantes === 1
            ? 'Contraseña incorrecta. Te queda 1 intento'
            : `Contraseña incorrecta. Te quedan ${res.intentosRestantes} intentos`);
        setErrorMsg(msg);
        showNotification(msg, 'error', 'Credenciales incorrectas');
      } else {
        const msg = res.error || 'Contraseña o credenciales incorrectas';
        setErrorMsg(msg);
        showNotification(msg, 'error', 'Error de acceso');
      }
    } else {
      showNotification('Inicio de sesión exitoso', 'success', 'Bienvenido a SGET');
    }
  };

  return (
    <SafeAreaView style={styles.safeArea}>
      <KeyboardAvoidingView
        behavior={Platform.OS === 'ios' ? 'padding' : undefined}
        style={styles.keyboardContainer}
      >
        <View style={styles.contentContainer}>
          {/* Botón de Retorno a la Portada */}
          <TouchableOpacity
            activeOpacity={0.7}
            onPress={() => navigation.navigate('Welcome')}
            style={styles.backButton}
          >
            <Ionicons name="arrow-back" size={18} color={colors.text} />
            <Text style={styles.backButtonText}>Volver a la portada</Text>
          </TouchableOpacity>

          {/* Logo y Branding Superior */}
          <View style={styles.brandContainer}>
            <View style={styles.logoBadge}>
              <Ionicons name="bus" size={38} color={colors.primary} />
            </View>
            <Text style={styles.appTitle}>SGET Móvil</Text>
            <Text style={styles.appSubtitle}>
              Sistema de Gestión Empresarial de Transporte
            </Text>
            <View style={styles.adminRoleTag}>
              <Ionicons name="shield-checkmark" size={14} color={colors.primary} />
              <Text style={styles.adminRoleText}>Acceso Administrador y Conductor</Text>
            </View>
          </View>

          {/* Tarjeta de Formulario */}
          <View style={styles.formCard}>
            <Text style={styles.formTitle}>Iniciar Sesión</Text>
            <Text style={styles.formDescription}>
              Ingresa tus credenciales del sistema central SGET
            </Text>

            {errorMsg ? (
              <View style={[styles.errorBox, estaBloqueado && styles.errorBoxBlocked]}>
                <Ionicons name="alert-circle" size={18} color={colors.danger} />
                <Text style={styles.errorBoxText}>{errorMsg}</Text>
              </View>
            ) : null}

            {/* Contador regresivo visible cuando está bloqueado */}
            {estaBloqueado ? (
              <View style={styles.countdownBox}>
                <Ionicons name="time-outline" size={20} color={colors.danger} />
                <Text style={styles.countdownText}>
                  Podrás intentarlo en{' '}
                  <Text style={styles.countdownSeconds}>{countdown}s</Text>
                </Text>
              </View>
            ) : null}

            <Input
              label="Documento o Correo Institucional"
              placeholder="Ej. 100001 (Admin) o 100002 (Conductor)"
              value={identificador}
              onChangeText={setIdentificador}
              icon="person-outline"
              autoCapitalize="none"
              required
              editable={!estaBloqueado}
            />

            <Input
              label="Contraseña"
              placeholder="Ingresa tu contraseña"
              value={password}
              onChangeText={setPassword}
              secureTextEntry
              icon="lock-closed-outline"
              required
              editable={!estaBloqueado}
            />

            {/* Indicador de intentos restantes (solo cuando ya hubo un fallo) */}
            {!estaBloqueado && intentosRestantes < MAX_INTENTOS ? (
              <View style={styles.attemptsRow}>
                {Array.from({ length: MAX_INTENTOS }).map((_, i) => (
                  <View
                    key={i}
                    style={[
                      styles.attemptDot,
                      i < intentosRestantes ? styles.attemptDotActive : styles.attemptDotUsed,
                    ]}
                  />
                ))}
                <Text style={styles.attemptsText}>
                  {intentosRestantes} intento{intentosRestantes !== 1 ? 's' : ''} restante{intentosRestantes !== 1 ? 's' : ''}
                </Text>
              </View>
            ) : null}

            <Button
              title={estaBloqueado ? `Bloqueado (${countdown}s)` : 'Ingresar a la Plataforma'}
              onPress={handleLogin}
              loading={cargando && !estaBloqueado}
              style={styles.loginButton}
              iconRight={!estaBloqueado ? <Ionicons name="arrow-forward" size={18} color="#FFFFFF" /> : undefined}
              disabled={estaBloqueado}
            />
          </View>
        </View>
      </KeyboardAvoidingView>
    </SafeAreaView>
  );
};

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: colors.background,
  },
  keyboardContainer: {
    flex: 1,
  },
  contentContainer: {
    flex: 1,
    justifyContent: 'center',
    padding: spacing.xl,
  },
  backButton: {
    flexDirection: 'row',
    alignItems: 'center',
    alignSelf: 'flex-start',
    paddingVertical: spacing.xs + 2,
    paddingHorizontal: spacing.sm,
    marginBottom: spacing.md,
    borderRadius: borderRadius.md,
    backgroundColor: colors.surface,
    borderWidth: 1,
    borderColor: colors.border,
  },
  backButtonText: {
    fontSize: typography.sizes.xs,
    fontWeight: typography.weights.semibold,
    color: colors.text,
    marginLeft: 6,
  },
  brandContainer: {
    alignItems: 'center',
    marginBottom: spacing.xl,
  },
  logoBadge: {
    width: 68,
    height: 68,
    borderRadius: borderRadius.lg,
    backgroundColor: colors.primaryLight,
    alignItems: 'center',
    justifyContent: 'center',
    marginBottom: spacing.sm,
    ...shadows.card,
  },
  appTitle: {
    fontSize: typography.sizes['2xl'],
    fontWeight: typography.weights.bold,
    color: colors.text,
    letterSpacing: -0.5,
  },
  appSubtitle: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    textAlign: 'center',
    marginTop: 2,
    marginBottom: spacing.xs,
  },
  adminRoleTag: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.primaryLight,
    paddingHorizontal: spacing.md,
    paddingVertical: spacing.xs - 2,
    borderRadius: borderRadius.full,
  },
  adminRoleText: {
    fontSize: typography.sizes.xs - 1,
    fontWeight: typography.weights.semibold,
    color: colors.primary,
    marginLeft: 4,
  },
  formCard: {
    backgroundColor: colors.surface,
    borderRadius: borderRadius.xl,
    padding: spacing.xl,
    borderWidth: 1,
    borderColor: colors.border,
    ...shadows.modal,
  },
  formTitle: {
    fontSize: typography.sizes.lg,
    fontWeight: typography.weights.bold,
    color: colors.text,
    marginBottom: 4,
  },
  formDescription: {
    fontSize: typography.sizes.xs,
    color: colors.textSecondary,
    marginBottom: spacing.lg,
  },
  errorBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.dangerLight,
    padding: spacing.sm,
    borderRadius: borderRadius.md,
    marginBottom: spacing.md,
  },
  errorBoxBlocked: {
    borderWidth: 1,
    borderColor: colors.danger,
  },
  errorBoxText: {
    color: colors.danger,
    fontSize: typography.sizes.xs,
    marginLeft: spacing.xs,
    flex: 1,
  },
  countdownBox: {
    flexDirection: 'row',
    alignItems: 'center',
    backgroundColor: colors.dangerLight,
    padding: spacing.md,
    borderRadius: borderRadius.md,
    marginBottom: spacing.md,
    gap: spacing.xs,
  },
  countdownText: {
    color: colors.danger,
    fontSize: typography.sizes.sm,
    fontWeight: typography.weights.medium,
  },
  countdownSeconds: {
    color: colors.danger,
    fontWeight: typography.weights.bold,
    fontSize: typography.sizes.md,
  },
  attemptsRow: {
    flexDirection: 'row',
    alignItems: 'center',
    marginBottom: spacing.sm,
    gap: spacing.xs,
  },
  attemptDot: {
    width: 10,
    height: 10,
    borderRadius: 5,
  },
  attemptDotActive: {
    backgroundColor: colors.warning,
  },
  attemptDotUsed: {
    backgroundColor: colors.danger,
  },
  attemptsText: {
    fontSize: typography.sizes.xs,
    color: colors.warning,
    fontWeight: typography.weights.semibold,
    marginLeft: spacing.xs,
  },
  loginButton: {
    marginTop: spacing.sm,
  },
});
