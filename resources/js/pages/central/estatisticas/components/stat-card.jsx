import {
  Card,
  CardAction,
  CardDescription,
  CardHeader,
  CardTitle,
} from '@/components/ui/card';

export default function StatCard({ icon: Icon, label, valor, descricao }) {
  return (
    <Card size="sm">
      <CardHeader>
        <CardDescription>{label}</CardDescription>
        <CardTitle className="text-2xl tabular-nums">{valor}</CardTitle>
        {Icon && (
          <CardAction>
            <div className="flex size-9 items-center justify-center bg-muted text-muted-foreground">
              <Icon className="size-4" />
            </div>
          </CardAction>
        )}
        {descricao && (
          <p className="col-span-full text-xs text-muted-foreground">
            {descricao}
          </p>
        )}
      </CardHeader>
    </Card>
  );
}
