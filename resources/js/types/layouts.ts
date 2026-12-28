import type { ReactNode } from 'react';
import type {
  BreadcrumbItem,
  MobileHeader,
  NavGroup,
} from '@/types/navigation';

export type AppLayoutProps = {
  children: ReactNode;
  breadcrumbs?: BreadcrumbItem[];
  mobileHeader?: MobileHeader;
};

export type AuthLayoutProps = {
  children?: ReactNode;
  name?: string;
  title?: string;
  description?: string;
};

export type SettingsLayoutProps = {
  children: ReactNode;
};

export type UserProfile = {
  id: string;
  nome: string;
  email: string;
  avatar?: string | null;
  avatarUrl?: string | null;
  isAluno?: boolean;
};

export type UserProfileLayoutProps = {
  children: ReactNode;
};

export type PapGroup = {
  id?: string | number;
  nome?: string;
  routeContext?: 'instituicao' | 'colegio';
  params?: Record<string, string | number>;
  can?: {
    verBanca?: boolean;
    verListaGrupos?: boolean;
  };
  turma?: {
    nome?: string;
  } | null;
};

export type PapGroupLayoutProps = {
  children: ReactNode;
  grupo: PapGroup;
  mobileHeader?: MobileHeader;
};

export type AuthInstitution = {
  logo_url?: string | null;
  nome?: string;
};

export type ResolvedSidebar = NavGroup[];
