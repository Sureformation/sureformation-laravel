<?php

declare(strict_types=1);

namespace Sureformation\Laravel\Console;

use Illuminate\Console\Command;
use Sureformation\Exception\SureformationException;
use Sureformation\SureformationClient;

class PingCommand extends Command
{
    protected $signature = 'sureformation:ping';

    protected $description = 'Check that the Sure Formation API key works and show its environment, partner and markets';

    public function handle(SureformationClient $client): int
    {
        try {
            $partner = $client->partner->retrieve();
        } catch (SureformationException $e) {
            $this->components->error('Sure Formation ping failed: '.$e->getMessage());

            return self::FAILURE;
        }

        $markets = implode(', ', array_map(static fn ($m) => (string) ($m['market'] ?? ''), (array) $partner->markets));

        $this->components->info('Sure Formation is reachable.');
        $this->components->twoColumnDetail('Environment', (string) $partner->environment);
        $this->components->twoColumnDetail('Partner', (string) $partner->name);
        $this->components->twoColumnDetail('Markets', $markets);
        $this->components->twoColumnDetail('Key scopes', implode(', ', (array) ($partner->key['scopes'] ?? [])));

        return self::SUCCESS;
    }
}
