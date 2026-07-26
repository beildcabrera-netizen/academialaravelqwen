import { create } from 'zustand';
import type { StoreProduct, StoreCategory, StoreSupplier, PaginatedResponse } from '../lib/types';
import { productsApi, categoriesApi, suppliersApi } from '../services/api';

interface ProductsState {
  products: StoreProduct[];
  categories: StoreCategory[];
  suppliers: StoreSupplier[];
  lowStockProducts: StoreProduct[];
  pagination: PaginatedResponse<StoreProduct> | null;
  loading: boolean;
  search: string;
  setSearch: (q: string) => void;
  fetchProducts: (params?: Record<string, string | number>) => Promise<void>;
  fetchProduct: (id: number) => Promise<StoreProduct>;
  createProduct: (data: Record<string, unknown>) => Promise<StoreProduct>;
  updateProduct: (id: number, data: Record<string, unknown>) => Promise<StoreProduct>;
  deleteProduct: (id: number) => Promise<void>;
  addVariant: (productId: number, data: Record<string, unknown>) => Promise<void>;
  adjustStock: (data: { product_id: number; variant_id?: number; quantity: number; reason: string }) => Promise<void>;
  fetchCategories: () => Promise<void>;
  createCategory: (data: Record<string, unknown>) => Promise<StoreCategory>;
  updateCategory: (id: number, data: Record<string, unknown>) => Promise<StoreCategory>;
  deleteCategory: (id: number) => Promise<void>;
  fetchSuppliers: (params?: Record<string, string | number>) => Promise<void>;
  fetchLowStock: () => Promise<void>;
}

export const useProductsStore = create<ProductsState>((set) => ({
  products: [],
  categories: [],
  suppliers: [],
  lowStockProducts: [],
  pagination: null,
  loading: false,
  search: '',

  setSearch: (q) => set({ search: q }),

  fetchProducts: async (params = {}) => {
    set({ loading: true });
    try {
      const result = await productsApi.list(params);
      set({ products: result.data, pagination: result });
    } finally {
      set({ loading: false });
    }
  },

  fetchProduct: async (id) => {
    return productsApi.get(id);
  },

  createProduct: async (data) => {
    const product = await productsApi.create(data);
    set((state) => ({ products: [product, ...state.products] }));
    return product;
  },

  updateProduct: async (id, data) => {
    const product = await productsApi.update(id, data);
    set((state) => ({
      products: state.products.map((p) => (p.id === id ? product : p)),
    }));
    return product;
  },

  deleteProduct: async (id) => {
    await productsApi.remove(id);
    set((state) => ({
      products: state.products.filter((p) => p.id !== id),
    }));
  },

  addVariant: async (productId, data) => {
    const variant = await productsApi.addVariant(productId, data);
    set((state) => ({
      products: state.products.map((p) =>
        p.id === productId
          ? { ...p, has_variants: true, variants: [...(p.variants || []), variant] }
          : p
      ),
    }));
  },

  adjustStock: async (data) => {
    await productsApi.adjustStock(data);
  },

  fetchCategories: async () => {
    const categories = await categoriesApi.list();
    set({ categories });
  },

  createCategory: async (data) => {
    const category = await categoriesApi.create(data);
    set((state) => ({ categories: [...state.categories, category] }));
    return category;
  },

  updateCategory: async (id, data) => {
    const category = await categoriesApi.update(id, data);
    set((state) => ({
      categories: state.categories.map((c) => (c.id === id ? category : c)),
    }));
    return category;
  },

  deleteCategory: async (id) => {
    await categoriesApi.remove(id);
    set((state) => ({
      categories: state.categories.filter((c) => c.id !== id),
    }));
  },

  fetchSuppliers: async (params = {}) => {
    const result = await suppliersApi.list(params);
    set({ suppliers: result.data });
  },

  fetchLowStock: async () => {
    const products = await productsApi.lowStock();
    set({ lowStockProducts: products });
  },
}));
