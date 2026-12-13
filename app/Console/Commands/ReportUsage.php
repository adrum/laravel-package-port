<?php

namespace App\Console\Commands;

use App\Models\UsageEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

#[Signature('usage:report {--hours=24 : How far back to look}')]
#[Description('Summarize API, MCP and packages.json requests recorded by the RecordUsage middleware')]
class ReportUsage extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        $events = fn (): Builder => UsageEvent::query()->where('created_at', '>=', now()->subHours($hours));

        $this->info("Requests in the last {$hours} hours");

        $this->table(['Channel', 'Requests', 'Errors (4xx/5xx)'], $events()
            ->selectRaw('channel, count(*) as requests, sum(case when status >= 400 then 1 else 0 end) as errors')
            ->groupBy('channel')->orderByDesc('requests')->toBase()->get()
            ->map(fn (object $row): array => [$row->channel, $row->requests, $row->errors]));

        $this->table(['Channel', 'Endpoint or MCP tool', 'Requests'], $events()
            ->selectRaw('channel, name, count(*) as requests')
            ->groupBy('channel', 'name')->orderByDesc('requests')->limit(20)->toBase()->get()
            ->map(fn (object $row): array => [$row->channel, $row->name, $row->requests]));

        $this->table(['Client', 'Requests'], $events()
            ->selectRaw('client, count(*) as requests')
            ->groupBy('client')->orderByDesc('requests')->limit(10)->toBase()->get()
            ->map(fn (object $row): array => [$row->client ?? '(none)', $row->requests]));

        return self::SUCCESS;
    }
}
