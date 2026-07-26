import { useState, useEffect, useRef, useCallback } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { usePosStore } from '../stores/posStore';
import { useProductsStore } from '../stores/productsStore';
import { useCashStore } from '../stores/cashStore';
import { salesApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import { useBarcodeListener } from '../hooks/useBarcodeListener';
import type { BarcodeEvent } from '../hooks/useBarcodeListener';
import type { StoreProduct, StoreProductVariant, StoreSale } from '../lib/types';

function VariantSelectorModal({
  product, onSelect, onClose,
}: {
  product: StoreProduct;
  onSelect: (v: StoreProductVariant) => void;
  onClose: () => void;
}) {
  return (
    <div className="fixed inset-0 bg-black/50 flex items-center justify-center z-50" onClick={onClose}>
      <div className="bg-white rounded-2xl shadow-xl w-full max-w-md p-6" onClick={e => e.stopPropagation()}>
        <h3 className="text-lg font-semibold mb-1">{product.name}</h3>
        <p className="text-sm text-gray-500 mb-4">Seleccione una variante</p>
        <div className="space-y-2 max-h-64 overflow-y-auto">
          {product.variants?.map(v => (
            <button
              key={v.id}
              onClick={() => onSelect(v)}
              className="w-full text-left px-4 py-3 rounded-lg border hover:bg-gray-50 flex justify-between items-center"
            >
              <div>
                <p className="text-sm font-medium text-gray-900">{v.name}</p>
                <p className="text-xs text-gray-500">Stock: {v.stock}</p>
              </div>
              <span className="text-sm font-semibold text-[#6236FF]">Bs {Number(v.sale_price).toFixed(2)}</span>
            </button>
          ))}
        </div>
        <button onClick={onClose} className="w-full mt-4 text-sm text-gray-500 hover:underline">Cancelar</button>
      </div>
    </div>
  );
}

export function PosTerminalPage() {
  const {
    cart, paymentMethod, lastSale, loading,
    addToCart, updateQuantity, removeItem, setDiscount,
    setPaymentMethod, getSubtotal, getTotal, getDiscountAmount,
    clearCart, processSale,
  } = usePosStore();
  const { products, fetchProducts } = useProductsStore();
  const { currentSession, refreshSession } = useCashStore();
  const { toast } = useToast();
  const searchRef = useRef<HTMLInputElement>(null);

  const [search, setSearch] = useState('');
  const [searchResults, setSearchResults] = useState<StoreProduct[]>([]);
  const [searching, setSearching] = useState(false);
  const [discountType, setDiscountType] = useState<'percentage' | 'fixed'>('percentage');
  const [discountValue, setDiscountValue] = useState('');
  const [discountAuth, setDiscountAuth] = useState('');
  const [variantModalProduct, setVariantModalProduct] = useState<StoreProduct | null>(null);
  const [saleHistory, setSaleHistory] = useState<StoreSale[]>([]);
  const [discountThreshold, setDiscountThreshold] = useState(20);

  const fetchSaleHistory = useCallback(async () => {
    try {
      const result = await salesApi.list({ per_page: 5 });
      setSaleHistory(result.data);
    } catch { /* silent */ }
  }, []);

  useEffect(() => {
    refreshSession();
    fetchSaleHistory();
    const loadThreshold = async () => {
      try {
        const { settingsApi } = await import('../services/api');
        const settings = await settingsApi.list('cash');
        const t = settings.find((s: any) => s.key === 'global_discount_threshold');
        if (t) setDiscountThreshold(Number(t.value));
      } catch { /* silent */ }
    };
    loadThreshold();
  }, []);

  useEffect(() => {
    setSearchResults(products);
  }, [products]);

  useEffect(() => {
    if (lastSale) fetchSaleHistory();
  }, [lastSale, fetchSaleHistory]);

  const handleSearch = async () => {
    if (!search.trim()) { setSearchResults([]); return; }
    setSearching(true);
    try { await fetchProducts({ search, per_page: 20 }); } finally { setSearching(false); }
  };

  const handleAddProduct = (product: StoreProduct, variant?: StoreProductVariant | null) => {
    addToCart(product, variant ?? null);
    setSearch('');
    setSearchResults([]);
    toast('success', `${product.name} agregado al carrito`);
  };

  const handleProductClick = (product: StoreProduct) => {
    if (product.has_variants && product.variants && product.variants.length > 0) {
      setVariantModalProduct(product);
    } else {
      handleAddProduct(product, null);
    }
  };

  const handleApplyDiscount = () => {
    const val = parseFloat(discountValue);
    if (isNaN(val) || val <= 0) { toast('error', 'Ingrese un valor de descuento valido'); return; }
    if (discountType === 'percentage' && val > 100) { toast('error', 'El porcentaje no puede superar 100%'); return; }
    if (discountType === 'percentage' && val > discountThreshold && !discountAuth) {
      toast('error', `Descuento mayor al umbral (${discountThreshold}%). Se requiere autorizacion.`);
      return;
    }
    setDiscount({ type: discountType, value: val });
    toast('success', 'Descuento aplicado');
    setDiscountAuth('');
  };

  const handleProcessSale = async () => {
    if (cart.length === 0) { toast('error', 'El carrito esta vacio'); return; }
    if (!currentSession) { toast('error', 'No hay caja abierta. Abra una sesion primero.'); return; }
    try {
      await processSale();
      toast('success', 'Venta procesada correctamente');
      refreshSession();
    } catch { toast('error', 'Error al procesar la venta'); }
  };

  const onBarcodeScan = useCallback((event: BarcodeEvent) => {
    if (!search) {
      setSearch(event.barcode);
      fetchProducts({ search: event.barcode, per_page: 20 });
    }
  }, [search, fetchProducts]);
  useBarcodeListener(onBarcodeScan);

  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'F2') { e.preventDefault(); searchRef.current?.focus(); }
      if (e.key === 'F4' && cart.length > 0) { e.preventDefault(); clearCart(); toast('info', 'Carrito vaciado'); }
      if (e.key === 'F9') { e.preventDefault(); handleProcessSale(); }
    };
    document.addEventListener('keydown', handleKeyDown);
    return () => document.removeEventListener('keydown', handleKeyDown);
  }, [cart.length, clearCart, toast]);

  const PLACEHOLDER_IMG = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNDAiIGhlaWdodD0iNDAiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjQwIiBoZWlnaHQ9IjQwIiByeD0iOCIgZmlsbD0iI2U1ZTdlYiIvPjx0ZXh0IHg9IjIwIiB5PSIyNiIgdGV4dC1hbmNob3I9Im1pZGRsZSIgZmlsbD0iIzlDQTNBRiIgZm9udC1zaXplPSIxMiI+UDwvdGV4dD48L3N2Zz4=';

  return (
    <div className="flex gap-6 h-[calc(100vh-120px)]">
      {variantModalProduct && (
        <VariantSelectorModal
          product={variantModalProduct}
          onSelect={(v) => { handleAddProduct(variantModalProduct, v); setVariantModalProduct(null); }}
          onClose={() => setVariantModalProduct(null)}
        />
      )}

      <div className="flex-1 flex flex-col gap-4">
        <CardTitle>Terminal POS</CardTitle>

        <div className="flex gap-2">
          <Input
            ref={searchRef}
            placeholder="Buscar producto (F2)..."
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            onKeyDown={(e) => e.key === 'Enter' && handleSearch()}
            className="flex-1"
          />
          <Button onClick={handleSearch} loading={searching}>Buscar</Button>
        </div>

        {!currentSession && (
          <div className="bg-[#FF4D4D]/10 border border-[#FF4D4D]/30 rounded-lg p-4 text-sm text-[#FF4D4D]">
            No hay sesion de caja abierta. Abra una sesion para realizar ventas.
          </div>
        )}

        {searchResults.length > 0 && (
          <div className="border rounded-lg max-h-64 overflow-y-auto bg-white">
            {searchResults.map(p => (
              <button
                key={p.id}
                onClick={() => handleProductClick(p)}
                className="w-full text-left px-4 py-3 hover:bg-gray-50 border-b last:border-b-0 flex items-center gap-3"
              >
                <img
                  src={p.image_url || PLACEHOLDER_IMG}
                  alt=""
                  className="w-10 h-10 rounded object-cover flex-shrink-0"
                  onError={(e) => { (e.target as HTMLImageElement).src = PLACEHOLDER_IMG; }}
                />
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-medium text-gray-900 truncate">{p.name}</p>
                  <p className="text-xs text-gray-500">{p.code} | Stock: {p.stock}</p>
                </div>
                <span className="text-sm font-semibold text-[#6236FF]">Bs {Number(p.sale_price).toFixed(2)}</span>
              </button>
            ))}
          </div>
        )}

        <Card className="flex-1 overflow-hidden flex flex-col">
          <h3 className="text-sm font-semibold text-gray-500 uppercase mb-3">Carrito ({cart.length} items)</h3>
          <div className="flex-1 overflow-y-auto">
            {cart.length === 0 ? (
              <p className="text-sm text-gray-400 text-center py-8">Busque y agregue productos al carrito</p>
            ) : (
              <div className="space-y-2">
                {cart.map((item, idx) => (
                  <div key={idx} className="flex items-center gap-3 p-3 bg-gray-50 rounded-lg">
                    <img
                      src={item.product.image_url || PLACEHOLDER_IMG}
                      alt=""
                      className="w-8 h-8 rounded object-cover flex-shrink-0"
                      onError={(e) => { (e.target as HTMLImageElement).src = PLACEHOLDER_IMG; }}
                    />
                    <div className="flex-1 min-w-0">
                      <p className="text-sm font-medium text-gray-900 truncate">{item.product.name}</p>
                      {item.variant && <p className="text-xs text-gray-500">{item.variant.name}</p>}
                      <p className="text-xs text-gray-500">Bs {item.unit_price.toFixed(2)} c/u</p>
                    </div>
                    <div className="flex items-center gap-2">
                      <button onClick={() => updateQuantity(idx, item.quantity - 1)} className="w-7 h-7 rounded-full bg-gray-200 flex items-center justify-center text-sm hover:bg-gray-300">-</button>
                      <span className="w-8 text-center text-sm font-medium">{item.quantity}</span>
                      <button onClick={() => updateQuantity(idx, item.quantity + 1)} className="w-7 h-7 rounded-full bg-gray-200 flex items-center justify-center text-sm hover:bg-gray-300">+</button>
                    </div>
                    <p className="text-sm font-semibold w-20 text-right">Bs {(item.unit_price * item.quantity).toFixed(2)}</p>
                    <button onClick={() => removeItem(idx)} className="text-gray-400 hover:text-[#FF4D4D]">
                      <svg className="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M6 18L18 6M6 6l12 12" />
                      </svg>
                    </button>
                  </div>
                ))}
              </div>
            )}
          </div>
        </Card>

        {saleHistory.length > 0 && (
          <Card>
            <h3 className="text-sm font-semibold text-gray-500 uppercase mb-3">Ultimas ventas</h3>
            <div className="space-y-2">
              {saleHistory.map(s => (
                <div key={s.id} className="flex justify-between items-center text-sm py-1 border-b last:border-b-0">
                  <div>
                    <span className="font-medium text-gray-900">#{s.ticket_number}</span>
                    <span className="text-gray-400 ml-2">{new Date(s.created_at).toLocaleTimeString()}</span>
                  </div>
                  <span className="font-semibold text-[#6236FF]">Bs {Number(s.total).toFixed(2)}</span>
                </div>
              ))}
            </div>
          </Card>
        )}
      </div>

      <div className="w-80 flex flex-col gap-4">
        <Card className="flex-1">
          <h3 className="text-sm font-semibold text-gray-500 uppercase mb-4">Resumen</h3>
          <div className="space-y-3">
            <div className="flex justify-between text-sm">
              <span className="text-gray-500">Subtotal</span>
              <span className="font-medium">Bs {getSubtotal().toFixed(2)}</span>
            </div>
            {getDiscountAmount() > 0 && (
              <div className="flex justify-between text-sm">
                <span className="text-[#36D99C]">Descuento</span>
                <span className="font-medium text-[#36D99C]">-Bs {getDiscountAmount().toFixed(2)}</span>
              </div>
            )}
            <div className="border-t pt-3 flex justify-between">
              <span className="text-lg font-bold">Total</span>
              <span className="text-lg font-bold text-[#6236FF]">Bs {getTotal().toFixed(2)}</span>
            </div>
          </div>

          <div className="mt-6 space-y-3">
            <h4 className="text-xs font-semibold text-gray-500 uppercase">Descuento</h4>
            <div className="flex gap-2">
              <select value={discountType} onChange={(e) => setDiscountType(e.target.value as 'percentage' | 'fixed')} className="border rounded-lg px-2 py-2 text-sm">
                <option value="percentage">%</option>
                <option value="fixed">Bs</option>
              </select>
              <Input type="number" placeholder="0" value={discountValue} onChange={(e) => setDiscountValue(e.target.value)} className="flex-1" />
              <Button size="sm" variant="secondary" onClick={handleApplyDiscount}>Aplicar</Button>
            </div>
            {discountType === 'percentage' && parseFloat(discountValue) > discountThreshold && (
              <div className="space-y-2 p-3 bg-[#FF4D4D]/5 border border-[#FF4D4D]/20 rounded-lg">
                <p className="text-xs text-[#FF4D4D] font-medium">
                  Descuento requiere autorizacion (umbral: {discountThreshold}%)
                </p>
                <Input
                  placeholder="Email del autorizador"
                  value={discountAuth}
                  onChange={(e) => setDiscountAuth(e.target.value)}
                />
              </div>
            )}
          </div>

          <div className="mt-6 space-y-3">
            <h4 className="text-xs font-semibold text-gray-500 uppercase">Metodo de pago</h4>
            <div className="grid grid-cols-2 gap-2">
              {(['cash', 'card', 'transfer', 'other'] as const).map(m => (
                <button
                  key={m}
                  onClick={() => setPaymentMethod(m)}
                  className={`px-3 py-2 rounded-lg text-sm font-medium border transition-colors ${
                    paymentMethod === m
                      ? 'bg-[#6236FF] text-white border-[#6236FF]'
                      : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                  }`}
                >
                  {{ cash: 'Efectivo', card: 'Tarjeta', transfer: 'Transferencia', other: 'Otro' }[m]}
                </button>
              ))}
            </div>
          </div>

          <div className="mt-6">
            <Button className="w-full" size="lg" loading={loading} disabled={cart.length === 0 || !currentSession} onClick={handleProcessSale}>
              Procesar Venta (F9) - Bs {getTotal().toFixed(2)}
            </Button>
          </div>

          {cart.length > 0 && (
            <button onClick={() => { clearCart(); toast('info', 'Carrito vaciado'); }} className="w-full mt-2 text-sm text-[#FF4D4D] hover:underline">
              Vaciar carrito (F4)
            </button>
          )}
        </Card>

        {lastSale && (
          <Card className="border-[#36D99C]">
            <div className="text-center">
              <p className="text-sm text-[#36D99C] font-semibold">Venta completada</p>
              <p className="text-xs text-gray-500 mt-1">Ticket: {lastSale.ticket_number}</p>
              <p className="text-lg font-bold text-gray-900">Bs {Number(lastSale.total).toFixed(2)}</p>
            </div>
          </Card>
        )}
      </div>
    </div>
  );
}
