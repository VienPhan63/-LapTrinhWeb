<?php

namespace Modules\Sales\Contracts;

/** Contract boundary: Inventory owns availability, reservations and dispatch. */
interface InventoryGateway
{
    /** @param array<int,array{sku:string,quantity:int}> $lines */
    public function reserve(string $reference, array $lines): array;

    /** @param array<int,array{sku:string,quantity:int}> $lines */
    public function dispatch(string $reference, array $lines): array;
}
