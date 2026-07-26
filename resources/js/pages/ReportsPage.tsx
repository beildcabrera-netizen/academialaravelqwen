import { useState } from 'react';
import { Card, CardTitle } from '../components/ui/Card';
import { Button } from '../components/ui/Button';
import { Input } from '../components/ui/Input';
import { Table } from '../components/ui/Table';
import { Spinner } from '../components/ui/Spinner';
import { useToast } from '../components/ui/Toast';
import { reportsApi } from '../services/api';

type ReportType = 'group-occupancy' | 'overdue-payments' | 'attendance-by-group' | 'top-products' | 'inventory-turnover' | 'net-profit';

const reportTypes: Array<{ id: ReportType; label: string; description: string }> = [
  { id: 'group-occupancy', label: 'Ocupacion de Grupos', description: 'Porcentaje de ocupacion por grupo' },
  { id: 'overdue-payments', label: 'Pagos Vencidos', description: 'Alumnos con pagos pendientes > 30 dias' },
  { id: 'attendance-by-group', label: 'Asistencia por Grupo', description: 'Tasa de asistencia por grupo' },
  { id: 'top-products', label: 'Productos Top', description: 'Productos mas vendidos por ingreso' },
  { id: 'inventory-turnover', label: 'Rotacion de Inventario', description: 'Frecuencia de movimiento de stock' },
  { id: 'net-profit', label: 'Ganancia Neta', description: 'Ingresos - Gastos - Nomina' },
];

const datePresets: Array<{ label: string; getRange: () => { from: string; to: string } }> = [
  {
    label: 'Este mes',
    getRange: () => {
      const now = new Date();
      return { from: `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-01`, to: formatDate(now) };
    },
  },
  {
    label: 'Mes anterior',
    getRange: () => {
      const now = new Date();
      const prev = new Date(now.getFullYear(), now.getMonth() - 1, 1);
      const lastDay = new Date(now.getFullYear(), now.getMonth(), 0);
      return { from: formatDate(prev), to: formatDate(lastDay) };
    },
  },
  {
    label: 'Ultimo trimestre',
    getRange: () => {
      const now = new Date();
      const from = new Date(now.getFullYear(), now.getMonth() - 2, 1);
      return { from: formatDate(from), to: formatDate(now) };
    },
  },
  {
    label: 'Este anio',
    getRange: () => {
      const now = new Date();
      return { from: `${now.getFullYear()}-01-01`, to: formatDate(now) };
    },
  },
];

function formatDate(d: Date): string {
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

export function ReportsPage() {
  const [activeReport, setActiveReport] = useState<ReportType>('group-occupancy');
  const [data, setData] = useState<Record<string, unknown>[]>([]);
  const [loading, setLoading] = useState(false);
  const [exporting, setExporting] = useState(false);
  const [dateFrom, setDateFrom] = useState('');
  const [dateTo, setDateTo] = useState('');
  const { toast } = useToast();

  const buildParams = (): Record<string, string> => {
    const params: Record<string, string> = {};
    if (dateFrom) params.date_from = dateFrom;
    if (dateTo) params.date_to = dateTo;
    return params;
  };

  const fetchReport = async () => {
    setLoading(true);
    try {
      const params = buildParams();
      let result: unknown;
      switch (activeReport) {
        case 'group-occupancy': result = await reportsApi.groupOccupancy(params); break;
        case 'overdue-payments': result = await reportsApi.overduePayments(params); break;
        case 'attendance-by-group': result = await reportsApi.attendanceByGroup(params); break;
        case 'top-products': result = await reportsApi.topProducts(params); break;
        case 'inventory-turnover': result = await reportsApi.inventoryTurnover(params); break;
        case 'net-profit': result = [await reportsApi.netProfit(params)]; break;
      }
      setData(Array.isArray(result) ? (result as Record<string, unknown>[]) : []);
    } catch {
      toast('error', 'Error al generar el reporte');
    } finally {
      setLoading(false);
    }
  };

  const handleExport = async (type: 'csv' | 'pdf') => {
    setExporting(true);
    try {
      const params = buildParams();
      const res = type === 'csv'
        ? await reportsApi.exportCsv(activeReport, params)
        : await reportsApi.exportPdf(activeReport, params);
      const blob = new Blob([res.data]);
      const ext = type === 'csv' ? 'csv' : 'pdf';
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = `${activeReport}.${ext}`;
      a.click();
      URL.revokeObjectURL(url);
      toast('success', `Archivo ${ext.toUpperCase()} descargado`);
    } catch {
      toast('error', `Error al exportar ${type.toUpperCase()}`);
    } finally {
      setExporting(false);
    }
  };

  const dynamicColumns = data.length > 0
    ? Object.keys(data[0]).map(k => ({
        key: k,
        header: k.replace(/_/g, ' '),
        render: (item: Record<string, unknown>) => {
          const val = item[k];
          return typeof val === 'number' ? Number(val).toFixed(2) : String(val ?? '');
        },
      }))
    : [];

  const isNetProfit = activeReport === 'net-profit' && data.length > 0;

  return (
    <div className="space-y-6">
      <CardTitle>Reportes</CardTitle>
      <div className="flex gap-6">
        <div className="w-64 space-y-1">
          {reportTypes.map(rt => (
            <button
              key={rt.id}
              onClick={() => { setActiveReport(rt.id); setData([]); }}
              className={`w-full text-left px-4 py-3 rounded-lg text-sm transition-colors ${
                activeReport === rt.id ? 'bg-[#6236FF] text-white' : 'text-gray-700 hover:bg-gray-100'
              }`}
            >
              <p className="font-medium">{rt.label}</p>
              <p className={`text-xs ${activeReport === rt.id ? 'text-[#DBCFFF]' : 'text-gray-400'}`}>{rt.description}</p>
            </button>
          ))}
        </div>

        <div className="flex-1 space-y-4">
          <Card>
            <div className="flex items-end gap-4 mb-4 flex-wrap">
              <Input label="Desde" type="date" value={dateFrom} onChange={e => setDateFrom(e.target.value)} />
              <Input label="Hasta" type="date" value={dateTo} onChange={e => setDateTo(e.target.value)} />
              {datePresets.map(preset => (
                <Button
                  key={preset.label}
                  variant="secondary"
                  size="sm"
                  onClick={() => { const r = preset.getRange(); setDateFrom(r.from); setDateTo(r.to); }}
                >
                  {preset.label}
                </Button>
              ))}
              <Button onClick={fetchReport} loading={loading}>Generar</Button>
            </div>

            <div className="flex justify-end gap-2 mb-4">
              <Button variant="secondary" size="sm" loading={exporting} disabled={data.length === 0} onClick={() => handleExport('csv')}>
                CSV
              </Button>
              <Button variant="secondary" size="sm" loading={exporting} disabled={data.length === 0} onClick={() => handleExport('pdf')}>
                PDF
              </Button>
            </div>

            {loading ? (
              <div className="flex justify-center py-8"><Spinner /></div>
            ) : isNetProfit ? (
              <div className="grid grid-cols-2 gap-4">
                {Object.entries(data[0]).map(([key, val]) => {
                  const colors: Record<string, string> = { income: 'text-[#36D99C]', expenses: 'text-[#FF4D4D]', payroll: 'text-yellow-600', net: 'text-[#6236FF]' };
                  const labels: Record<string, string> = { income: 'Ingresos', expenses: 'Gastos', payroll: 'Nomina', net: 'Ganancia Neta' };
                  return (
                    <Card key={key}>
                      <p className="text-sm text-gray-500">{labels[key] || key}</p>
                      <p className={`text-2xl font-bold ${colors[key] || 'text-gray-900'}`}>Bs {Number(val || 0).toFixed(2)}</p>
                    </Card>
                  );
                })}
              </div>
            ) : (
              <Table columns={dynamicColumns} data={data} emptyMessage="No hay datos para este reporte" />
            )}
          </Card>
        </div>
      </div>
    </div>
  );
}
