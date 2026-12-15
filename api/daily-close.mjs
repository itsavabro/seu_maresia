import { handleSchedule } from '@vercel/schedules';

export const POST = handleSchedule(async (metadata) => {
  const baseUrl = process.env.APP_URL
    ? process.env.APP_URL.replace(/\/$/, '')
    : `https://${process.env.VERCEL_URL}`;
  const secret = process.env.CRON_SECRET || process.env.APP_KEY || '';

  const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Maresia-Schedule-Secret': secret,
    'X-Vercel-Schedule-Execution-Id': metadata.executionId,
  };

  if (process.env.VERCEL_AUTOMATION_BYPASS_SECRET) {
    headers['x-vercel-protection-bypass'] = process.env.VERCEL_AUTOMATION_BYPASS_SECRET;
  }

  const response = await fetch(`${baseUrl}/internal/schedules/daily-close`, {
    method: 'POST',
    headers,
    body: JSON.stringify({
      name: metadata.name,
      executionId: metadata.executionId,
      scheduledAt: metadata.scheduledAt.toISOString(),
    }),
  });

  if (!response.ok) {
    const body = await response.text();
    throw new Error(`Falha ao executar fechamento diario (${response.status}): ${body}`);
  }
});
