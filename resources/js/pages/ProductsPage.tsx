import { useState, useEffect } from 'react';
import { productsApi, categoriesApi } from '../services/api';
import { useBarcodeListener, type BarcodeEvent } from '../hooks/useBarcodeListener';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Spinner } from '../components/ui/Spinner';
import { useToast } from '../components/ui/Toast';
import type { StoreProduct, StoreCategory } from '../lib/types';

interface ProductsPageProps {
  userRole: string;
}

export function ProductsPage({ userRole }: ProductsPageProps) {
  const [products, setProducts] = useState<StoreProduct[]>([]);
  const [categories, setCategories] = useState<StoreCategory[]>([]);
  const [loading, setLoading] = useState(true);
  const [search, setSearch] = useState('');
  const [categoryId, setCategoryId] = useState<number | ''>('');
  const { toast } = useToast();

  useBarcodeListener((event: BarcodeEvent) => {
    setSearch(event.barcode);
  });

  useEffect(() => {
    fetchProducts();
    fetchCategories();
  }, [search, categoryId]);

  const fetchProducts = async () => {
    setLoading(true);
    try {
      const params: Record<string, string | number> = {};
      if (search) params.search = search;
      if (categoryId) params.category_id = categoryId;
      const result = await productsApi.list(params);
      setProducts(result.data);
    } catch {
      toast('error', 'Error al cargar productos');
    } finally {
      setLoading(false);
    }
  };

  const fetchCategories = async () => {
    try {
      const data = await categoriesApi.list();
      setCategories(data);
    } catch {
      toast('error', 'Error al cargar categorias');
    }
  };

  const columns = [
    {
      key: 'name', header: 'Producto',
      render: (p: StoreProduct) => (
        <div>
          <p className="text-sm font-medium text-gray-900">{p.name}</p>
          {p.code && <p className="text-xs text-gray-500">{p.code}</p>}
        </div>
      ),
    },
    { key: 'sku', header: 'SKU', render: (p: StoreProduct) => p.code || '-' },
    { key: 'category', header: 'Categoria', render: (p: StoreProduct) => p.category?.name || '-' },
    { key: 'price', header: 'Precio', render: (p: StoreProduct) => <span className="font-semibold">Bs {p.sale_price.toFixed(2)}</span> },
    {
      key: 'stock', header: 'Stock',
      render: (p: StoreProduct) => (
        <span className={`font-medium ${p.stock <= p.minimum_stock ? 'text-[#FF4D4D]' : 'text-[#36D99C]'}`}>{p.stock}</span>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Productos</CardTitle>
        {userRole === 'admin' && <Button>Nuevo Producto</Button>}
      </div>

      <div className="flex gap-3">
        <Input
          placeholder="Buscar por nombre, SKU o codigo de barras..."
          value={search}
          onChange={(e) => setSearch(e.target.value)}
          className="flex-1"
        />
        <Select
          value={categoryId}
          onChange={(e) => setCategoryId(e.target.value ? Number(e.target.value) : '')}
          options={[{ value: '', label: 'Todas las categorias' }, ...categories.map(c => ({ value: c.id, label: c.name }))]}
        />
      </div>

      <p className="text-xs text-gray-400">Escanee codigo de barras para buscar rapidamente</p>

      <Card>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner size="lg" /></div>
        ) : (
          <Table columns={columns} data={products} emptyMessage="No hay productos" />
        )}
      </Card>
    </div>
  );
}
