import { Link } from '@inertiajs/react';
import {
  Avatar,
  AvatarFallback,
  AvatarGroup,
  AvatarGroupCount,
} from '@/components/ui/avatar';
import {
  Tooltip,
  TooltipContent,
  TooltipTrigger,
} from '@/components/ui/tooltip';

export function ElementosAvatares({
  avatares,
  semElementos,
  restantes,
  tooltipRestantes,
  isSmallScreen,
}) {
  if (semElementos) {
    return <span className="text-xs text-muted-foreground">Sem elementos</span>;
  }

  const conteudoAvatares = (
    <AvatarGroup className="-space-x-1 *:data-[slot=avatar]:ring-0">
      {avatares.map((avatar) => {
        const elementoAvatar = (
          <Avatar
            key={avatar.id}
            size="sm"
            tabIndex={!isSmallScreen && !avatar.href ? 0 : undefined}
            role={avatar.href ? undefined : 'img'}
            aria-label={avatar.href ? undefined : avatar.nome}
            className="size-7.5 border-2 border-background after:hidden"
          >
            <AvatarFallback
              style={{ backgroundImage: avatar.gradiente }}
              className="bg-muted text-[10px] font-bold text-white"
            >
              {avatar.href ? (
                <Link
                  href={avatar.href}
                  aria-label={`Ver ${avatar.nome}`}
                  className="flex size-full items-center justify-center rounded-full"
                  onClick={(event) => event.stopPropagation()}
                >
                  {avatar.iniciais}
                </Link>
              ) : (
                avatar.iniciais
              )}
            </AvatarFallback>
          </Avatar>
        );

        return isSmallScreen ? (
          elementoAvatar
        ) : (
          <Tooltip key={avatar.id}>
            <TooltipTrigger asChild>{elementoAvatar}</TooltipTrigger>
            <TooltipContent showArrow={false}>{avatar.nome}</TooltipContent>
          </Tooltip>
        );
      })}

      {restantes > 0 &&
        (isSmallScreen ? (
          <AvatarGroupCount
            tabIndex={0}
            aria-label={tooltipRestantes}
            className="size-7.5 border border-border bg-transparent text-[10px] text-muted-foreground ring-0"
          >
            +{restantes}
          </AvatarGroupCount>
        ) : (
          <Tooltip>
            <TooltipTrigger asChild>
              <AvatarGroupCount
                tabIndex={0}
                aria-label={tooltipRestantes}
                className="size-7.5 border border-border bg-transparent text-[10px] text-muted-foreground ring-0"
              >
                +{restantes}
              </AvatarGroupCount>
            </TooltipTrigger>
            <TooltipContent showArrow={false}>
              {tooltipRestantes}
            </TooltipContent>
          </Tooltip>
        ))}
    </AvatarGroup>
  );

  return conteudoAvatares;
}
