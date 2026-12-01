<?php

namespace App\Http\Controllers\Api;

use App\Enums\City;
use App\Enums\Education;
use App\Enums\Position;
use App\Enums\Relationship;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * Listas usadas nos formulários do painel.
 */
class OptionsController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'cities' => City::values(),
            'relationships' => array_values(array_diff(Relationship::values(), [Relationship::Responsible->value])),
            'educations' => Education::values(),
            'positions' => Position::values(),
        ]);
    }
}
