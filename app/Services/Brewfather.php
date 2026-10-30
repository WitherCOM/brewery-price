<?php

namespace App\Services;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class Brewfather
{
    private string $userId;

    private string $apiKey;

    private const BASE_URL = 'https://api.brewfather.app/v2';

    public function __construct(string $userId, string $apiKey)
    {
        $this->userId = $userId;
        $this->apiKey = $apiKey;
    }

    private function prepareToken(): string
    {
        return base64_encode($this->userId.':'.$this->apiKey);
    }

    private function get(string $endpoint, array $params = []): Response
    {
        return Http::withHeader('authorization', 'Basic '.$this->prepareToken())
            ->get(self::BASE_URL.$endpoint, $params);
    }

    public function getMashProfile(string $batchId)
    {
        $response = $this->get("/batches/$batchId", [
            'completed' => true,
            'include' => 'recipe.mash',
        ]);

        return $response->json();
    }

    public function getBatchesWithBOM(): Collection
    {
        $response = $this->get('/batches', [
            'completed' => true,
            'include' => 'batchFermentables,batchHops,batchMiscs,batchYeasts,batchFermentablesLocal,batchHopsLocal,batchMiscsLocal,batchYeastsLocal,dates,recipe.batchSize',
        ]);

        return collect($response->json())->map(function ($batch) {
            return collect([
                'id' => $batch['_id'],
                'name' => $batch['name'].$batch['batchNo'].$batch['recipe']['name'],
                'recipe_name' => $batch['recipe']['name'],
                'bottling_date' => $batch['bottlingDate'] ?? null,
                'brew_date' => $batch['brewDate'] ?? null,
                'expected_batch_size' => $batch['recipe']['batchSize'] ?? null,
                'fermentables' => collect($batch['batchFermentables'] ?? [])
                    ->merge($batch['batchFermentablesLocal'] ?? [])
                    ->map(fn ($fermentable) => [
                        'id' => $fermentable['_id'],
                        'name' => $fermentable['name'],
                        'quantity' => $fermentable['amount'],
                    ])->values()->toArray(),
                'hops' => collect($batch['batchHops'] ?? [])
                    ->merge($batch['batchHopsLocal'] ?? [])
                    ->map(fn ($hop) => [
                        'id' => $hop['_id'],
                        'name' => $hop['name'],
                        'quantity' => $hop['amount'],
                    ])->values()->toArray(),
                'miscs' => collect($batch['batchMiscs'] ?? [])
                    ->merge($batch['batchMiscsLocal'] ?? [])
                    ->map(fn ($misc) => [
                        'id' => $misc['_id'],
                        'name' => $misc['name'],
                        'quantity' => $misc['amount'],
                    ])->values()->toArray(),
                'yeasts' => collect($batch['batchYeasts'] ?? [])
                    ->merge($batch['batchYeastsLocal'] ?? [])
                    ->map(fn ($yeast) => [
                        'id' => $yeast['_id'],
                        'name' => $yeast['name'],
                        'quantity' => $yeast['amount'],
                    ])->values()->toArray(),
            ]);
        });
    }
}
