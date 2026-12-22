import { create } from 'zustand';
import { persist } from 'zustand/middleware';

/** Estado e ações para controlar os grupos da navegação lateral. */
type NavGroupState = {
  /** Estado aberto/fechado de cada grupo, indexado pelo seu identificador. */
  openGroups: Record<string, boolean>;

  /**
   * Alterna o estado de um grupo.
   * Grupos sem estado guardado são considerados abertos.
   */
  toggle: (id: string) => void;

  /** Define explicitamente se um grupo deve estar aberto ou fechado. */
  setOpen: (id: string, open: boolean) => void;
};

/** Store da navegação lateral, com o estado dos grupos guardado no navegador. */
export const useNavGroupStore = create<NavGroupState>()(
  persist(
    (set) => ({
      /** Sem preferência guardada, os grupos começam abertos por omissão. */
      openGroups: {},
      /** Inverte o estado; se não existir, considera o grupo aberto. */
      toggle: (id) =>
        set((state) => ({
          openGroups: {
            ...state.openGroups,
            [id]: !(state.openGroups[id] ?? true),
          },
        })),
      /** Define o estado pedido sem alternar o valor atual. */
      setOpen: (id, open) =>
        set((state) => ({
          openGroups: {
            ...state.openGroups,
            [id]: open,
          },
        })),
    }),
    {
      /** Chave usada para guardar o estado no armazenamento local do navegador. */
      name: 'sidebar-groups',
      /** Versão do formato do estado persistido. */
      version: 1,
      /** Persiste apenas os estados aberto/fechado dos grupos. */
      partialize: (state) => ({ openGroups: state.openGroups }),
    },
  ),
);
