import { Link } from '@inertiajs/react';
import { show as showAluno } from '@/actions/App/Http/Controllers/Tenant/AlunoController';
import { show as showUser } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';
import { ProfileAvatarPreview } from '@/components/profile-avatar-preview';
import { TableCell } from '@/components/ui/table';

export function ElementoIdentificacaoCell({ elemento, currentUserId }) {
  return (
    <TableCell className="px-4 font-medium">
      <div className="flex items-center gap-3">
        <ProfileAvatarPreview
          src={elemento.avatar}
          name={elemento.nome}
          fallbackClassName="transition-colors group-hover:text-secondary"
        />

        <div className="flex min-w-0 flex-col">
          {elemento.can_view ? (
            <Link
              href={
                String(currentUserId) === String(elemento.user_id)
                  ? showUser.url({ user: elemento.user_id })
                  : showAluno.url({ aluno: elemento.aluno_id })
              }
              className="min-w-0 font-medium wrap-anywhere hover:underline"
            >
              {elemento.nome}
            </Link>
          ) : (
            <span className="min-w-0 wrap-anywhere">{elemento.nome}</span>
          )}

          <span className="truncate text-xs text-muted-foreground">
            {elemento.email ?? 'Email não disponível'}
          </span>
        </div>
      </div>
    </TableCell>
  );
}
