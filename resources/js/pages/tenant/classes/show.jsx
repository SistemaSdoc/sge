import { Button } from '@/components/ui/button';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardFooter,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { Link } from '@inertiajs/react';
import {
  edit,
  index as mobileHeaderParent,
} from '@/actions/App/Http/Controllers/Tenant/ClasseController';
import { setMobileHeader } from '@/utils/mobile-header';

export default function Show({ classe, can = {} }) {
  const canEdit = Boolean(can?.edit);

  setMobileHeader({
    title: classe?.nome ?? 'Classe',
    backUrl: mobileHeaderParent().url,
  });

  return (
    <div className="mx-auto w-full max-w-sm px-6 py-6 md:max-w-md md:py-40 lg:max-w-2xl">
      <Card>
        <CardHeader>
          <CardTitle>{classe.nome}</CardTitle>
          <CardDescription>{classe.ordem}</CardDescription>
          {canEdit && (
            <CardAction>
              <Button asChild variant="outline">
                <Link href={edit(classe.id).url}>Editar</Link>
              </Button>
            </CardAction>
          )}
        </CardHeader>

        <CardFooter></CardFooter>
      </Card>
    </div>
  );
}
