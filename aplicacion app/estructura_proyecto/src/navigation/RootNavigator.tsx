import React from 'react';
import { View, ActivityIndicator, StyleSheet } from 'react-native';
import { createNativeStackNavigator } from '@react-navigation/native-stack';
import { RootStackParamList } from '../types/navigation.types';
import { MainTabNavigator } from './MainTabNavigator';
import { DriverTabNavigator } from './DriverTabNavigator';
import { AuthNavigator } from './AuthNavigator';
import { DetalleViajeScreen } from '../screens/viajes/DetalleViajeScreen';
import { CrearViajeScreen } from '../screens/viajes/CrearViajeScreen';
import { ModificarViajeScreen } from '../screens/viajes/ModificarViajeScreen';
import { useAuth } from '../hooks/useAuth';
import { colors } from '../theme/colors';

const Stack = createNativeStackNavigator<RootStackParamList>();

export const RootNavigator: React.FC = () => {
  const { estaAutenticado, usuario, cargando } = useAuth();

  if (cargando) {
    return (
      <View style={styles.loadingContainer}>
        <ActivityIndicator size="large" color={colors.primary} />
      </View>
    );
  }

  return (
    <Stack.Navigator screenOptions={{ headerShown: false }}>
      {!estaAutenticado ? (
        <Stack.Screen name="Auth" component={AuthNavigator} />
      ) : usuario?.id_rol_usu === 2 ? (
        <Stack.Screen name="Driver" component={DriverTabNavigator} />
      ) : (
        <>
          <Stack.Screen name="Main" component={MainTabNavigator} />
          <Stack.Screen name="DetalleViaje" component={DetalleViajeScreen} />
          <Stack.Screen name="CrearViaje" component={CrearViajeScreen} />
          <Stack.Screen name="ModificarViaje" component={ModificarViajeScreen} />
        </>
      )}
    </Stack.Navigator>
  );
};

const styles = StyleSheet.create({
  loadingContainer: {
    flex: 1,
    backgroundColor: colors.background,
    alignItems: 'center',
    justifyContent: 'center',
  },
});
