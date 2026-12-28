import { Form, Head, usePage } from '@inertiajs/react';
import {
  update as centralUpdate,
  edit as centralEdit,
} from '@/actions/App/Http/Controllers/Central/Settings/ProfileController';
import { Link } from '@inertiajs/react';
import { update } from '@/actions/App/Http/Controllers/Tenant/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/actions/App/Http/Controllers/Tenant/Settings/ProfileController';
//rota errada temporaria
import { create as send } from '@/actions/App/Http/Controllers/Tenant/Auth/AuthenticatedSessionController';
import { index as mobileHeaderParent } from '@/actions/App/Http/Controllers/Tenant/DashboardController';
import { setMobileHeader } from '@/utils/mobile-header';

const currentProfileEdit = () => {
  if (typeof window === 'undefined') {
    return edit();
  }

  const centralUrl = new URL(centralEdit().url, window.location.origin);

  return centralUrl.host === window.location.host ? centralEdit() : edit();
};

export default function Profile({ mustVerifyEmail, status }) {
  const { auth, isTenant } = usePage().props;
  const profileUpdate = isTenant ? update : centralUpdate;
  const profileEdit = isTenant ? edit : centralEdit;

  setMobileHeader({
    title: 'Configurações do perfil',
    backUrl: mobileHeaderParent().url,
  });
  return (
    <>
      <Head title="Configurações do perfil" />

      <h1 className="sr-only">Configurações do perfil</h1>

      <div className="space-y-6">
        <Heading
          variant="small"
          title="Perfil"
          description="Actualize as informações do seu perfil e endereço de email"
        />

        <Form
          {...profileUpdate.form()}
          options={{
            preserveScroll: true,
          }}
          className="space-y-6"
        >
          {({ processing, errors }) => (
            <>
              <div className="grid gap-2">
                <Label htmlFor="nome">Nome</Label>

                <Input
                  id="nome"
                  className="mt-1 block w-full"
                  defaultValue={auth.user.nome}
                  name="nome"
                  required
                  autoComplete="nome"
                  placeholder="Nome completo"
                />

                <InputError className="mt-2" message={errors.nome} />
              </div>

              <div className="grid gap-2">
                <Label htmlFor="email">Endereço de email</Label>

                <Input
                  id="email"
                  type="email"
                  className="mt-1 block w-full"
                  defaultValue={auth.user.email}
                  name="email"
                  required
                  autoComplete="username"
                  placeholder="Endereço de email"
                />

                <InputError className="mt-2" message={errors.email} />
              </div>

              {mustVerifyEmail && auth.user.email_verified_at === null && (
                <div>
                  <p className="-mt-4 text-sm text-muted-foreground">
                    Seu endereço de email não está verificado.{' '}
                    <Link
                      href={send()}
                      as="button"
                      className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                      Clique aqui para reenviar o email de verificação.
                    </Link>
                  </p>

                  {status === 'verification-link-sent' && (
                    <div className="mt-2 text-sm font-medium text-green-600">
                      Um novo link de verificação foi enviado para o seu
                      endereço de email.
                    </div>
                  )}
                </div>
              )}

              <div className="flex items-center gap-4">
                <Button disabled={processing} data-test="update-profile-button">
                  Salvar alterações
                </Button>
              </div>
            </>
          )}
        </Form>
      </div>

      {/*<DeleteUser />*/}
    </>
  );
}

Profile.layout = {
  breadcrumbs: [
    {
      title: 'Configurações do perfil',
      href: currentProfileEdit(),
    },
  ],
};
