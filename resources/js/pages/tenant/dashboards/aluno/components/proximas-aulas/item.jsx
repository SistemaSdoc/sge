import { Badge } from '@/components/ui/badge';
import {
  Item,
  ItemContent,
  ItemTitle,
  ItemDescription,
  ItemActions,
} from '@/components/ui/item';
import { getBadgeVariantForDay, getDayCategory } from '@/utils/get-badge-color';

export function AulaItem({ aula }) {
  const diaCategory = getDayCategory(aula?.dia);
  const badgeStyles = getBadgeVariantForDay(diaCategory);
  const horarioLabel = `${aula?.horario?.hora_inicio} às ${aula?.horario?.hora_fim}`;

  return (
    <Item
      key={`${aula?.id}-${aula?.dia}`}
      variant="outline"
      className="flex-col items-start sm:flex-row sm:items-center"
    >
      <ItemContent className="w-full min-w-0 sm:flex-1">
        <ItemTitle>
          {aula?.disciplina?.sigla} - {aula?.disciplina?.nome}
        </ItemTitle>
        <ItemDescription>Professor: {aula?.professor?.nome}</ItemDescription>
      </ItemContent>

      <ItemActions className="w-full flex-col items-start sm:w-auto sm:flex-row">
        <Badge
          className={`${badgeStyles} h-auto min-h-5 w-full flex-row items-center justify-start gap-1 overflow-visible text-left whitespace-normal sm:h-5 sm:w-auto sm:justify-center sm:overflow-hidden sm:whitespace-nowrap`}
        >
          <span>{aula?.dia_label ?? diaCategory}</span>
          <span>• {horarioLabel}</span>
        </Badge>
      </ItemActions>
    </Item>
  );
}
