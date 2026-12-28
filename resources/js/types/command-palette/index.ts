import type { NavGroup, NavItem } from '@/types/navigation';

/** Props do diálogo e conteúdo principal da command palette. */
export type CommandPaletteDialogProps = {
  /** Grupos e itens de navegação apresentados na secção "Ir para". */
  groups: NavGroup[];
  /** Indica se o diálogo está aberto. */
  open: boolean;
  /** Actualiza o estado de abertura do diálogo. */
  onOpenChange: (open: boolean) => void;
  /** URL da ação de perfil; sem valor, a ação não é apresentada. */
  profileUrl?: string;
};

/** Props do trigger de pesquisa apresentado em ecrãs desktop. */
export type CommandPaletteDesktopTriggerProps = {
  /** Texto do modificador do atalho, como `Ctrl` ou `⌘`. */
  modifier: string;
  /** Abre ou fecha a palette. */
  onOpenChange: (open: boolean) => void;
};

/** Props do trigger compacto de pesquisa em ecrãs móveis. */
export type CommandPaletteMobileTriggerProps = {
  /** Abre ou fecha a palette. */
  onOpenChange: (open: boolean) => void;
};

/** Props de um destino de navegação apresentado na palette. */
export type CommandPaletteNavigationItemProps = {
  /** Grupo ao qual pertence o destino. */
  group: NavGroup;
  /** Destino de navegação apresentado. */
  item: NavItem;
  /** Actualiza a abertura da palette antes da navegação. */
  onOpenChange: (open: boolean) => void;
};

/** Props da ação que navega para o perfil do utilizador. */
export type CommandPaletteProfileActionProps = {
  /** URL da página de perfil. */
  profileUrl: string;
  /** Actualiza a abertura da palette antes da navegação. */
  onOpenChange: (open: boolean) => void;
};
