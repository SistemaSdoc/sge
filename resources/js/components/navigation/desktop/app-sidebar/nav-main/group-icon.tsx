import { resolveIcon } from '@/lib/icon-registry';

const GROUP_ICON_BY_ID: Record<string, string> = {
  inicio: 'LayoutDashboard',
  academico: 'BookOpen',
  avaliacao: 'ClipboardCheck',
  pap: 'UsersRound',
  pessoas: 'Users',
  instituicao: 'Building2',
  documentos: 'FolderOpen',
  comunicacao: 'Bell',
};

export function NavGroupIcon({ groupId }: { groupId: string }) {
  const Icon = GROUP_ICON_BY_ID[groupId]
    ? resolveIcon(GROUP_ICON_BY_ID[groupId])
    : null;

  return Icon ? <Icon className="size-4!" /> : null;
}
