import { router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

/**
 * Actualiza as props da página de tempo a tempo (partial reload do Inertia),
 * sem perder o estado, o scroll nem a página da tabela.
 */
export function useTempoReal(only, intervaloMs = 15000) {
  const [estado, setEstado] = useState({
    ligado: true,
    atualizadoEm: new Date(),
  });
  const aCarregar = useRef(false);
  const onlyRef = useRef(only);
  onlyRef.current = only;

  useEffect(() => {
    const actualizar = () => {
      if (document.hidden || aCarregar.current || !navigator.onLine) return;

      aCarregar.current = true;
      router.reload({
        only: onlyRef.current,
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => setEstado({ ligado: true, atualizadoEm: new Date() }),
        onError: () => setEstado((e) => ({ ...e, ligado: false })),
        onFinish: () => {
          aCarregar.current = false;
        },
      });
    };

    const id = setInterval(actualizar, intervaloMs);
    const aoVoltar = () => !document.hidden && actualizar();
    const aoFicarOnline = () => setEstado((e) => ({ ...e, ligado: true }));
    const aoFicarOffline = () => setEstado((e) => ({ ...e, ligado: false }));

    document.addEventListener('visibilitychange', aoVoltar);
    window.addEventListener('online', aoFicarOnline);
    window.addEventListener('offline', aoFicarOffline);

    return () => {
      clearInterval(id);
      document.removeEventListener('visibilitychange', aoVoltar);
      window.removeEventListener('online', aoFicarOnline);
      window.removeEventListener('offline', aoFicarOffline);
    };
  }, [intervaloMs]);

  return estado;
}
