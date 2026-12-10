<?php

namespace App\Support;

/**
 * Um mundo do servidor (um processo do Canary): nome, endereço de jogo e onde fica o config.lua dele.
 *
 * Os mundos vêm de `Worlds` (config `ot.worlds.list`). `id` é o número que o client recebe no login e o que
 * vai identificar o mundo nas tabelas do jogo quando o Canary tiver `world_id`.
 */
final readonly class World
{
    public function __construct(
        public int $id,
        public string $slug,
        public string $name,
        public string $host,
        public int $port,
        public string $location,
        public string $region,
        public ?string $pvpType,
        public ?string $canaryConfig,
        public ?string $createdAt,
        public int $creationTimestamp,
    ) {}

    /**
     * @param  array{id?: int, slug?: string, name: string, game_host?: string, game_port?: int, location?: string, region?: string, pvp_type?: ?string, canary_config?: ?string, created_at?: ?string, creation_timestamp?: int}  $data
     */
    public static function fromArray(array $data): self
    {
        $name = (string) $data['name'];

        return new self(
            id: (int) ($data['id'] ?? 0),
            slug: (string) ($data['slug'] ?? strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $name))),
            name: $name,
            host: (string) ($data['game_host'] ?? '127.0.0.1'),
            port: (int) ($data['game_port'] ?? 7172),
            location: strtoupper((string) ($data['location'] ?? 'BRA')),
            region: (string) ($data['region'] ?? 'South America'),
            pvpType: ($data['pvp_type'] ?? null) ?: null,
            canaryConfig: ($data['canary_config'] ?? null) ?: null,
            createdAt: ($data['created_at'] ?? null) ?: null,
            creationTimestamp: (int) ($data['creation_timestamp'] ?? 0),
        );
    }

    /** Pasta raiz do servidor (onde fica o config.lua), ou null se não configurada. */
    public function serverPath(): ?string
    {
        return $this->canaryConfig !== null && is_dir(dirname($this->canaryConfig)) ? dirname($this->canaryConfig) : null;
    }
}
