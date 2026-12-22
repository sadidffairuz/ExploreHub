<?php
declare(strict_types=1);

final class Destination
{
    public function __construct(private array $attributes) {}
    public function getId(): string { return (string)($this->attributes['id'] ?? ''); }
    public function getTitle(): string { return (string)($this->attributes['title'] ?? ''); }
    public function getImage(): string { return (string)($this->attributes['image'] ?? ''); }
    public function getLocation(): string { return (string)($this->attributes['location'] ?? ''); }
    public function getDescription(): string { return (string)($this->attributes['description'] ?? ''); }
    public function getDuration(): string { return (string)($this->attributes['duration'] ?? ''); }
    public function getDifficulty(): string { return (string)($this->attributes['difficulty'] ?? ''); }
    public function getCategoryLabel(): string { return (string)($this->attributes['categoryLabel'] ?? 'Wisata'); }
    public function getFormattedPrice(): string { return 'Rp ' . number_format((int)($this->attributes['price'] ?? 0), 0, ',', '.'); }
    public function isAvailable(): bool { return (bool)($this->attributes['available'] ?? true); }
    public function getStatusLabel(): string { return $this->isAvailable() ? 'Informasi tersedia' : 'Perlu konfirmasi'; }
}
