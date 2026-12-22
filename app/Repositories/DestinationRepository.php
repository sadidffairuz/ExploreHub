<?php
declare(strict_types=1);
require_once __DIR__ . '/../Models/Destination.php';

final class DestinationRepository
{
    private string $source;
    public function __construct(?string $source = null)
    {
        $this->source = $source ?? dirname(__DIR__, 2) . '/public/data/destinations.json';
    }
    /** @return Destination[] */
    public function getFeatured(int $limit = 6): array
    {
        $json = is_file($this->source) ? file_get_contents($this->source) : '[]';
        $rows = json_decode($json ?: '[]', true);
        if (!is_array($rows)) return [];
        return array_map(static fn(array $row) => new Destination($row), array_slice($rows, 0, max(0, $limit)));
    }
}
