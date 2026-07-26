import { useState, useEffect, useRef } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Table } from '../components/ui/Table';
import { Spinner } from '../components/ui/Spinner';
import { Pagination } from '../components/ui/Pagination';
import { Modal } from '../components/ui/Modal';
import { backupApi } from '../services/api';
import { useToast } from '../components/ui/Toast';
import type { BackupLog } from '../lib/types';

interface BackupPageProps {
  userRole: string;
}

export function BackupPage({ userRole: _userRole }: BackupPageProps) {
  const [logs, setLogs] = useState<BackupLog[]>([]);
  const [pagination, setPagination] = useState<{ current_page: number; last_page: number; total: number; per_page: number } | null>(null);
  const [loading, setLoading] = useState(true);
  const [exporting, setExporting] = useState(false);
  const [importing, setImporting] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);
  const { toast } = useToast();
  const [page, setPage] = useState(1);

  const [showImportModal, setShowImportModal] = useState(false);
  const [pendingFile, setPendingFile] = useState<File | null>(null);
  const [showRestoreModal, setShowRestoreModal] = useState(false);
  const [restoreId, setRestoreId] = useState<number | null>(null);
  const [restoring, setRestoring] = useState(false);

  const fetchData = async (p = 1) => {
    setLoading(true);
    try {
      const result = await backupApi.logs({ page: p, per_page: 20 });
      setLogs(result.data);
      setPagination(result);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => { fetchData(page); }, [page]);

  const totalExports = logs.filter(l => l.action === 'export').length;
  const totalImports = logs.filter(l => l.action === 'import').length;
  const lastBackup = logs.length > 0 ? logs[0] : null;

  const handleExport = async () => {
    setExporting(true);
    try {
      await backupApi.exportBackup('Exportacion manual');
      toast('success', 'Backup exportado exitosamente');
      fetchData(page);
    } catch {
      toast('error', 'Error al exportar backup');
    } finally {
      setExporting(false);
    }
  };

  const handleImportClick = () => {
    fileInputRef.current?.click();
  };

  const handleFileSelected = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setPendingFile(file);
    setShowImportModal(true);
    e.target.value = '';
  };

  const confirmImport = async () => {
    if (!pendingFile) return;
    setImporting(true);
    setShowImportModal(false);
    try {
      await backupApi.importBackup(pendingFile, `Importacion de ${pendingFile.name}`);
      toast('success', 'Backup restaurado exitosamente');
      fetchData(page);
    } catch {
      toast('error', 'Error al restaurar backup');
    } finally {
      setImporting(false);
      setPendingFile(null);
    }
  };

  const handleRestoreClick = (id: number) => {
    setRestoreId(id);
    setShowRestoreModal(true);
  };

  const confirmRestore = async () => {
    if (!restoreId) return;
    setRestoring(true);
    setShowRestoreModal(false);
    try {
      await backupApi.restore(restoreId);
      toast('success', 'Backup restaurado correctamente');
      fetchData(page);
    } catch {
      toast('error', 'Error al restaurar backup');
    } finally {
      setRestoring(false);
      setRestoreId(null);
    }
  };

  const formatBytes = (bytes: number | null) => {
    if (!bytes) return '-';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  };

  const columns = [
    {
      key: 'action',
      header: 'Accion',
      render: (log: BackupLog) => (
        <span className={`px-2 py-1 rounded-full text-xs font-medium ${
          log.action === 'export' ? 'bg-[#80CFFF]/10 text-[#0077B6]' : 'bg-[#DBCFFF]/10 text-[#6236FF]'
        }`}>
          {log.action === 'export' ? 'Exportacion' : 'Importacion'}
        </span>
      ),
    },
    { key: 'file_name', header: 'Archivo', render: (log: BackupLog) => log.file_name || '-' },
    { key: 'file_size', header: 'Tamano', render: (log: BackupLog) => formatBytes(log.file_size) },
    {
      key: 'status',
      header: 'Estado',
      render: (log: BackupLog) => (
        <span className={`px-2 py-1 rounded-full text-xs font-medium ${
          log.status === 'success' ? 'bg-[#36D99C]/10 text-[#36D99C]' : 'bg-[#FF4D4D]/10 text-[#FF4D4D]'
        }`}>
          {log.status === 'success' ? 'Exitoso' : 'Fallido'}
        </span>
      ),
    },
    { key: 'notes', header: 'Notas', render: (log: BackupLog) => log.notes || '-' },
    { key: 'created_at', header: 'Fecha', render: (log: BackupLog) => new Date(log.created_at).toLocaleString('es-VE') },
    {
      key: 'actions',
      header: '',
      render: (log: BackupLog) => log.action === 'export' && log.status === 'success' ? (
        <Button size="sm" variant="ghost" onClick={() => handleRestoreClick(log.id)} disabled={restoring}>
          Restaurar
        </Button>
      ) : null,
    },
  ];

  return (
    <div className="space-y-6">
      <CardTitle>Backup y Restauracion</CardTitle>

      <div className="grid grid-cols-3 gap-4">
        <Card>
          <p className="text-sm text-gray-500">Exportaciones</p>
          <p className="text-2xl font-bold text-[#0077B6]">{totalExports}</p>
        </Card>
        <Card>
          <p className="text-sm text-gray-500">Importaciones</p>
          <p className="text-2xl font-bold text-[#6236FF]">{totalImports}</p>
        </Card>
        <Card>
          <p className="text-sm text-gray-500">Ultimo backup</p>
          <p className="text-sm font-medium text-gray-900">{lastBackup ? new Date(lastBackup.created_at).toLocaleString('es-VE') : 'Nunca'}</p>
        </Card>
      </div>

      <Card>
        <div className="flex items-center gap-4 mb-6">
          <Button onClick={handleExport} disabled={exporting || importing}>
            {exporting ? 'Exportando...' : 'Exportar Backup'}
          </Button>
          <input ref={fileInputRef} type="file" accept=".sql,.gz,.zip" className="hidden" onChange={handleFileSelected} />
          <Button variant="secondary" onClick={handleImportClick} disabled={exporting || importing}>
            {importing ? 'Restaurando...' : 'Importar Backup'}
          </Button>
        </div>

        {loading ? (
          <div className="flex justify-center py-8"><Spinner /></div>
        ) : (
          <>
            <Table columns={columns} data={logs} emptyMessage="No hay registros de backup" />
            {pagination && <Pagination currentPage={pagination.current_page} lastPage={pagination.last_page} total={pagination.total} perPage={pagination.per_page} onPageChange={setPage} />}
          </>
        )}
      </Card>

      {/* Import Confirmation Modal */}
      <Modal isOpen={showImportModal} onClose={() => { setShowImportModal(false); setPendingFile(null); }} title="Confirmar Importacion" size="sm">
        <div className="space-y-4">
          <div className="bg-[#FF4D4D]/10 border border-[#FF4D4D]/30 rounded-lg p-4">
            <p className="text-sm text-[#FF4D4D] font-medium">Advertencia: Esta accion reemplazara todos los datos actuales.</p>
            <p className="text-sm text-gray-600 mt-2">Archivo: <strong>{pendingFile?.name}</strong></p>
            <p className="text-sm text-gray-600">Tamano: {pendingFile ? formatBytes(pendingFile.size) : '-'}</p>
          </div>
          <div className="flex justify-end gap-3">
            <Button variant="secondary" onClick={() => { setShowImportModal(false); setPendingFile(null); }}>Cancelar</Button>
            <Button variant="danger" onClick={confirmImport} loading={importing}>Importar</Button>
          </div>
        </div>
      </Modal>

      {/* Restore Confirmation Modal */}
      <Modal isOpen={showRestoreModal} onClose={() => { setShowRestoreModal(false); setRestoreId(null); }} title="Confirmar Restauracion" size="sm">
        <div className="space-y-4">
          <div className="bg-[#FF4D4D]/10 border border-[#FF4D4D]/30 rounded-lg p-4">
            <p className="text-sm text-[#FF4D4D] font-medium">Restaurar este backup? Los datos actuales seran reemplazados.</p>
          </div>
          <div className="flex justify-end gap-3">
            <Button variant="secondary" onClick={() => { setShowRestoreModal(false); setRestoreId(null); }}>Cancelar</Button>
            <Button variant="danger" onClick={confirmRestore} loading={restoring}>Restaurar</Button>
          </div>
        </div>
      </Modal>
    </div>
  );
}
