import { setLayoutProps } from '@inertiajs/react';
import type { MobileHeader } from '@/types/navigation';

export function setMobileHeader(mobileHeader: MobileHeader): void {
  const breadcrumbs = mobileHeader.breadcrumbs ?? [
    { title: mobileHeader.title },
  ];

  const title = breadcrumbs.at(-1)?.title ?? mobileHeader.title;

  setLayoutProps({
    mobileHeader: {
      ...mobileHeader,
      title,
      breadcrumbs,
    },
  });
}
