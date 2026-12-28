import { useEffect, useSyncExternalStore } from 'react';

/** Recebe a nova visibilidade da palette. */
type OpenChangeHandler = (open: boolean) => void;

/** A plataforma não muda durante a sessão, por isso não requer subscrição. */
const subscribeToPlatform = () => () => {};

/**
 * Deteta macOS/iOS no browser; durante a renderização no servidor devolve falso.
 */
function getIsMacPlatform(): boolean {
  return (
    typeof navigator !== 'undefined' &&
    /mac|iphone|ipad|ipod/i.test(navigator.userAgent)
  );
}

/** Snapshot estável usado para gerar a mesma UI no servidor e na hidratação. */
function getServerPlatformSnapshot(): boolean {
  return false;
}

/** Indica se o alvo do evento é um campo de texto ou conteúdo editável. */
function isTextEntry(target: EventTarget | null): boolean {
  if (!(target instanceof HTMLElement)) {
    return false;
  }

  return (
    target.isContentEditable ||
    target.closest(
      'input, textarea, select, [contenteditable="true"], [role="textbox"]',
    ) !== null
  );
}

/**
 * Regista o atalho global da palette e fornece o modificador para o trigger.
 *
 * O atalho é `⌘K` em macOS/iOS e `Ctrl+K` noutras plataformas. Não é acionado
 * quando o evento já foi tratado, quando Alt ou Shift estão ativos, ou quando
 * o foco está num campo de texto ou conteúdo editável.
 *
 * @param onOpenChange - Atualiza a abertura da palette quando o atalho é usado.
 * @param enabled - Ativa ou remove o listener global do teclado.
 * @returns `⌘` em macOS/iOS ou `Ctrl` nas restantes plataformas.
 */
export function useCommandPaletteShortcut(
  onOpenChange: OpenChangeHandler,
  enabled: boolean,
): string {
  const isMac = useSyncExternalStore(
    subscribeToPlatform,
    getIsMacPlatform,
    getServerPlatformSnapshot,
  );

  useEffect(() => {
    if (!enabled) {
      return;
    }

    const isMacPlatform = getIsMacPlatform();
    /** Filtra combinações inválidas e abre a palette quando o atalho corresponde. */
    const handleKeyDown = (event: KeyboardEvent) => {
      if (
        event.defaultPrevented ||
        event.key.toLowerCase() !== 'k' ||
        event.altKey ||
        event.shiftKey ||
        isTextEntry(event.target)
      ) {
        return;
      }

      if (!(isMacPlatform ? event.metaKey : event.ctrlKey)) {
        return;
      }

      event.preventDefault();
      onOpenChange(true);
    };

    window.addEventListener('keydown', handleKeyDown);

    return () => window.removeEventListener('keydown', handleKeyDown);
  }, [enabled, onOpenChange]);

  return isMac ? '⌘' : 'Ctrl';
}
