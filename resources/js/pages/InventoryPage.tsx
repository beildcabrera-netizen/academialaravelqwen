import { useState, useEffect } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { inventoryApi, productsApi } from '../services/api';
import { useProductsStore } from '../stores/productsStore';
import { useToast } from '../components/ui/Toast';
import type { StoreInventoryMovement, StoreProduct } from '../lib/types';

export function InventoryPage() {
  const [movements, setMovements] = useState<StoreInventoryMovement[]>([]);
  const [pagination, setPagination] = useState<{ current_page: number; last_page: number; total: number; per_page: number } | null>(null);
  const [loading, setLoading] = useState(true);
  const [showAdjust, setShowAdjust] = useState(false);
  const [lowStock, _setLowStock] = useState<StoreProduct[]>([]);
  const [allProducts, setAllProducts] = useState<StoreProduct[]>([]);
  const { fetchLowStock } = useProductsStore();
  const { toast } = useToast();
  const [page, setPage] = useState(1);

  const [adjustForm, setAdjustForm] = useState({
    product_id: '',
    quantity: '',
    reason: '',
  });

  const fetchMovements = async (p = 1) => {
    setLoading(true);
    try {
      const result = await inventoryApi.list({ page: p, per_page: 20 });
      setMovements(result.data);
      setPagination(result);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchMovements(page);
    fetchLowStock();
    productsApi.list({ per_page: 100 }).then(r => setAllProducts(r.data)).catch(() => {});
  }, [page]);

  const handleAdjust = async () => {
    if (!adjustForm.product_id || !adjustForm.quantity || !adjustForm.reason) {
      toast('error', 'Complete todos los campos');
      return;
    }
    try {
      await inventoryApi.adjust({
        product_id: Number(adjustForm.product_id),
        quantity: Number(adjustForm.quantity),
        reason: adjustForm.reason,
      });
      toast('success', 'Stock ajustado correctamente');
      setShowAdjust(false);
      setAdjustForm({ product_id: '', quantity: '', reason: '' });
      fetchMovements(page);
      fetchLowStock();
    } catch {
      toast('error', 'Error al ajustar stock');
    }
  };

  const columns = [
    {
      key: 'product',
      header: 'Producto',
      render: (m: StoreInventoryMovement) => m.product?.name || `ID: ${m.product_id}`,
    },
    {
      key: 'type',
      header: 'Tipo',
      render: (m: StoreInventoryMovement) => {
        const labels: Record<string, string> = { sale: 'Venta', purchase: 'Compra', adjustment: 'Ajuste', return: 'Devolucion' };
        const colors: Record<string, string> = { sale: 'text-[#FF4D4D]', purchase: 'text-[#36D99C]', adjustment: 'text-yellow-600', return: 'text-[#80CFFF]' };
        return <span className={`font-medium ${colors[m.type] || ''}`}>{labels[m.type] || m.type}</span>;
      },
    },
    {
      key: 'quantity',
      header: 'Cantidad',
      render: (m: StoreInventoryMovement) => (
        <span className={m.quantity > 0 ? 'text-[#36D99C]' : 'text-[#FF4D4D]'}>
          {m.quantity > 0 ? '+' : ''}{m.quantity}
        </span>
      ),
    },
    { key: 'previous_stock', header: 'Stock Anterior' },
    { key: 'new_stock', header: 'Stock Nuevo' },
    { key: 'reason', header: 'Motivo', render: (m: StoreInventoryMovement) => m.reason || '-' },
    {
      key: 'created_at',
      header: 'Fecha',
      render: (m: StoreInventoryMovement) => new Date(m.created_at).toLocaleString('es-VE'),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Inventario</CardTitle>
        <Button onClick={() => setShowAdjust(true)}>Ajustar Stock</Button>
      </div>

      {/* Low stock alert */}
      {lowStock.length > 0 && (
        <Card className="border-l-4 border-l-[#FF4D4D]">
          <div className="flex items-center gap-3">
            <div className="w-10 h-10 rounded-full bg-[#FF4D4D]/10 flex items-center justify-center">
              <svg className="w-5 h-5 text-[#FF4D4D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
              </svg>
            </div>
            <div>
              <p className="text-sm font-semibold text-gray-900">{lowStock.length} productos con stock bajo</p>
              <p className="text-xs text-gray-500">{lowStock.map(p => p.name).join(', ')}</p>
            </div>
          </div>
        </Card>
      )}

      <Card>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={movements} emptyMessage="No hay movimientos de inventario" />
            {pagination && (
              <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />
            )}
          </>
        )}
      </Card>

      <Modal isOpen={showAdjust} onClose={() => setShowAdjust(false)} title="Ajustar Stock">
        <div className="space-y-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Producto</label>
            <select
              className="w-full px-3 py-2 border rounded-lg text-sm"
              value={adjustForm.product_id}
              onChange={e => setAdjustForm(f => ({ ...f, product_id: e.target.value }))}
            >
              <option value="">Seleccionar producto</option>
              {allProducts.map(p => (
                <option key={p.id} value={p.id}>{p.name} (Stock: {p.stock})</option>
              ))}
            </select>
          </div>
          <Input
            label="Cantidad (+ entrada, - salida)"
            type="number"
            required
            value={adjustForm.quantity}
            onChange={e => setAdjustForm(f => ({ ...f, quantity: e.target.value }))}
            hint="Use positivo para entradas, negativo para salidas"
          />
          <Input
            label="Motivo del ajuste"
            required
            value={adjustForm.reason}
            onChange={e => setAdjustForm(f => ({ ...f, reason: e.target.value }))}
            placeholder="Ej: Conteo fisico, merma, correccion"
          />
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowAdjust(false)}>Cancelar</Button>
            <Button onClick={handleAdjust}>Ajustar Stock</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
