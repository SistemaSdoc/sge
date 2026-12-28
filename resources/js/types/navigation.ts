import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
  title: string;
  href?: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
  key: string;
  title: string;
  href: NonNullable<InertiaLinkProps['href']>;
  icon?: string;
  isActive?: boolean;
  disabled?: boolean;
  mobile_priority?: number | null;
  short_title?: string | null;
};

export type NavGroup = {
  id: string;
  label: string;
  items: NavItem[];
};

export type MobileHeader = {
  title: string;
  breadcrumbs?: BreadcrumbItem[];
  backUrl?: NonNullable<InertiaLinkProps['href']>;
  backMode?: 'history';
};

export interface LocalNavItem {
  title: string;
  href: string;
  icon?: LucideIcon;
  disabled?: boolean;
}
