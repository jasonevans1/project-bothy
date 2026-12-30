<?php

declare(strict_types=1);

use App\Enums\BlockStatus;

it('gives every status its own badge color', function () {
    $colors = array_map(fn (BlockStatus $status) => $status->color(), BlockStatus::cases());

    expect(array_unique($colors))->toHaveCount(count(BlockStatus::cases()));
});
