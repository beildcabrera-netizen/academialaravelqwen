import { create } from 'zustand';
import type { Student, PaginatedResponse } from '../lib/types';
import { studentsApi } from '../services/api';

interface StudentsState {
  students: Student[];
  currentStudent: Student | null;
  pagination: PaginatedResponse<Student> | null;
  loading: boolean;
  search: string;
  setSearch: (q: string) => void;
  fetchStudents: (params?: Record<string, string | number>) => Promise<void>;
  fetchStudent: (id: number) => Promise<void>;
  createStudent: (data: Record<string, unknown>) => Promise<Student>;
  updateStudent: (id: number, data: Record<string, unknown>) => Promise<Student>;
  suspendStudent: (id: number) => Promise<void>;
  reactivateStudent: (id: number) => Promise<void>;
}

export const useStudentsStore = create<StudentsState>((set) => ({
  students: [],
  currentStudent: null,
  pagination: null,
  loading: false,
  search: '',

  setSearch: (q) => set({ search: q }),

  fetchStudents: async (params = {}) => {
    set({ loading: true });
    try {
      const result = await studentsApi.list(params);
      set({ students: result.data, pagination: result });
    } finally {
      set({ loading: false });
    }
  },

  fetchStudent: async (id) => {
    set({ loading: true });
    try {
      const student = await studentsApi.get(id);
      set({ currentStudent: student });
    } finally {
      set({ loading: false });
    }
  },

  createStudent: async (data) => {
    const student = await studentsApi.create(data);
    set((state) => ({ students: [student, ...state.students] }));
    return student;
  },

  updateStudent: async (id, data) => {
    const student = await studentsApi.update(id, data);
    set((state) => ({
      students: state.students.map((s) => (s.id === id ? student : s)),
      currentStudent: state.currentStudent?.id === id ? student : state.currentStudent,
    }));
    return student;
  },

  suspendStudent: async (id) => {
    const student = await studentsApi.suspend(id);
    set((state) => ({
      students: state.students.map((s) => (s.id === id ? student : s)),
      currentStudent: state.currentStudent?.id === id ? student : state.currentStudent,
    }));
  },

  reactivateStudent: async (id) => {
    const student = await studentsApi.reactivate(id);
    set((state) => ({
      students: state.students.map((s) => (s.id === id ? student : s)),
      currentStudent: state.currentStudent?.id === id ? student : state.currentStudent,
    }));
  },
}));
