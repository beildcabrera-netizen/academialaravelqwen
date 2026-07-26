import { useState, useEffect } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { suppliersApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import type { StoreSupplier } from '../lib/types';

export function SuppliersPage() {
  const [suppliers, setSuppliers] = useState<StoreSupplier[]>([]);
  const [pagination, setPagination] = useState<{ current_page: number; last_page: number; total: number; per_page: number } | null>(null);
  const [loading, setLoading] = useState(true);
  const [showForm, setShowForm] = useState(false);
  const [editing, setEditing] = useState<StoreSupplier | null>(null);
  const { toast } = useToast();
  const [page, setPage] = useState(1);

  const [form, setForm] = useState({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    address: '',
    notes: '',
  });

  const fetchSuppliers = async (p = 1) => {
    setLoading(true);
    try {
      const result = await suppliersApi.list({ page: p, per_page: 15 });
      setSuppliers(result.data);
      setPagination(result);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchSuppliers(page);
  }, [page]);

  const openCreate = () => {
    setEditing(null);
    setForm({ name: '', contact_person: '', phone: '', email: '', address: '', notes: '' });
    setShowForm(true);
  };

  const openEdit = (s: StoreSupplier) => {
    setEditing(s);
    setForm({
      name: s.name,
      contact_person: s.contact_person || '',
      phone: s.phone || '',
      email: s.email || '',
      address: s.address || '',
      notes: s.notes || '',
    });
    setShowForm(true);
  };

  const handleSave = async () => {
    if (!form.name) {
      toast('error', 'El nombre es obligatorio');
      return;
    }
    try {
      if (editing) {
        await suppliersApi.create({ ...form, id: editing.id });
        toast('success', 'Proveedor actualizado');
      } else {
        await suppliersApi.create(form);
        toast('success', 'Proveedor creado');
      }
      setShowForm(false);
      fetchSuppliers(page);
    } catch {
      toast('error', 'Error al guardar el proveedor');
    }
  };

  const columns = [
    { key: 'name', header: 'Nombre' },
    { key: 'contact_person', header: 'Contacto', render: (s: StoreSupplier) => s.contact_person || '-' },
    { key: 'phone', header: 'Telefono', render: (s: StoreSupplier) => s.phone || '-' },
    { key: 'email', header: 'Email', render: (s: StoreSupplier) => s.email || '-' },
    {
      key: 'actions',
      header: '',
      render: (s: StoreSupplier) => (
        <Button size="sm" variant="ghost" onClick={() => openEdit(s)}>Editar</Button>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Proveedores</CardTitle>
        <Button onClick={openCreate}>Agregar Proveedor</Button>
      </div>

      <Card>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={suppliers} emptyMessage="No hay proveedores registrados" />
            {pagination && (
              <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />
            )}
          </>
        )}
      </Card>

      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title={editing ? 'Editar Proveedor' : 'Agregar Proveedor'}>
        <div className="space-y-4">
          <Input label="Nombre" required value={form.name} onChange={e => setForm(f => ({ ...f, name: e.target.value }))} />
          <div className="grid grid-cols-2 gap-4">
            <Input label="Persona de contacto" value={form.contact_person} onChange={e => setForm(f => ({ ...f, contact_person: e.target.value }))} />
            <Input label="Telefono" value={form.phone} onChange={e => setForm(f => ({ ...f, phone: e.target.value }))} />
          </div>
          <Input label="Email" type="email" value={form.email} onChange={e => setForm(f => ({ ...f, email: e.target.value }))} />
          <Input label="Direccion" value={form.address} onChange={e => setForm(f => ({ ...f, address: e.target.value }))} />
          <Input label="Notas" value={form.notes} onChange={e => setForm(f => ({ ...f, notes: e.target.value }))} />
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowForm(false)}>Cancelar</Button>
            <Button onClick={handleSave}>{editing ? 'Actualizar' : 'Crear'}</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
