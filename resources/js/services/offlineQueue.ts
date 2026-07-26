/**
 * Offline sales queue using localStorage.
 *
 * When the network is unavailable, sales are queued locally.
 * On reconnection, pending sales are sent to the server in order.
 *
 * FR-042: Offline-first architecture for POS terminal.
 * FR-043: Sync queue for pending operations.
 */

const QUEUE_KEY = 'academia_offline_queue';
const QUEUE_META_KEY = 'academia_offline_queue_meta';

export interface OfflineSale {
  id: string;
  items: Array<{
    product_id: number;
    variant_id?: number | null;
    quantity: number;
    unit_price: number;
    discount_amount: number;
  }>;
  payment_method: 'cash' | 'card' | 'transfer' | 'other';
  discount_type?: 'percentage' | 'fixed' | null;
  discount_value?: number | null;
  cash_session_id: number;
  total: number;
  created_at: string;
  status: 'pending' | 'sent' | 'failed';
  error?: string;
}

interface QueueMeta {
  lastSyncAttempt: string | null;
  lastSuccessfulSync: string | null;
  totalEnqueued: number;
  totalSynced: number;
  totalFailed: number;
}

function generateId(): string {
  return `offline_${Date.now()}_${Math.random().toString(36).substring(2, 9)}`;
}

function getQueue(): OfflineSale[] {
  try {
    const raw = localStorage.getItem(QUEUE_KEY);
    return raw ? JSON.parse(raw) : [];
  } catch {
    return [];
  }
}

function saveQueue(queue: OfflineSale[]): void {
  localStorage.setItem(QUEUE_KEY, JSON.stringify(queue));
}

function getMeta(): QueueMeta {
  try {
    const raw = localStorage.getItem(QUEUE_META_KEY);
    return raw ? JSON.parse(raw) : {
      lastSyncAttempt: null,
      lastSuccessfulSync: null,
      totalEnqueued: 0,
      totalSynced: 0,
      totalFailed: 0,
    };
  } catch {
    return {
      lastSyncAttempt: null,
      lastSuccessfulSync: null,
      totalEnqueued: 0,
      totalSynced: 0,
      totalFailed: 0,
    };
  }
}

function saveMeta(meta: QueueMeta): void {
  localStorage.setItem(QUEUE_META_KEY, JSON.stringify(meta));
}

/**
 * Add a sale to the offline queue.
 */
export function enqueueSale(sale: Omit<OfflineSale, 'id' | 'created_at' | 'status'>): OfflineSale {
  const queue = getQueue();
  const entry: OfflineSale = {
    ...sale,
    id: generateId(),
    created_at: new Date().toISOString(),
    status: 'pending',
  };
  queue.push(entry);
  saveQueue(queue);

  const meta = getMeta();
  meta.totalEnqueued++;
  saveMeta(meta);

  return entry;
}

/**
 * Get all pending sales in the queue.
 */
export function getPendingSales(): OfflineSale[] {
  return getQueue().filter((s) => s.status === 'pending');
}

/**
 * Get the count of pending sales.
 */
export function getPendingCount(): number {
  return getPendingSales().length;
}

/**
 * Get queue metadata (stats).
 */
export function getQueueMeta(): QueueMeta {
  return getMeta();
}

/**
 * Send pending sales to the server.
 * Requires the Axios API instance to be passed in.
 */
export async function syncPendingSales(
  apiPost: (url: string, data: unknown) => Promise<unknown>
): Promise<{ synced: number; failed: number }> {
  const queue = getQueue();
  const pending = queue.filter((s) => s.status === 'pending');
  const meta = getMeta();

  let synced = 0;
  let failed = 0;

  meta.lastSyncAttempt = new Date().toISOString();

  for (const sale of pending) {
    try {
      await apiPost('/sales', {
        items: sale.items,
        payment_method: sale.payment_method,
        discount_type: sale.discount_type,
        discount_value: sale.discount_value,
        cash_session_id: sale.cash_session_id,
        notes: `[offline] ${sale.id}`,
      });

      const idx = queue.findIndex((s) => s.id === sale.id);
      if (idx >= 0) {
        queue[idx].status = 'sent';
      }
      synced++;
    } catch (err) {
      const idx = queue.findIndex((s) => s.id === sale.id);
      if (idx >= 0) {
        queue[idx].status = 'failed';
        queue[idx].error = err instanceof Error ? err.message : 'Error desconocido';
      }
      failed++;
    }
  }

  saveQueue(queue);
  meta.totalSynced += synced;
  meta.totalFailed += failed;
  if (synced > 0) {
    meta.lastSuccessfulSync = new Date().toISOString();
  }
  saveMeta(meta);

  return { synced, failed };
}

/**
 * Remove sent/failed entries older than the given number of days.
 */
export function cleanQueue(olderThanDays: number = 7): number {
  const queue = getQueue();
  const cutoff = new Date();
  cutoff.setDate(cutoff.getDate() - olderThanDays);

  const cleaned = queue.filter((s) => {
    if (s.status === 'pending') return true;
    return new Date(s.created_at) > cutoff;
  });

  const removed = queue.length - cleaned.length;
  saveQueue(cleaned);
  return removed;
}

/**
 * Clear the entire queue (use with caution).
 */
export function clearQueue(): void {
  localStorage.removeItem(QUEUE_KEY);
  localStorage.removeItem(QUEUE_META_KEY);
}

/**
 * Check if the browser is online.
 */
export function isOnline(): boolean {
  return navigator.onLine;
}
