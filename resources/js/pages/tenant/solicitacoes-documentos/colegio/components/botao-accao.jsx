import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';

export function BotaoAccao({ accao, completo = false, aoClicar }) {
  const tamanho = completo ? 'sm' : 'xs';
  const classe = completo ? '' : 'text-[10px]';
  const rotulo = completo ? accao.label : (accao.curto ?? accao.label);

  if (accao.href) {
    return (
      <Button
        asChild
        size={tamanho}
        variant={accao.variante ?? 'outline'}
        className={classe}
      >
        <Link href={accao.href}>{rotulo}</Link>
      </Button>
    );
  }

  const botao = (
    <Button
      type="button"
      size={tamanho}
      variant={accao.variante ?? 'outline'}
      className={classe}
      disabled={accao.disabled}
      title={accao.title}
      onClick={() => {
        aoClicar?.();
        accao.executar();
      }}
    >
      {rotulo}
    </Button>
  );

  if (accao.disabled && accao.title) {
    return (
      <span className="inline-flex" title={accao.title}>
        {botao}
      </span>
    );
  }

  return botao;
}
