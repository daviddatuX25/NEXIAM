<?php

namespace App\Http\Controllers\Admission;

use App\Foundation\Queries\ApplicationSuggestionListsQuery;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admission\SchoolSuggestionOptionsRequest;
use App\Models\Foundation\Institution;
use Illuminate\Http\JsonResponse;

final class SchoolSuggestionOptionsController extends Controller
{
    public function __invoke(SchoolSuggestionOptionsRequest $request, ApplicationSuggestionListsQuery $suggestions): JsonResponse
    {
        $institution = Institution::current();
        abort_unless($institution instanceof Institution, 404);

        $filters = $request->validated();
        foreach (['cursor', 'limit'] as $key) {
            if (isset($filters[$key])) {
                $filters[$key] = (int) $filters[$key];
            }
        }

        return response()->json($suggestions->searchSchools((int) $institution->getKey(), $filters));
    }
}
