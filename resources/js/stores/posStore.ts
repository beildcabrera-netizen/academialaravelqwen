import { create } from 'zustand';
import type { StoreProduct, StoreProductVariant, StoreSale } from '../lib/types';
import { salesApi } from '../services/api';

interface CartItem {
  product: StoreProduct;
  variant: StoreProductVariant | null;
  quantity: number;
  unit_price: number;
  discount_amount: number;
}

interface PosState {
  cart: CartItem[];
  discount: { type: 'percentage' | 'fixed'; value: number } | null;
  discountAuthorizedBy: number | null;
  paymentMethod: 'cash' | 'card' | 'transfer' | 'other';
  lastSale: StoreSale | null;
  loading: boolean;
  addToCart: (product: StoreProduct, variant?: StoreProductVariant | null, quantity?: number) => void;
  updateQuantity: (index: number, quantity: number) => void;
  removeItem: (index: number) => void;
  setDiscount: (discount: { type: 'percentage' | 'fixed'; value: number } | null) => void;
  setDiscountAuthorizedBy: (userId: number | null) => void;
  setPaymentMethod: (method: 'cash' | 'card' | 'transfer' | 'other') => void;
  getSubtotal: () => number;
  getTotal: () => number;
  getDiscountAmount: () => number;
  clearCart: () => void;
  processSale: () => Promise<StoreSale>;
}

export const usePosStore = create<PosState>((set, get) => ({
  cart: [],
  discount: null,
  discountAuthorizedBy: null,
  paymentMethod: 'cash',
  lastSale: null,
  loading: false,

  addToCart: (product, variant = null, quantity = 1) => {
    set((state) => {
      const existingIdx = state.cart.findIndex(
        (item) => item.product.id === product.id && item.variant?.id === variant?.id
      );
      if (existingIdx >= 0) {
        const newCart = [...state.cart];
        newCart[existingIdx] = {
          ...newCart[existingIdx],
          quantity: newCart[existingIdx].quantity + quantity,
        };
        return { cart: newCart };
      }
      return {
        cart: [
          ...state.cart,
          {
            product,
            variant,
            quantity,
            unit_price: variant?.sale_price ?? product.sale_price,
            discount_amount: 0,
          },
        ],
      };
    });
  },

  updateQuantity: (index, quantity) => {
    if (quantity <= 0) return get().removeItem(index);
    set((state) => {
      const newCart = [...state.cart];
      newCart[index] = { ...newCart[index], quantity };
      return { cart: newCart };
    });
  },

  removeItem: (index) => {
    set((state) => ({
      cart: state.cart.filter((_, i) => i !== index),
    }));
  },

  setDiscount: (discount) => set({ discount }),
  setDiscountAuthorizedBy: (userId) => set({ discountAuthorizedBy: userId }),
  setPaymentMethod: (method) => set({ paymentMethod: method }),

  getSubtotal: () => {
    return get().cart.reduce((sum, item) => sum + item.unit_price * item.quantity - item.discount_amount, 0);
  },

  getDiscountAmount: () => {
    const { discount } = get();
    if (!discount) return 0;
    const subtotal = get().getSubtotal();
    if (discount.type === 'percentage') {
      return Math.round(subtotal * discount.value) / 100;
    }
    return Math.min(discount.value, subtotal);
  },

  getTotal: () => {
    return get().getSubtotal() - get().getDiscountAmount();
  },

  clearCart: () => set({ cart: [], discount: null, discountAuthorizedBy: null }),

  processSale: async () => {
    const state = get();
    set({ loading: true });
    try {
      const payload = {
        items: state.cart.map((item) => ({
          product_id: item.product.id,
          variant_id: item.variant?.id ?? null,
          quantity: item.quantity,
          unit_price: item.unit_price,
          discount_amount: item.discount_amount,
        })),
        discount_type: state.discount?.type ?? null,
        discount_value: state.discount?.value ?? null,
        discount_authorized_by: state.discountAuthorizedBy,
        payment_method: state.paymentMethod,
      };
      const sale = await salesApi.create(payload);
      set({ lastSale: sale, cart: [], discount: null, discountAuthorizedBy: null });
      return sale;
    } finally {
      set({ loading: false });
    }
  },
}));
