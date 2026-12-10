import { NavigatorScreenParams } from '@react-navigation/native';

export type MainTabParamList = {
  Inicio: undefined;
  Viajes: undefined;
  Perfil: undefined;
};

export type DriverTabParamList = {
  DriverInicio: undefined;
  DriverPerfil: undefined;
};

export type AuthStackParamList = {
  Welcome: undefined;
  Login: undefined;
};

export type RootStackParamList = {
  Auth: NavigatorScreenParams<AuthStackParamList>;
  Main: NavigatorScreenParams<MainTabParamList>;
  Driver: NavigatorScreenParams<DriverTabParamList>;
  DetalleViaje: { id_via: number };
  CrearViaje: undefined;
  ModificarViaje: { id_via: number };
};
