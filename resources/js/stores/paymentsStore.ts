import { create } from 'zustand';
import type { AcademicPayment, CreditAdjustment, PaginatedResponse } from '../lib/types';
import { paymentsApi, creditAdjustmentsApi } from '../services/api';

interface PaymentsState {
  payments: AcademicPayment[];
  overduePayments: AcademicPayment[];
  creditAdjustments: CreditAdjustment[];
  creditBalance: number;
  pagination: PaginatedResponse<AcademicPayment> | null;
  loading: boolean;
  fetchPayments: (params?: Record<string, string | number>) => Promise<void>;
  createPayment: (data: Record<string, unknown>) => Promise<AcademicPayment>;
  getReceipt: (id: number) => Promise<Blob>;
  applyPromotion: (id: number, promotionId: number) => Promise<AcademicPayment>;
  fetchOverdue: () => Promise<void>;
  fetchCreditAdjustments: (params?: Record<string, string | number>) => Promise<void>;
  createCreditAdjustment: (data: { student_id: number; amount: number; reason: string }) => Promise<CreditAdjustment>;
  fetchCreditBalance: (studentId: number) => Promise<void>;
}

export const usePaymentsStore = create<PaymentsState>((set) => ({
  payments: [],
  overduePayments: [],
  creditAdjustments: [],
  creditBalance: 0,
  pagination: null,
  loading: false,

  fetchPayments: async (params = {}) => {
    set({ loading: true });
    try {
      const result = await paymentsApi.list(params);
      set({ payments: result.data, pagination: result });
    } finally {
      set({ loading: false });
    }
  },

  createPayment: async (data) => {
    const payment = await paymentsApi.create(data);
    set((state) => ({ payments: [payment, ...state.payments] }));
    return payment;
  },

  getReceipt: async (id) => {
    const response = await paymentsApi.getReceipt(id);
    return response.data as Blob;
  },

  applyPromotion: async (id, promotionId) => {
    const payment = await paymentsApi.applyPromotion(id, { promotion_id: promotionId });
    set((state) => ({
      payments: state.payments.map((p) => (p.id === id ? payment : p)),
    }));
    return payment;
  },

  fetchOverdue: async () => {
    const payments = await paymentsApi.overdue();
    set({ overduePayments: payments });
  },

  fetchCreditAdjustments: async (params = {}) => {
    set({ loading: true });
    try {
      const result = await creditAdjustmentsApi.list(params);
      set({ creditAdjustments: result.data });
    } finally {
      set({ loading: false });
    }
  },

  createCreditAdjustment: async (data) => {
    const adjustment = await creditAdjustmentsApi.create(data);
    set((state) => ({
      creditAdjustments: [adjustment, ...state.creditAdjustments],
    }));
    return adjustment;
  },

  fetchCreditBalance: async (studentId) => {
    const { balance } = await creditAdjustmentsApi.getBalance(studentId);
    set({ creditBalance: balance });
  },
}));
