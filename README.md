# Seu Maresia — Sistema de Pedidos e Comandas

Sistema web responsivo para gerenciamento de mesas, múltiplas comandas compartilhadas por mesa, lançamento de pedidos para cozinha/balcão em tempo real e fechamento diário com geração de PDF.

## Principais Funcionalidades

- **Múltiplas Comandas por Mesa**: abertura e fechamento independente de várias comandas na mesma mesa (ideal para grupos ou famílias dividindo a mesma mesa).
- **Cálculo e Divisão por `X` Pessoas**: cálculo automático do valor total da mesa, do valor individual por comanda e calculadora integrada de divisão por `X` pessoas tanto na comanda quanto na mesa inteira.
- **Tela de Pedidos em Tempo Real (`/tela-pedidos`)**: exibe todos os pedidos recém-lançados com identificação clara da mesa, comanda, itens e observações, com destaque visual e alerta sonoro opcional. Ao clicar em **Pedido Finalizado**, o card sai imediatamente da tela.
- **Histórico Temporário Diário + Relatório PDF (`/historico-diario`)**: consolida todos os valores do expediente para conferência ao fechamento, gera o PDF oficial com a logo do **Seu Maresia** e limpa o histórico diário (manualmente pelo botão *Encerrar Expediente* ou automaticamente às `06:00` BRT com backup dos PDFs no banco).
- **Cardápio Gerenciável (`/cardapio`)**: cadastro de categorias e itens com ativação/pausa rápida, além de suporte a **Itens Avulsos** no lançamento.

## Ambiente Local com Docker

1. Suba os containers (`app`, `nginx`, `db` PostgreSQL e `scheduler`):
   ```bash
   docker compose up -d
   ```
2. Execute as migrations, o seeder inicial e o build dos assets:
   ```bash
   docker compose exec app php artisan migrate --seed
   docker compose exec app npm run build
   ```
3. Acesse no navegador:
   - **Aplicação**: `http://localhost:8088`
   - **Tela de Pedidos (Preparo)**: `http://localhost:8088/tela-pedidos`
   - **Login padrão** (configurável no `.env`): `equipe@seumaresia.com.br` / `maresia123`

## Testes Automatizados

```bash
docker compose exec -T app php artisan test
```

## Deploy na Vercel (Padrão Serverless `vercel-php`)

O projeto já inclui `vercel.json`, `api/index.php`, `api/daily-close.mjs` (Vercel Schedules às `06:00` `America/Sao_Paulo`) e redirecionamento automático de escrita para `/tmp/storage`:

1. Conecte um banco **PostgreSQL** (Neon ou Supabase pela Vercel Marketplace — `DATABASE_URL` / `POSTGRES_URL` são reconhecidas automaticamente).
2. Configure nas variáveis de ambiente da Vercel:
   - `APP_KEY` (gere com `php artisan key:generate --show`)
   - `APP_URL` (URL do projeto na Vercel)
   - `DB_CONNECTION=pgsql` e `DB_SSLMODE=require`
   - `ADMIN_EMAIL` e `ADMIN_PASSWORD`
   - `CRON_SECRET` (string aleatória para autenticar a rotina agendada)
3. Rode `php artisan migrate --seed --force` apontando para o banco de produção e publique com `vercel --prod`.
