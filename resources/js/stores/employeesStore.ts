import { create } from 'zustand';
import type { Employee, PaginatedResponse } from '../lib/types';
import { employeesApi } from '../services/api';

interface EmployeesState {
  employees: Employee[];
  currentEmployee: Employee | null;
  pagination: PaginatedResponse<Employee> | null;
  loading: boolean;
  search: string;
  setSearch: (q: string) => void;
  fetchEmployees: (params?: Record<string, string | number>) => Promise<void>;
  fetchEmployee: (id: number) => Promise<void>;
  createEmployee: (data: Record<string, unknown>) => Promise<Employee>;
  updateEmployee: (id: number, data: Record<string, unknown>) => Promise<Employee>;
  updatePermissions: (id: number, perms: Record<string, boolean>) => Promise<void>;
  setActive: (id: number, active: boolean) => Promise<void>;
}

export const useEmployeesStore = create<EmployeesState>((set) => ({
  employees: [],
  currentEmployee: null,
  pagination: null,
  loading: false,
  search: '',

  setSearch: (q) => set({ search: q }),

  fetchEmployees: async (params = {}) => {
    set({ loading: true });
    try {
      const result = await employeesApi.list(params);
      set({ employees: result.data, pagination: result });
    } finally {
      set({ loading: false });
    }
  },

  fetchEmployee: async (id) => {
    set({ loading: true });
    try {
      const employee = await employeesApi.get(id);
      set({ currentEmployee: employee });
    } finally {
      set({ loading: false });
    }
  },

  createEmployee: async (data) => {
    const employee = await employeesApi.create(data);
    set((state) => ({ employees: [employee, ...state.employees] }));
    return employee;
  },

  updateEmployee: async (id, data) => {
    const employee = await employeesApi.update(id, data);
    set((state) => ({
      employees: state.employees.map((e) => (e.id === id ? employee : e)),
      currentEmployee: state.currentEmployee?.id === id ? employee : state.currentEmployee,
    }));
    return employee;
  },

  updatePermissions: async (id, perms) => {
    await employeesApi.updatePermissions(id, perms);
    const employee = await employeesApi.get(id);
    set((state) => ({
      employees: state.employees.map((e) => (e.id === id ? employee : e)),
      currentEmployee: state.currentEmployee?.id === id ? employee : state.currentEmployee,
    }));
  },

  setActive: async (id, active) => {
    const employee = await employeesApi.update(id, { is_active: active });
    set((state) => ({
      employees: state.employees.map((e) => (e.id === id ? employee : e)),
      currentEmployee: state.currentEmployee?.id === id ? employee : state.currentEmployee,
    }));
  },
}));
