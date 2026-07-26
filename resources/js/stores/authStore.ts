import { create } from 'zustand';
import type { User } from '../lib/types';
import { login as apiLogin, logout as apiLogout, getUser } from '../services/api';

interface AuthState {
  user: User | null;
  loading: boolean;
  login: (email: string, password: string) => Promise<void>;
  logout: () => Promise<void>;
  fetchUser: () => Promise<void>;
  hasRole: (...roles: string[]) => boolean;
  can: (permission: string) => boolean;
}

export const useAuthStore = create<AuthState>((set, get) => ({
  user: null,
  loading: true,

  login: async (email: string, password: string) => {
    const { user } = await apiLogin(email, password);
    set({ user });
  },

  logout: async () => {
    try {
      await apiLogout();
    } finally {
      set({ user: null });
    }
  },

  fetchUser: async () => {
    try {
      const user = await getUser();
      set({ user, loading: false });
    } catch {
      set({ user: null, loading: false });
    }
  },

  hasRole: (...roles: string[]) => {
    const { user } = get();
    return user ? roles.includes(user.role) : false;
  },

  can: (permission: string) => {
    const { user } = get();
    if (!user) return false;
    if (user.role === 'admin') return true;
    return (user as unknown as Record<string, unknown>)[permission] === true;
  },
}));
