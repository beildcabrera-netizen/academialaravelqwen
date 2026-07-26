import { useState, useEffect } from 'react';
import { useCashStore } from '../stores/cashStore';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Select } from '../components/ui/Select';
import { Table } from '../components/ui/Table';
import { Modal } from '../components/ui/Modal';
import { Spinner } from '../components/ui/Spinner';
import { useToast } from '../components/ui/Toast';
import type { CashSession } from '../lib/types';

interface CashSessionPageProps {
  userRole: string;
}

export function CashSessionPage({ userRole }: CashSessionPageProps) {
  const { currentSession, sessions, loading, fetchSessions, openSession, closeSession, forceCloseSession } = useCashStore();
  const [showOpenModal, setShowOpenModal] = useState(false);
  const [showCloseModal, setShowCloseModal] = useState(false);
  const [showForceCloseModal, setShowForceCloseModal] = useState(false);
  const [openingAmount, setOpeningAmount] = useState('');
  const [closingAmount, setClosingAmount] = useState('');
  const [forceCloseNotes, setForceCloseNotes] = useState('');
  const [selectedShift, setSelectedShift] = useState('morning');
  const [submitting, setSubmitting] = useState(false);
  const { toast } = useToast();

  useEffect(() => {
    fetchSessions();
  }, []);

  const handleOpenSession = async () => {
    if (!openingAmount) return;
    setSubmitting(true);
    try {
      await openSession(parseFloat(openingAmount), selectedShift);
      setShowOpenModal(false);
      setOpeningAmount('');
      toast('success', 'Sesion abierta correctamente');
    } catch (err: any) {
      toast('error', err.message || 'Error al abrir sesion');
    } finally {
      setSubmitting(false);
    }
  };

  const handleCloseSession = async () => {
    if (!currentSession || !closingAmount) return;
    setSubmitting(true);
    try {
      await closeSession(currentSession.id, parseFloat(closingAmount));
      setShowCloseModal(false);
      setClosingAmount('');
      toast('success', 'Sesion cerrada correctamente');
    } catch (err: any) {
      toast('error', err.message || 'Error al cerrar sesion');
    } finally {
      setSubmitting(false);
    }
  };

  const handleForceClose = async () => {
    if (!currentSession || !closingAmount) return;
    setSubmitting(true);
    try {
      await forceCloseSession(currentSession.id, parseFloat(closingAmount), forceCloseNotes);
      setShowForceCloseModal(false);
      setClosingAmount('');
      setForceCloseNotes('');
      toast('success', 'Sesion cerrada forzadamente');
    } catch (err: any) {
      toast('error', err.message || 'Error en cierre forzado');
    } finally {
      setSubmitting(false);
    }
  };

  const columns = [
    { key: 'id', header: 'ID', render: (s: CashSession) => <span className="font-medium">#{s.id}</span> },
    { key: 'shift', header: 'Turno', render: (s: CashSession) => ({ morning: 'Manana', afternoon: 'Tarde', night: 'Noche' }[s.shift] || s.shift) },
    { key: 'opening', header: 'Apertura', render: (s: CashSession) => `Bs ${s.opening_amount.toFixed(2)}` },
    { key: 'closing', header: 'Cierre', render: (s: CashSession) => s.closing_amount ? `Bs ${s.closing_amount.toFixed(2)}` : '-' },
    {
      key: 'status', header: 'Estado',
      render: (s: CashSession) => (
        <span className={`px-2 py-1 text-xs font-semibold rounded-full ${s.status === 'open' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'}`}>
          {s.status === 'open' ? 'Abierta' : 'Cerrada'}
        </span>
      ),
    },
    { key: 'discrepancy', header: 'Discrepancia', render: (s: CashSession) => s.discrepancy_amount ? <span className="text-[#FF4D4D]">Bs {s.discrepancy_amount.toFixed(2)}</span> : '-' },
  ];

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <CardTitle>Sesion de Caja</CardTitle>
        {!currentSession ? (
          <Button onClick={() => setShowOpenModal(true)} variant="success">Abrir Sesion</Button>
        ) : (
          <div className="flex gap-2">
            <Button onClick={() => setShowCloseModal(true)} variant="danger">Cerrar Sesion</Button>
            {userRole === 'admin' && (
              <Button onClick={() => setShowForceCloseModal(true)} variant="secondary">Cierre Forzado</Button>
            )}
          </div>
        )}
      </div>

      {currentSession && (
        <Card>
          <h3 className="text-sm font-semibold text-gray-500 uppercase mb-4">Sesion Activa</h3>
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div>
              <p className="text-sm text-gray-500">Turno</p>
              <p className="font-medium">{({ morning: 'Manana', afternoon: 'Tarde', night: 'Noche' } as any)[currentSession.shift] || currentSession.shift}</p>
            </div>
            <div>
              <p className="text-sm text-gray-500">Monto Apertura</p>
              <p className="font-medium">Bs {currentSession.opening_amount.toFixed(2)}</p>
            </div>
            <div>
              <p className="text-sm text-gray-500">Estado</p>
              <span className="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Abierta</span>
            </div>
            <div>
              <p className="text-sm text-gray-500">Abierta por</p>
              <p className="font-medium">{currentSession.user?.person?.first_name}</p>
            </div>
          </div>
        </Card>
      )}

      <Card>
        <CardTitle>Historial de Sesiones</CardTitle>
        {loading ? (
          <div className="flex justify-center py-8"><Spinner size="lg" /></div>
        ) : (
          <Table columns={columns} data={sessions} emptyMessage="No hay sesiones registradas" />
        )}
      </Card>

      {/* Open modal */}
      <Modal isOpen={showOpenModal} onClose={() => setShowOpenModal(false)} title="Abrir Sesion de Caja">
        <div className="space-y-4">
          <Select
            label="Turno"
            value={selectedShift}
            onChange={(e) => setSelectedShift(e.target.value)}
            options={[
              { value: 'morning', label: 'Manana' },
              { value: 'afternoon', label: 'Tarde' },
              { value: 'night', label: 'Noche' },
            ]}
          />
          <Input
            label="Monto de Apertura"
            type="number"
            step="0.01"
            required
            value={openingAmount}
            onChange={(e) => setOpeningAmount(e.target.value)}
          />
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowOpenModal(false)}>Cancelar</Button>
            <Button variant="success" onClick={handleOpenSession} disabled={!openingAmount} loading={submitting}>Abrir</Button>
          </div>
        </div>
      </Modal>

      {/* Close modal */}
      <Modal isOpen={showCloseModal} onClose={() => setShowCloseModal(false)} title="Cerrar Sesion de Caja">
        <div className="space-y-4">
          <Input
            label="Monto de Cierre"
            type="number"
            step="0.01"
            required
            value={closingAmount}
            onChange={(e) => setClosingAmount(e.target.value)}
          />
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowCloseModal(false)}>Cancelar</Button>
            <Button variant="danger" onClick={handleCloseSession} disabled={!closingAmount} loading={submitting}>Cerrar</Button>
          </div>
        </div>
      </Modal>

      {/* Force close modal */}
      <Modal isOpen={showForceCloseModal} onClose={() => setShowForceCloseModal(false)} title="Cierre Forzado">
        <div className="space-y-4">
          <Input
            label="Monto de Cierre"
            type="number"
            step="0.01"
            required
            value={closingAmount}
            onChange={(e) => setClosingAmount(e.target.value)}
          />
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Notas (minimo 10 caracteres)</label>
            <textarea
              value={forceCloseNotes}
              onChange={(e) => setForceCloseNotes(e.target.value)}
              rows={3}
              className="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-[#6236FF] focus:outline-none"
            />
          </div>
          <div className="flex justify-end gap-3 pt-4 border-t">
            <Button variant="secondary" onClick={() => setShowForceCloseModal(false)}>Cancelar</Button>
            <Button variant="danger" onClick={handleForceClose} disabled={!closingAmount || forceCloseNotes.length < 10} loading={submitting}>Cerrar Forzadamente</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
