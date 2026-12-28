import { index } from '@/actions/App/Http/Controllers/Central/UserController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Show({ user }) {
  setMobileHeader({ title: user?.nome ?? 'Usuário', backUrl: index().url });

  return <h1>SHow do user central</h1>;
}
