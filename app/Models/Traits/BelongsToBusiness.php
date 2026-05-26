<?php

declare(strict_types=1);

namespace App\Models\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

trait BelongsToBusiness
{
    protected static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $query): void {
            if (auth()->check() && auth()->user()->business_id) {
                $query->where(
                    $query->getModel()->getTable().'.business_id',
                    auth()->user()->business_id
                );
            }
        });
    }
}
