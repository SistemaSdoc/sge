import { Link } from '@inertiajs/react';
import { ArrowUpRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { CardDescription, CardHeader, CardTitle } from '@/components/ui/card';

export function HeaderPap({ isTemas, titulo, urlDestino }) {
  const descricao = isTemas
    ? 'Acompanhe as propostas de tema e as próximas análises.'
    : 'Acompanhe as versões entregues e os trabalhos em análise.';

  const acao = isTemas ? 'Ir para os Trabalhos' : 'Ir para os Temas';

  return (
    <CardHeader className="flex flex-col gap-3 border-b border-border pt-4 sm:flex-row sm:items-end sm:justify-between">
      <div className="min-w-0">
        <CardTitle>{titulo}</CardTitle>
        <CardDescription>{descricao}</CardDescription>
      </div>

      <Button
        asChild
        size="sm"
        variant="outline"
        className="w-full sm:w-auto sm:shrink-0"
      >
        <Link href={urlDestino}>
          {acao}
          <ArrowUpRight data-icon="inline-end" />
        </Link>
      </Button>
    </CardHeader>
  );
}
