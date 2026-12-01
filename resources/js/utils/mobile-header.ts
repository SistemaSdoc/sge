import { setLayoutProps } from '@inertiajs/react';
import type { MobileHeader } from '@/types/navigation';

export function setMobileHeader(mobileHeader: MobileHeader): void {
  setLayoutProps({ mobileHeader });
}
