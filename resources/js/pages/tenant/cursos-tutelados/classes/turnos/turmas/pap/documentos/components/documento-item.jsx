import { Download, ExternalLink } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { PDF } from '@/components/icons/pdf';
import { TableCell, TableRow } from '@/components/ui/table';

export function DocumentoItem({ titulo, url, downloadUrl }) {
  return (
    <TableRow className="group cursor-pointer">
      <TableCell className="p-0 whitespace-normal">
        <a
          href={url}
          target="_blank"
          rel="noopener noreferrer"
          aria-label={`Abrir ${titulo}`}
          className="flex min-w-0 flex-1 items-center gap-3 p-3 text-left focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-hidden"
        >
          <PDF aria-hidden="true" className="size-6 shrink-0" />

          <span className="min-w-0">
            <span className="block font-medium">{titulo}</span>

            <span className="inline-flex items-center gap-1 text-xs text-muted-foreground group-hover:underline">
              Clique aqui para abrir
              <ExternalLink
                aria-hidden="true"
                className="size-3 transition-colors group-hover:text-secondary"
              />
            </span>
          </span>
        </a>
      </TableCell>

      <TableCell className="relative p-0 text-right">
        <a
          href={url}
          target="_blank"
          rel="noopener noreferrer"
          aria-label={`Abrir ${titulo}`}
          className="absolute inset-0 focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:outline-hidden"
        />

        <Button
          asChild
          variant="outline"
          size="xs"
          className="relative z-10 mr-3 shrink-0"
        >
          <a href={downloadUrl} aria-label={`Baixar ${titulo}`}>
            <Download aria-hidden="true" />
            Baixar
          </a>
        </Button>
      </TableCell>
    </TableRow>
  );
}
