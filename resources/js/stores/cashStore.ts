import { create } from 'zustand';
import type { CashSession, CashMovement } from '../lib/types';
import { cashApi } from '../services/api';

interface CashState {
  currentSession: CashSession | null;
  sessions: CashSession[];
  movements: CashMovement[];
  loading: boolean;
  openSession: (amount: number, shift: string) => Promise<CashSession>;
  closeSession: (id: number, closingAmount: number) => Promise<CashSession>;
  forceCloseSession: (id: number, closingAmount: number, notes: string) => Promise<CashSession>;
  fetchSessions: (params?: Record<string, string | number>) => Promise<void>;
  fetchSession: (id: number) => Promise<void>;
  fetchMovements: (sessionId: number) => Promise<void>;
  addMovement: (sessionId: number, data: { type: string; module: string; amount: number; description: string }) => Promise<CashMovement>;
  refreshSession: () => Promise<void>;
}

export const useCashStore = create<CashState>((set, _get) => ({
  currentSession: null,
  sessions: [],
  movements: [],
  loading: false,

  openSession: async (amount, shift) => {
    const session = await cashApi.open({ opening_amount: amount, shift });
    set({ currentSession: session });
    return session;
  },

  closeSession: async (id, closingAmount) => {
    const session = await cashApi.close(id, { closing_amount: closingAmount });
    set({ currentSession: null });
    return session;
  },

  forceCloseSession: async (id, closingAmount, notes) => {
    const session = await cashApi.forceClose(id, { closing_amount: closingAmount, force_close_notes: notes });
    set({ currentSession: null });
    return session;
  },

  fetchSessions: async (params = {}) => {
    set({ loading: true });
    try {
      const result = await cashApi.list(params);
      set({ sessions: result.data });
    } finally {
      set({ loading: false });
    }
  },

  fetchSession: async (id) => {
    const session = await cashApi.get(id);
    set({ currentSession: session });
  },

  fetchMovements: async (sessionId) => {
    const movements = await cashApi.getMovements(sessionId);
    set({ movements });
  },

  addMovement: async (sessionId, data) => {
    const movement = await cashApi.addMovement(sessionId, data);
    set((state) => ({ movements: [...state.movements, movement] }));
    return movement;
  },

  refreshSession: async () => {
    const sessions = await cashApi.list({ status: 'open' });
    const openSession = sessions.data.find((s) => s.status === 'open');
    set({ currentSession: openSession || null });
  },
}));
