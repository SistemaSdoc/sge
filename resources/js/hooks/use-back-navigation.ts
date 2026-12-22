import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { useCurrentUrl } from '@/hooks/use-current-url';
import {
  findParentNavigationHref,
  findPrimaryNavigationItem,
  getNavigableNavigationItems,
  getPrimaryNavigationItems,
} from '@/lib/mobile-navigation';
import type { MobileNavigationGroup } from '@/lib/mobile-navigation';

let trackedUrls: string[] = [];
let trackedIndex = -1;
let trackingStarted = false;
const subscribers = new Set<() => void>();

/**
 * Normaliza um URL para conter apenas o caminho, a pesquisa e a âncora.
 *
 * @param url - URL absoluto ou relativo a normalizar.
 * @returns URL normalizado sem o domínio.
 */
function getNormalizedUrl(url: string): string {
  const parsedUrl = new URL(url, window.location.origin);

  return `${parsedUrl.pathname}${parsedUrl.search}${parsedUrl.hash}`;
}

/**
 * Atualiza o histórico interno utilizado pelo botão de voltar.
 *
 * @param url - URL associado ao movimento de navegação.
 * @param type - Tipo de navegação reportado pelo Inertia.
 */
function updateTrackedHistory(
  url: string,
  type: 'initial' | 'visit' | 'history',
) {
  if (type === 'initial') {
    trackedUrls = [url];
    trackedIndex = 0;
  } else if (type === 'visit') {
    trackedUrls = trackedUrls.slice(0, trackedIndex + 1);
    trackedUrls.push(url);
    trackedIndex += 1;
  } else {
    const previousIndex = trackedUrls.lastIndexOf(url, trackedIndex - 1);
    const nextIndex = trackedUrls.indexOf(url, trackedIndex + 1);

    if (previousIndex >= 0) {
      trackedIndex = previousIndex;
    } else if (nextIndex >= 0) {
      trackedIndex = nextIndex;
    } else {
      trackedUrls = [url];
      trackedIndex = 0;
    }
  }

  subscribers.forEach((subscriber) => subscriber());
}

/**
 * Inicia uma única vez o acompanhamento da navegação do Inertia.
 *
 * Não faz nada durante a execução no servidor ou após o acompanhamento já
 * ter sido iniciado.
 */
function startTrackingNavigationHistory(): void {
  if (trackingStarted || typeof window === 'undefined') {
    return;
  }

  trackedUrls = [getNormalizedUrl(window.location.href)];
  trackedIndex = 0;
  trackingStarted = true;

  router.on('navigate', (event) => {
    updateTrackedHistory(
      getNormalizedUrl(event.detail.page.url),
      event.detail.type,
    );
  });
}

/**
 * Expõe o estado e a ação de voltar para a navegação móvel.
 *
 * O botão é mostrado fora dos destinos primários da navegação inferior.
 * Quando existe histórico interno, regressa pelo histórico do navegador;
 * caso contrário, procura uma rota-pai ou utiliza o dashboard.
 *
 * @param groups - Grupos de navegação móvel disponíveis.
 * @returns Estado que determina a apresentação do botão e a função de voltar.
 */
export function useBackNavigation(groups: readonly MobileNavigationGroup[]) {
  const { currentUrl } = useCurrentUrl();
  const [canGoBack, setCanGoBack] = useState(false);
  const navigableItems = getNavigableNavigationItems(groups);
  const primaryItems = getPrimaryNavigationItems(navigableItems);
  const activePrimaryItem = findPrimaryNavigationItem(
    navigableItems,
    primaryItems,
    currentUrl,
  );

  useEffect(() => {
    startTrackingNavigationHistory();

    /**
     * Atualiza a disponibilidade do botão de voltar e avisa os assinantes.
     */
    const updateCanGoBack = () => {
      setCanGoBack(trackedIndex > 0);
    };

    subscribers.add(updateCanGoBack);
    updateCanGoBack();

    return () => {
      subscribers.delete(updateCanGoBack);
    };
  }, []);

  /**
   * Navega para a página anterior ou para o destino-pai apropriado.
   *
   * Utiliza o histórico interno quando existe uma página anterior.
   * Caso contrário, procura uma rota-pai e usa o dashboard como recurso final.
   */
  const navigateBack = (): void => {
    if (canGoBack) {
      window.history.back();

      return;
    }

    const parentHref = findParentNavigationHref(currentUrl, navigableItems);
    router.visit(parentHref ?? '/dashboard');
  };

  return {
    showBackButton: activePrimaryItem === null,
    navigateBack,
  };
}
