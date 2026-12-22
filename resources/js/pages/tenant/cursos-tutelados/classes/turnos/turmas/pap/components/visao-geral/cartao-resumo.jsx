import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';
import {
  Card,
  CardAction,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';

export function CartaoResumo({ titulo, descricao, href }) {
  const cartao = (
    <Card className="relative h-full gap-0 ring-border transition-colors">
      <CardHeader className="grid-cols-[1fr_auto] pr-10 pb-0">
        <CardTitle>{titulo}</CardTitle>
        {href && (
          <CardAction className="absolute top-1/2 right-4 -translate-y-1/2">
            <ChevronRight className="size-4 text-muted-foreground transition-colors group-hover:text-secondary" />
          </CardAction>
        )}
      </CardHeader>

      <CardContent className="pr-10">
        <CardDescription className="line-clamp-2">{descricao}</CardDescription>
      </CardContent>
    </Card>
  );

  if (!href) {
    return cartao;
  }

  return (
    <Link href={href} className="group block h-full">
      {cartao}
    </Link>
  );
}
