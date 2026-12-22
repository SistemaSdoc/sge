import {
  Bell,
  BarChart3,
  BookOpen,
  BookMarked,
  Building2,
  ClipboardList,
  Clock4,
  FileText,
  Files,
  GraduationCap,
  LayoutGrid,
  LayoutDashboard,
  ShieldCheck,
  Users,
  UserSquareIcon,
  CircleDashed,
  LayoutList,
  FileTextIcon,
  ReceiptText,
  CreditCard,
  ClipboardCheck,
  CalendarClock,
  Sheet,
  Calendar1,
  UserCog,
  BellDot,
  BookIcon,
  ArrowLeft,
  CalendarRange,
  CalendarDays,
  Scale,
  ClipboardPen,
  Code2,
  FolderOpen,
  School,
  UsersRound,
  Presentation,
  CalendarCheck,
  FileUp,
  NotebookPen,
  BookOpenCheck,
  BookText,
  Landmark,
  ChartLine,
  ChartPie,
  LibraryBig,
  Settings2,
  HelpCircle,
} from 'lucide-react';

import type { LucideIcon } from 'lucide-react';

export const iconRegistry: Record<string, LucideIcon> = {
  Bell,
  BarChart3,
  BookOpen,
  BookMarked,
  Building2,
  ClipboardList,
  Clock4,
  FileText,
  Files,
  GraduationCap,
  LayoutGrid,
  LayoutDashboard,
  ShieldCheck,
  Users,
  LayoutList,
  FileTextIcon,
  ReceiptText,
  CreditCard,
  ClipboardCheck,
  CalendarClock,
  Sheet,
  Calendar1,
  UserCog,
  BellDot,
  BookIcon,
  ArrowLeft,
  CalendarRange,
  CalendarDays,
  Scale,
  ClipboardPen,
  Code2,
  FolderOpen,
  School,
  UsersRound,
  Presentation,
  CalendarCheck,
  FileUp,
  NotebookPen,
  BookOpenCheck,
  BookText,
  Landmark,
  ChartLine,
  ChartPie,
  LibraryBig,
  Settings2,
  UserSquareIcon,
  HelpCircle,
};

export function resolveIcon(name: string): LucideIcon {
  if (!(name in iconRegistry)) {
    // Lança erro se não registrar o Icon em modo de desenvolvimento.
    if (import.meta.env.DEV) {
      throw new Error(
        `[icon-registry] Ícone "${name}" não registado.\n` +
          `- O ícone existe no Lucide? Verifica em https://lucide.dev/icons/?search=${name}\n` +
          `- Se existe: importa-o e adiciona-o ao iconRegistry em lib/icon-registry.ts\n` +
          `- Se não existe: corrige o nome no backend (SidebarMenuService.php)`,
      );
    }

    // Icon padrão (caso não seja definido o icon).
    return CircleDashed;
  }

  return iconRegistry[name];
}
