import React, { createContext, useContext, useState, useEffect, ReactNode } from 'react';
import { Usuario } from '../types/auth.types';
import { authService, LoginResult } from '../services/authService';

interface AuthContextType {
  usuario: Usuario | null;
  estaAutenticado: boolean;
  cargando: boolean;
  login: (identificador: string, pass: string) => Promise<LoginResult>;
  logout: () => Promise<void>;
}

const AuthContext = createContext<AuthContextType | undefined>(undefined);

export const AuthProvider: React.FC<{ children: ReactNode }> = ({ children }) => {
  const [usuario, setUsuario] = useState<Usuario | null>(null);
  const [cargando, setCargando] = useState<boolean>(true);

  useEffect(() => {
    async function inicializarSesion() {
      try {
        const sesionActiva = await authService.hasActiveSession();
        if (sesionActiva) {
          const user = await authService.restoreSession();
          setUsuario(user);
        }
      } catch (e) {
        console.warn('Error al restaurar sesión:', e);
      } finally {
        setCargando(false);
      }
    }
    inicializarSesion();
  }, []);

  const login = async (identificador: string, pass: string): Promise<LoginResult> => {
    setCargando(true);
    try {
      const res = await authService.login(identificador, pass);
      if (res.success && res.usuario) {
        setUsuario(res.usuario);
        return { success: true, usuario: res.usuario };
      }
      return res;
    } finally {
      setCargando(false);
    }
  };

  const logout = async () => {
    setCargando(true);
    try {
      await authService.logout();
      setUsuario(null);
    } finally {
      setCargando(false);
    }
  };

  return (
    <AuthContext.Provider
      value={{
        usuario,
        estaAutenticado: Boolean(usuario),
        cargando,
        login,
        logout,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
};

export function useAuth(): AuthContextType {
  const context = useContext(AuthContext);
  if (!context) {
    throw new Error('useAuth debe ser utilizado dentro de un AuthProvider');
  }
  return context;
}
