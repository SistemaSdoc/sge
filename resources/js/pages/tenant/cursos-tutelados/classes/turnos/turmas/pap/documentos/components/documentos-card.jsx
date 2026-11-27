import { PDF } from '@/components/icons/pdf';
import { EmptyState } from '@/components/empty-state';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { DocumentosLista } from './documentos-lista';

function PdfEmptyStateIcon(props) {
  return <PDF {...props} className="h-12 w-10" />;
}

export function DocumentosCard({ documentos }) {
  return (
    <Card className="gap-0 pb-0">
      <CardHeader className="border-b">
        <CardTitle>Documentos auxiliares</CardTitle>

        <CardDescription>
          Documentos de apoio à conceção e elaboração dos trabalhos PAP.
        </CardDescription>
      </CardHeader>

      <CardContent className="p-0!">
        {documentos.length > 0 ? (
          <DocumentosLista documentos={documentos} />
        ) : (
          <EmptyState
            variant="table"
            icon={PdfEmptyStateIcon}
            title="Sem documentos disponíveis"
          />
        )}
      </CardContent>
    </Card>
  );
}
