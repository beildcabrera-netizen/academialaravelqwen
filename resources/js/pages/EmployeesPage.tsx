import { useState, useEffect } from 'react';
import { useEmployeesStore } from '../stores/employeesStore';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { useToast } from '../components/ui/Toast';
import type { Employee } from '../lib/types';
import { ROLE_LABELS } from '../lib/types';

interface EmployeesPageProps {
  onViewEmployee?: (id: number) => void;
}

export function EmployeesPage({ onViewEmployee }: EmployeesPageProps) {
  const { employees, pagination, loading, fetchEmployees, createEmployee, updatePermissions, setActive } = useEmployeesStore();
  const [showForm, setShowForm] = useState(false);
  const [showPerms, setShowPerms] = useState(false);
  const [showDeactivate, setShowDeactivate] = useState(false);
  const [selectedEmployee, setSelectedEmployee] = useState<Employee | null>(null);
  const { toast } = useToast();
  const [page, setPage] = useState(1);

  const [form, setForm] = useState({
    first_name: '',
    last_name: '',
    ci: '',
    phone: '',
    email: '',
    password: '',
    role: 'receptionist',
    attendance_required: false,
    salary_type: 'none',
    hourly_rate: '',
    fixed_salary: '',
    attendance_policy: '',
    hire_date: new Date().toISOString().split('T')[0],
  });

  const [perms, setPerms] = useState({
    can_force_close_cash: false,
    can_approve_discounts: false,
  });

  useEffect(() => {
    fetchEmployees({ page, per_page: 15 });
  }, [page]);

  const handleCreate = async () => {
    if (!form.first_name || !form.last_name || !form.email) {
      toast('error', 'Complete los campos obligatorios');
      return;
    }
    try {
      await createEmployee({
        first_name: form.first_name, last_name: form.last_name, ci: form.ci,
        phone: form.phone, email: form.email, password: form.password, role: form.role,
        attendance_required: form.attendance_required, salary_type: form.salary_type,
        hourly_rate: form.hourly_rate ? Number(form.hourly_rate) : null,
        fixed_salary: form.fixed_salary ? Number(form.fixed_salary) : null,
        attendance_policy: form.attendance_policy || null, hire_date: form.hire_date,
      });
      toast('success', 'Empleado creado correctamente');
      setShowForm(false);
      fetchEmployees({ page, per_page: 15 });
    } catch {
      toast('error', 'Error al crear el empleado');
    }
  };

  const openPermissions = (emp: Employee) => {
    setSelectedEmployee(emp);
    setPerms({
      can_force_close_cash: emp.user?.can_force_close_cash || false,
      can_approve_discounts: emp.user?.can_approve_discounts || false,
    });
    setShowPerms(true);
  };

  const handleSavePerms = async () => {
    if (!selectedEmployee) return;
    try {
      await updatePermissions(selectedEmployee.id, perms);
      toast('success', 'Permisos actualizados');
      setShowPerms(false);
    } catch {
      toast('error', 'Error al actualizar permisos');
    }
  };

  const handleToggleActive = async () => {
    if (!selectedEmployee) return;
    try {
      await setActive(selectedEmployee.id, !selectedEmployee.is_active);
      toast('success', selectedEmployee.is_active ? 'Empleado desactivado' : 'Empleado activado');
      setShowDeactivate(false);
    } catch {
      toast('error', 'Error al cambiar estado del empleado');
    }
  };

  const columns = [
    {
      key: 'name', header: 'Nombre',
      render: (e: Employee) => (
        <button onClick={() => onViewEmployee?.(e.id)} className="text-[#6236FF] hover:underline font-medium">
          {e.person ? `${e.person.first_name} ${e.person.last_name}` : '-'}
        </button>
      ),
    },
    { key: 'ci', header: 'CI', render: (e: Employee) => e.person?.ci || '-' },
    { key: 'role', header: 'Rol', render: (e: Employee) => e.user ? ROLE_LABELS[e.user.role] || e.user.role : 'Sin usuario' },
    { key: 'salary_type', header: 'Tipo Salario', render: (e: Employee) => ({ none: 'N/A', hourly: 'Por hora', daily: 'Por dia', weekly: 'Semanal', biweekly: 'Quincenal', monthly: 'Mensual' }[e.salary_type] || e.salary_type) },
    { key: 'hire_date', header: 'Ingreso', render: (e: Employee) => new Date(e.hire_date).toLocaleDateString('es-VE') },
    {
      key: 'actions', header: '',
      render: (e: Employee) => (
        <div className="flex gap-1">
          {e.user && <Button size="sm" variant="ghost" onClick={() => openPermissions(e)}>Permisos</Button>}
          <Button size="sm" variant={e.is_active ? 'danger' : 'success'} onClick={() => { setSelectedEmployee(e); setShowDeactivate(true); }}>
            {e.is_active ? 'Desactivar' : 'Activar'}
          </Button>
        </div>
      ),
    },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Usuarios y Empleados</CardTitle>
        <Button onClick={() => { setForm(f => ({ ...f, first_name: '', last_name: '', ci: '', phone: '', email: '', password: '' })); setShowForm(true); }}>Crear Empleado</Button>
      </div>

      <Card>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={employees} emptyMessage="No hay empleados" />
            {pagination && (
              <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />
            )}
          </>
        )}
      </Card>

      <Modal isOpen={showForm} onClose={() => setShowForm(false)} title="Crear Empleado" size="lg">
        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-4">
            <Input label="Nombre" required value={form.first_name} onChange={e => setForm(f => ({ ...f, first_name: e.target.value }))} />
            <Input label="Apellido" required value={form.last_name} onChange={e => setForm(f => ({ ...f, last_name: e.target.value }))} />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <Input label="CI" value={form.ci} onChange={e => setForm(f => ({ ...f, ci: e.target.value }))} />
            <Input label="Telefono" value={form.phone} onChange={e => setForm(f => ({ ...f, phone: e.target.value }))} />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <Input label="Email" type="email" required value={form.email} onChange={e => setForm(f => ({ ...f, email: e.target.value }))} />
            <Input label="Contrasena" type="password" value={form.password} onChange={e => setForm(f => ({ ...f, password: e.target.value }))} />
          </div>
          <Select label="Rol" value={form.role} onChange={e => setForm(f => ({ ...f, role: e.target.value }))} options={Object.entries(ROLE_LABELS).map(([v, l]) => ({ value: v, label: l }))} />
          <div className="grid grid-cols-2 gap-4">
            <Select label="Tipo de salario" value={form.salary_type} onChange={e => setForm(f => ({ ...f, salary_type: e.target.value }))} options={[{ value: 'none', label: 'N/A' }, { value: 'hourly', label: 'Por hora' }, { value: 'daily', label: 'Por dia' }, { value: 'weekly', label: 'Semanal' }, { value: 'biweekly', label: 'Quincenal' }, { value: 'monthly', label: 'Mensual' }]} />
            <Input label="Fecha de ingreso" type="date" value={form.hire_date} onChange={e => setForm(f => ({ ...f, hire_date: e.target.value }))} />
          </div>
          <div className="grid grid-cols-2 gap-4">
            <Input label="Tarifa por hora" type="number" step="0.01" value={form.hourly_rate} onChange={e => setForm(f => ({ ...f, hourly_rate: e.target.value }))} />
            <Input label="Salario fijo" type="number" step="0.01" value={form.fixed_salary} onChange={e => setForm(f => ({ ...f, fixed_salary: e.target.value }))} />
          </div>
          <label className="flex items-center gap-2">
            <input type="checkbox" checked={form.attendance_required} onChange={e => setForm(f => ({ ...f, attendance_required: e.target.checked }))} className="rounded" />
            <span className="text-sm text-gray-700">Requiere control de asistencia</span>
          </label>
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowForm(false)}>Cancelar</Button>
            <Button onClick={handleCreate}>Crear Empleado</Button>
          </div>
        </div>
      </Modal>

      <Modal isOpen={showPerms} onClose={() => setShowPerms(false)} title="Permisos">
        <div className="space-y-4">
          <p className="text-sm text-gray-500">Permisos para {selectedEmployee?.person?.first_name} {selectedEmployee?.person?.last_name}</p>
          {[
            { key: 'can_force_close_cash' as const, title: 'Cerrar caja ajena', desc: 'Puede cerrar sesiones de caja de otros operadores' },
            { key: 'can_approve_discounts' as const, title: 'Aprobar descuentos', desc: 'Puede autorizar descuentos que excedan el umbral' },
          ].map(p => (
            <label key={p.key} className="flex items-center gap-3 p-3 bg-gray-50 rounded-lg cursor-pointer">
              <input type="checkbox" checked={perms[p.key]} onChange={e => setPerms(pr => ({ ...pr, [p.key]: e.target.checked }))} className="rounded" />
              <div><p className="text-sm font-medium">{p.title}</p><p className="text-xs text-gray-500">{p.desc}</p></div>
            </label>
          ))}
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowPerms(false)}>Cancelar</Button>
            <Button onClick={handleSavePerms}>Guardar Permisos</Button>
          </div>
        </div>
      </Modal>

      <Modal isOpen={showDeactivate} onClose={() => setShowDeactivate(false)} title={selectedEmployee?.is_active ? 'Desactivar Empleado' : 'Activar Empleado'}>
        <div className="space-y-4">
          <p className="text-sm text-gray-600">
            {selectedEmployee?.is_active
              ? `Esta seguro de desactivar a ${selectedEmployee?.person?.first_name} ${selectedEmployee?.person?.last_name}?`
              : `Esta seguro de activar a ${selectedEmployee?.person?.first_name} ${selectedEmployee?.person?.last_name}?`}
          </p>
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowDeactivate(false)}>Cancelar</Button>
            <Button variant={selectedEmployee?.is_active ? 'danger' : 'success'} onClick={handleToggleActive}>
              {selectedEmployee?.is_active ? 'Desactivar' : 'Activar'}
            </Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
