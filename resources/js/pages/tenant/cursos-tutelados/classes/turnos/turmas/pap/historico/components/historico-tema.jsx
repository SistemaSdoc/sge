import { FileText } from 'lucide-react';

export function HistoricoTema({ item }) {
  return (
    <div className="flex items-start gap-2 border bg-muted/30 px-3 py-2 text-xs">
      <FileText className="mt-0.5 size-3.5 shrink-0 text-muted-foreground" />
      <div className="space-y-1">
        <p>
          <span className="font-medium">Tema:</span> {item.tema}
        </p>

        {item.problema && (
          <p>
            <span className="font-medium">Problema:</span> {item.problema}
          </p>
        )}

        {item.objectivo_geral && (
          <p>
            <span className="font-medium">Objectivo Geral:</span>{' '}
            {item.objectivo_geral}
          </p>
        )}

        {item.objectivos_especificos && (
          <p>
            <span className="font-medium">Objectivos Específicos:</span>{' '}
            {item.objectivos_especificos}
          </p>
        )}
      </div>
    </div>
  );
}
