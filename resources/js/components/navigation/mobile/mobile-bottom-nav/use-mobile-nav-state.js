import { useCallback, useEffect, useRef, useState } from 'react';

/** Identifica a entrada temporária criada quando o drawer abre. */
const HISTORY_ENTRY_KEY = '__sgeMobileNavSheet';

/** Gere a abertura do drawer e a sua entrada temporária no histórico. */
export function useMobileNavState() {
  const [open, setOpen] = useState(false);
  const historyEntry = useRef(false);
  const closeButtonRef = useRef(null);
  const menuButtonRef = useRef(null);

  /** Sincroniza a abertura do drawer com o histórico do browser. */
  const handleOpenChange = useCallback((nextOpen) => {
    if (nextOpen) {
      if (!historyEntry.current) {
        // Permite que o botão Voltar feche o drawer sem sair da página.
        window.history.pushState(
          { ...(window.history.state ?? {}), [HISTORY_ENTRY_KEY]: true },
          '',
          window.location.href,
        );
        historyEntry.current = true;
      }

      setOpen(true);

      return;
    }

    setOpen(false);

    if (historyEntry.current) {
      // Remove apenas a entrada criada pelo drawer, se ainda for a atual.
      const ownsCurrentEntry =
        window.history.state?.[HISTORY_ENTRY_KEY] === true;

      historyEntry.current = false;

      if (ownsCurrentEntry) {
        window.history.back();
      }
    }
  }, []);

  /** Fecha o drawer antes de uma visita Inertia, sem voltar no histórico. */
  const closeForNavigation = useCallback(() => {
    historyEntry.current = false;
    setOpen(false);
  }, []);

  useEffect(() => {
    /** Fecha o drawer quando o utilizador recua no histórico do browser. */
    const handlePopState = () => {
      if (historyEntry.current) {
        historyEntry.current = false;
        setOpen(false);
      }
    };

    window.addEventListener('popstate', handlePopState);

    return () => {
      window.removeEventListener('popstate', handlePopState);

      if (historyEntry.current) {
        // Evita deixar uma entrada temporária órfã ao desmontar o hook.
        const ownsCurrentEntry =
          window.history.state?.[HISTORY_ENTRY_KEY] === true;

        historyEntry.current = false;

        if (ownsCurrentEntry) {
          window.history.back();
        }
      }
    };
  }, []);

  useEffect(() => {
    const mobileBreakpoint = window.matchMedia('(max-width: 767px)');
    /** Fecha o drawer ao mudar para um viewport não móvel. */
    const handleBreakpointChange = (event) => {
      if (!event.matches && historyEntry.current) {
        handleOpenChange(false);
      }
    };

    mobileBreakpoint.addEventListener('change', handleBreakpointChange);

    return () => {
      mobileBreakpoint.removeEventListener('change', handleBreakpointChange);
    };
  }, [handleOpenChange]);

  return {
    closeButtonRef,
    closeForNavigation,
    handleOpenChange,
    menuButtonRef,
    open,
  };
}
