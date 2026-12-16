<?php

namespace App\Console\Commands;

use App\Domain\Identity\Enums\ApiAbility;
use App\Domain\Identity\Models\ApiClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('api:token {client : The API client name, e.g. website} {--ability=* : content:read or enquiries:create}')]
#[Description('Mint an API token for a client (created if new) and print it once')]
class MintApiToken extends Command
{
    public function handle(): int
    {
        /** @var array<int, string> $given */
        $given = (array) $this->option('ability');

        foreach ($given as $ability) {
            if (ApiAbility::tryFrom($ability) === null) {
                $this->error("Unknown ability “{$ability}”. Use content:read or enquiries:create.");

                return self::FAILURE;
            }
        }

        if ($given === []) {
            $this->error('Give at least one --ability.');

            return self::FAILURE;
        }

        $client = ApiClient::query()->firstOrCreate(['name' => (string) $this->argument('client')]);
        $token = $client->createToken('api', array_values(array_unique($given)))->plainTextToken;

        $this->info("Token for {$client->name}. It is shown once; store it now.");
        $this->line($token);

        return self::SUCCESS;
    }
}
