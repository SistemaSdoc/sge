import { setMobileHeader } from '@/utils/mobile-header';

export default function Dashboard({ data }) {
  setMobileHeader({ title: 'Início' });

  return <h1>{data}</h1>;
}
