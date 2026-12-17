<?php

namespace App\Http\Requests\Setup;

use App\Authorization\CapabilityAuthorizer;
use App\Authorization\CapabilityCatalog;
use App\Models\Foundation\Institution;
use Illuminate\Foundation\Http\FormRequest;

abstract class EducationCatalogRequest extends FormRequest
{
    public function authorize(): bool
    {
        abort_unless((bool) config('education_catalogs.management_enabled', false), 404);

        return app(CapabilityAuthorizer::class)->decideFresh($this->user(), CapabilityCatalog::SETUP_EDUCATION_CATALOGS_MANAGE, [
            'institution_id' => (int) Institution::current()->getKey(),
        ])->allowed;
    }

    protected function entryRules(): array
    {
        $rules = [
            'id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'expected_version' => ['required', 'integer', 'min:0'],
            'name' => ['required', 'string', 'max:255'],
            'aliases' => ['present', 'array', 'max:50'],
            'aliases.*' => ['required', 'string', 'max:255'],
            'classification_provenance' => ['prohibited'],
        ];
        if ($this->route('category') === 'schools') {
            $rules['address'] = ['sometimes', 'nullable', 'string', 'max:500'];
        } elseif ($this->route('category') === 'strands') {
            $rules['acronym'] = ['sometimes', 'nullable', 'string', 'max:32'];
            $rules['demo_label'] = ['sometimes', 'nullable', 'string', 'max:255'];
            $rules['classification'] = ['present', 'nullable', 'in:current,legacy'];
        } elseif ($this->route('category') === 'previous_courses') {
            $rules['acronym'] = ['sometimes', 'nullable', 'string', 'max:32'];
            $rules['qualification_level'] = ['sometimes', 'nullable', 'in:bachelor,associate,diploma,postgraduate,other'];
            $rules['discipline_code'] = ['sometimes', 'nullable', 'string', 'max:64'];
            $rules['discipline_name'] = ['sometimes', 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
