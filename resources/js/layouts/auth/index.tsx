import { Link, usePage } from '@inertiajs/react';
import { home } from '@/routes';
import type { AuthInstitution, AuthLayoutProps } from '@/types';

export default function AuthLayout({
  title = '',
  description = '',
  children,
}: AuthLayoutProps) {
  const { instituicao } = usePage<{ instituicao?: AuthInstitution }>().props;

  return (
    <div className="flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10">
      <div className="w-full max-w-sm">
        <div className="flex flex-col gap-8">
          <div className="flex flex-col items-center gap-4">
            <Link
              href={home()}
              className="flex flex-col items-center gap-2 font-medium"
            >
              {instituicao?.logo_url ? (
                <img
                  src={instituicao.logo_url}
                  alt={instituicao.nome}
                  className="w-46 object-contain"
                />
              ) : (
                <span className="text-lg font-semibold">
                  {instituicao?.nome}
                </span>
              )}
              <span className="sr-only">{title}</span>
            </Link>

            <div className="space-y-2 text-center">
              <h1 className="text-xl font-medium">{title}</h1>

              <p className="text-center text-sm text-muted-foreground">
                {description}
              </p>
            </div>
          </div>
          {children}
        </div>
      </div>

      <div className="flex flex-col items-center gap-2 text-xs text-muted-foreground">
        {/*<span className="font-medium">Desenvolvido por Tunganetu</span>*/}
        <img
          src="/images/tunganetu-02.jpg.jpeg"
          alt="Tunganetu"
          className="h-16 w-auto object-contain"
        />
      </div>

      <span className="text-[10px] opacity-70">
        © {new Date().getFullYear()} Tunganetu · Todos os direitos reservados
      </span>
    </div>
  );
}
