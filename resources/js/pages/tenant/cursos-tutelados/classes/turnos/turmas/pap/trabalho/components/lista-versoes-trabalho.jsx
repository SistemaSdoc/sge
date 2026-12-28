import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { VersaoCard } from './versao-card';

const VERSOES_VISIVEIS = 4;

export function ListaVersoesTrabalho({
  versoes,
  canDownload,
  obterUrlsVersao,
  obterUrlCorrecao,
}) {
  const [mostrarTodas, setMostrarTodas] = useState(false);

  if (versoes.length === 0) {
    return (
      <section className="space-y-2">
        <h2 className="text-sm font-semibold">Versões do trabalho</h2>
        <p className="border-y py-3 text-sm text-muted-foreground">
          Ainda não foi submetida nenhuma versão.
        </p>
      </section>
    );
  }

  const versoesOrdenadas = [...versoes].reverse();

  const versoesMostradas = mostrarTodas
    ? versoesOrdenadas
    : versoesOrdenadas.slice(0, VERSOES_VISIVEIS);

  const versaoActualId = String(versoes[versoes.length - 1]?.id);

  return (
    <section className="space-y-2">
      <div className="space-y-3">
        {versoesMostradas.map((versao) => {
          const urls = obterUrlsVersao(versao);

          return (
            <VersaoCard
              key={versao.id}
              versao={versao}
              isActual={String(versao.id) === versaoActualId}
              canDownload={canDownload}
              visualizarUrl={urls.visualizar}
              downloadUrl={urls.download}
              getDownloadCorrecaoUrl={obterUrlCorrecao}
            />
          );
        })}
      </div>

      {versoesOrdenadas.length > VERSOES_VISIVEIS && (
        <Button
          type="button"
          variant="link"
          className="h-auto px-0 text-xs"
          onClick={() => setMostrarTodas(!mostrarTodas)}
        >
          {mostrarTodas
            ? 'Ver menos'
            : `Ver ${versoesOrdenadas.length - VERSOES_VISIVEIS} versões anteriores`}
        </Button>
      )}
    </section>
  );
}
