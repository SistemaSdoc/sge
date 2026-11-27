import {
  Table,
  TableBody,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table';
import { DocumentoItem } from './documento-item';

export function DocumentosLista({ documentos }) {
  return (
    <Table>
      <TableHeader>
        <TableRow className="bg-muted/72">
          <TableHead className="px-4">Documento</TableHead>
          <TableHead className="px-4 text-right">Acções</TableHead>
        </TableRow>
      </TableHeader>

      <TableBody>
        {documentos.map((documento) => (
          <DocumentoItem key={documento.titulo} {...documento} />
        ))}
      </TableBody>
    </Table>
  );
}
