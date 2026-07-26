import { useEffect, useRef, useCallback } from 'react';
import { accessApi } from '../services/api';
import { useToast } from '../components/ui/Toast';

export interface BarcodeEvent {
  barcode: string;
  type: 'student' | 'employee';
  record_id: number;
  name: string;
  status: string;
  message: string;
}

const DEBOUNCE_MS = 300;

export function useBarcodeListener(onScan?: (event: BarcodeEvent) => void) {
  const bufferRef = useRef('');
  const timeoutRef = useRef<ReturnType<typeof setTimeout> | null>(null);
  const { toast } = useToast();

  const processBarcode = useCallback(async (barcode: string) => {
    if (!barcode.trim()) return;

    try {
      const result = await accessApi.validate(barcode);
      const event: BarcodeEvent = {
        barcode,
        type: result.type,
        record_id: result.record_id,
        name: result.name,
        status: result.status,
        message: result.message,
      };

      toast(
        result.status === 'success' ? 'success' : 'error',
        `${result.name}: ${result.message}`
      );

      onScan?.(event);
    } catch (err) {
      toast('error', 'Código no registrado en el sistema');
    }
  }, [onScan, toast]);

  useEffect(() => {
    const handleKeyDown = (e: KeyboardEvent) => {
      if (
        e.target instanceof HTMLInputElement ||
        e.target instanceof HTMLTextAreaElement ||
        e.target instanceof HTMLSelectElement
      ) {
        return;
      }

      if (e.key === 'Enter') {
        if (timeoutRef.current) {
          clearTimeout(timeoutRef.current);
          timeoutRef.current = null;
        }
        const barcode = bufferRef.current.trim();
        bufferRef.current = '';
        if (barcode) {
          processBarcode(barcode);
        }
        return;
      }

      if (e.key.length === 1) {
        bufferRef.current += e.key;
        if (timeoutRef.current) {
          clearTimeout(timeoutRef.current);
        }
        timeoutRef.current = setTimeout(() => {
          bufferRef.current = '';
        }, DEBOUNCE_MS);
      }
    };

    document.addEventListener('keydown', handleKeyDown);
    return () => {
      document.removeEventListener('keydown', handleKeyDown);
      if (timeoutRef.current) {
        clearTimeout(timeoutRef.current);
      }
    };
  }, [processBarcode]);
}

export default useBarcodeListener;
