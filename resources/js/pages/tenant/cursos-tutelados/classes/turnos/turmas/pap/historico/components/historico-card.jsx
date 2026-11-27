import { Landmark } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';
import { HistoricoItem } from './historico-item';

export function HistoricoCard({ historico = [] }) {
  return (
    <Card className="gap-0">
      <CardHeader className="border-b">
        <CardTitle>Histórico</CardTitle>

        <CardDescription>
          Registo de todas as decisões e alterações de tema
        </CardDescription>
      </CardHeader>

      <CardContent className="p-0!">
        {historico.length === 0 ? (
          <EmptyState
            variant="table"
            icon={Landmark}
            title="Nenhum registo encontrado"
            description="Decida sobre a aprovação, reprovação ou solicite melhorias."
          />
        ) : (
          <div className="divide-y">
            {historico.map((item) => (
              <HistoricoItem key={item.id} item={item} />
            ))}
          </div>
        )}
      </CardContent>
    </Card>
  );
}
