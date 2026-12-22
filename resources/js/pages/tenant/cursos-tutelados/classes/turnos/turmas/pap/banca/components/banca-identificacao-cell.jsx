import { Link } from '@inertiajs/react';
import { show as showProfessor } from '@/actions/App/Http/Controllers/Tenant/ProfessorController';
import { show as showUser } from '@/actions/App/Http/Controllers/Tenant/UserProfileController';
import { ProfileAvatarPreview } from '@/components/profile-avatar-preview';
import { TableCell } from '@/components/ui/table';

export function BancaIdentificacaoCell({ jurado }) {
  return (
    <TableCell className="px-4 font-medium">
      <div className="flex items-center gap-3">
        <ProfileAvatarPreview
          src={jurado.avatar}
          name={jurado.nome}
          fallbackClassName="transition-colors group-hover:text-secondary"
        />

        <div className="flex min-w-0 flex-col">
          {jurado.can_view ? (
            <Link
              href={
                jurado.is_current_user
                  ? showUser.url({ user: jurado.user_id })
                  : showProfessor.url({ professor: jurado.professor_id })
              }
              className="min-w-0 font-medium wrap-anywhere hover:underline"
            >
              {jurado.nome}
            </Link>
          ) : (
            <span className="min-w-0 wrap-anywhere">{jurado.nome}</span>
          )}

          <span className="truncate text-xs text-muted-foreground">
            {jurado.email ?? 'Email não disponível'}
          </span>
        </div>
      </div>
    </TableCell>
  );
}
