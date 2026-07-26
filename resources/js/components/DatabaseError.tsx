import { useState, useEffect, useCallback } from 'react';
import { Button } from './ui/Button';

interface DatabaseErrorProps {
  message?: string;
  onRetry?: () => void;
  autoRetryInterval?: number;
}

export function DatabaseError({
  message = 'Error de conexion con la base de datos',
  onRetry,
  autoRetryInterval = 5000,
}: DatabaseErrorProps) {
  const [countdown, setCountdown] = useState(autoRetryInterval / 1000);
  const [retrying, setRetrying] = useState(false);

  useEffect(() => {
    if (!onRetry) return;
    const timer = setInterval(() => {
      setCountdown((prev) => {
        if (prev <= 1) {
          handleRetry();
          return autoRetryInterval / 1000;
        }
        return prev - 1;
      });
    }, 1000);
    return () => clearInterval(timer);
  }, [onRetry, autoRetryInterval]);

  const handleRetry = useCallback(async () => {
    if (!onRetry || retrying) return;
    setRetrying(true);
    try {
      await onRetry();
    } finally {
      setRetrying(false);
      setCountdown(autoRetryInterval / 1000);
    }
  }, [onRetry, retrying, autoRetryInterval]);

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-[#F8F9FD]">
      <div className="text-center max-w-md mx-4">
        <div className="w-20 h-20 mx-auto mb-6 rounded-full bg-[#FF4D4D]/10 flex items-center justify-center">
          <svg className="w-10 h-10 text-[#FF4D4D]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path strokeLinecap="round" strokeLinejoin="round" strokeWidth={2} d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
          </svg>
        </div>
        <h1 className="text-xl font-bold text-gray-900 mb-2">Error de Base de Datos</h1>
        <p className="text-sm text-gray-500 mb-6">{message}</p>
        {onRetry && (
          <div className="space-y-3">
            <Button onClick={handleRetry} loading={retrying}>
              Reintentar Ahora
            </Button>
            <p className="text-xs text-gray-400">
              Reintentando automaticamente en {countdown}s
            </p>
          </div>
        )}
      </div>
    </div>
  );
}
