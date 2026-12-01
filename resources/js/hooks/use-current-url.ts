import type { InertiaLinkProps } from '@inertiajs/react';
import { usePage } from '@inertiajs/react';
import { toUrl } from '@/lib/utils';

export type IsCurrentUrlFn = (
  urlToCheck: NonNullable<InertiaLinkProps['href']>,
  currentUrl?: string,
  startsWith?: boolean,
) => boolean;

export type IsCurrentOrParentUrlFn = (
  urlToCheck: NonNullable<InertiaLinkProps['href']>,
  currentUrl?: string,
) => boolean;

export type WhenCurrentUrlFn = <TIfTrue, TIfFalse = null>(
  urlToCheck: NonNullable<InertiaLinkProps['href']>,
  ifTrue: TIfTrue,
  ifFalse?: TIfFalse,
) => TIfTrue | TIfFalse;

export type UseCurrentUrlReturn = {
  currentUrl: string;
  isCurrentUrl: IsCurrentUrlFn;
  isCurrentOrParentUrl: IsCurrentOrParentUrlFn;
  whenCurrentUrl: WhenCurrentUrlFn;
};

/**
 * Encontra o item de navegação cujo URL corresponde melhor ao URL atual.
 *
 * Considera a correspondência exata e os prefixos de segmentos completos.
 * Em casos aninhados, devolve o item com o percurso correspondente mais
 * longo.
 *
 * @param items - Itens de navegação candidatos.
 * @param currentUrl - URL atual da página.
 * @returns Item com melhor correspondência ou `null` se não existir.
 */
export function findBestMatchingItem<
  T extends { href: NonNullable<InertiaLinkProps['href']> },
>(items: readonly T[], currentUrl: string): T | null {
  /**
   * Obtém o caminho normalizado de um URL.
   *
   * @param url - URL absoluto ou relativo.
   * @returns Caminho normalizado ou `null` quando o URL é inválido.
   */
  const getPathname = (url: string): string | null => {
    try {
      return (
        new URL(
          url,
          typeof window !== 'undefined'
            ? window.location.origin
            : 'http://localhost',
        ).pathname.replace(/\/+$/, '') || '/'
      );
    } catch {
      return null;
    }
  };

  const currentPath = getPathname(currentUrl);

  if (!currentPath) {
    return null;
  }

  let bestMatch: T | null = null;
  let bestMatchLength = -1;

  for (const item of items) {
    const itemPath = getPathname(toUrl(item.href));

    if (itemPath === null) {
      continue;
    }

    const matches =
      itemPath === '/' ||
      currentPath === itemPath ||
      currentPath.startsWith(`${itemPath}/`);

    if (matches && itemPath.length > bestMatchLength) {
      bestMatch = item;
      bestMatchLength = itemPath.length;
    }
  }

  return bestMatch;
}

/**
 * Fornece o URL atual e funções para comparar caminhos de navegação.
 *
 * @returns URL atual e auxiliares para verificar o destino ativo.
 */
export function useCurrentUrl(): UseCurrentUrlReturn {
  const page = usePage();
  const currentUrlPath = new URL(
    page.url,
    typeof window !== 'undefined' ? window.location.origin : 'http://localhost',
  ).pathname;

  /**
   * Verifica se um destino corresponde ao URL atual ou aos seus prefixos.
   *
   * @param urlToCheck - Destino a comparar.
   * @param currentUrl - URL de referência opcional.
   * @param startsWith - Quando verdadeiro, permite correspondência por prefixo.
   * @returns Verdadeiro quando o destino corresponde ao URL de referência.
   */
  const isCurrentUrl: IsCurrentUrlFn = (
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    currentUrl?: string,
    startsWith: boolean = false,
  ) => {
    const urlToCompare = currentUrl ?? currentUrlPath;
    const urlString = toUrl(urlToCheck);

    /**
     * Compara o caminho informado com o caminho atual.
     *
     * @param path - Caminho a comparar.
     * @returns Verdadeiro quando a comparação corresponde ao modo selecionado.
     */
    const comparePath = (path: string): boolean =>
      startsWith ? urlToCompare.startsWith(path) : path === urlToCompare;

    if (!urlString.startsWith('http')) {
      return comparePath(urlString);
    }

    try {
      const absoluteUrl = new URL(urlString);

      return comparePath(absoluteUrl.pathname);
    } catch {
      return false;
    }
  };

  /**
   * Verifica se um destino é o percurso atual ou um dos seus percursos-pai.
   *
   * @param urlToCheck - Destino a comparar.
   * @param currentUrl - URL de referência opcional.
   * @returns Verdadeiro quando o destino corresponde ao percurso atual ou pai.
   */
  const isCurrentOrParentUrl: IsCurrentOrParentUrlFn = (
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    currentUrl?: string,
  ) => {
    return isCurrentUrl(urlToCheck, currentUrl, true);
  };

  /**
   * Devolve um valor conforme o destino corresponda ao URL atual.
   *
   * @param urlToCheck - Destino a comparar.
   * @param ifTrue - Valor devolvido quando corresponde.
   * @param ifFalse - Valor devolvido quando não corresponde.
   * @returns `ifTrue` ou `ifFalse`, conforme a correspondência.
   */
  const whenCurrentUrl: WhenCurrentUrlFn = <TIfTrue, TIfFalse = null>(
    urlToCheck: NonNullable<InertiaLinkProps['href']>,
    ifTrue: TIfTrue,
    ifFalse: TIfFalse = null as TIfFalse,
  ): TIfTrue | TIfFalse => {
    return isCurrentUrl(urlToCheck) ? ifTrue : ifFalse;
  };

  return {
    currentUrl: currentUrlPath,
    isCurrentUrl,
    isCurrentOrParentUrl,
    whenCurrentUrl,
  };
}
