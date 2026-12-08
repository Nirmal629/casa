<?php

declare(strict_types=1);

namespace App\Entities;


#[Table('ca_birdie')]
final class Bridie
{
    public function __construct(
        #[Column('ID')]
        public readonly ?int $id = null,
        #[Column('HOST_ID')]
        public readonly ?int $hostId = null,
        #[Column('BIRDIE_COST')]
        public readonly ?float $birdieCost = null,
        #[Column('BIRDIE_PRICE')]
        public readonly ?float $birdiePrice = null,
        #[Column('BIRDIE_NAME')]
        public readonly ?string $birdieName = null,
    ) {
    }

    public static function fromArray(array $row): self
    {
        return new self(
            id: isset($row['ID']) ? (int) $row['ID'] : null,
            hostId: isset($row['HOST_ID']) ? (int) $row['HOST_ID'] : null,
            birdieCost: isset($row['BIRDIE_COST']) ? (float) $row['BIRDIE_COST'] : null,
            birdiePrice: isset($row['BIRDIE_PRICE']) ? (float) $row['BIRDIE_PRICE'] : null,
            birdieName: $row['BIRDIE_NAME'] ?? null,
        );
    }
}
