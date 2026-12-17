<?php

namespace App\Http\Controllers\Admission;

use App\Admission\Queries\EducationCatalogOptionsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\EducationCatalogOptionsRequest;
use App\Models\Foundation\Institution;
use Illuminate\Http\JsonResponse;

final class EducationCatalogOptionsController extends Controller
{
    public function __invoke(EducationCatalogOptionsRequest $request, EducationCatalogOptionsQuery $query): JsonResponse
    {
        $institution = Institution::current();
        $validated = $request->validated();
        $filters = array_diff_key($validated, ['category' => true]);
        foreach (['cursor', 'selected_id', 'limit'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (int) $filters[$key];
            }
        }

        return response()->json($query->search(
            (int) $institution->getKey(),
            (string) $validated['category'],
            $filters,
        ));
    }
}
