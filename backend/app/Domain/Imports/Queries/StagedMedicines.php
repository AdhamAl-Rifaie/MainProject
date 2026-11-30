<?php

namespace App\Domain\Imports\Queries;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class StagedMedicines
{
    public function matchingNames(?string $search): Builder
    {
        return DB::table('eg_drug_candidates')
            ->when($search !== null, function (Builder $query) use ($search): void {
                $pattern = '%'.$search.'%';
                $query->where(fn (Builder $medicines) => $medicines->whereLike('name', $pattern)
                    ->orWhereLike('arabic_name', $pattern)->orWhereLike('company', $pattern));
            });
    }
}
