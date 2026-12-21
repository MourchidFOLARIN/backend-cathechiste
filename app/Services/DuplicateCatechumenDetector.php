<?php

namespace App\Services;

use App\Models\Catechumen;
use App\Support\NameNormalizer;
use Illuminate\Database\Eloquent\Collection;

class DuplicateCatechumenDetector
{
    /**
     * @return Collection<int, Catechumen>
     */
    public function find(string $lastName, string $birthDate): Collection
    {
        return Catechumen::query()
            ->with('user')
            ->where('normalized_last_name', NameNormalizer::normalize($lastName))
            ->whereDate('birth_date', $birthDate)
            ->orderBy('id')
            ->get();
    }
}
