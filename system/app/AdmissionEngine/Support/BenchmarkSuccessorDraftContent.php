<?php

namespace App\AdmissionEngine\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class BenchmarkSuccessorDraftContent
{
    private const WEIGHTS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE', 'education_fit'];

    private const METRICS = ['gwa', 'LOGIC', 'PROFILE_VERBAL', 'PROFILE_QUANT', 'SPATIAL', 'MEMORY', 'LANGUAGE'];

    private const CATEGORIES = ['highly', 'good', 'less', 'not'];

    public const UNREVIEWED_IDENTITIES = 'unreviewed_education_identities';

    public const PROFILES = 'profiles';

    public const SYNTHETIC_GENERATION = 'synthetic_generation';

    public const SYNTHETIC_CONTEXT = 'synthetic_context';

    public const SYNTHETIC_CONTEXT_DEFINITION = 'synthetic-cmi-onehot-v1';

    public const GENERATOR_IDENTITY = 'synthetic-quarter-v1';

    public const AUTHORING_VERSIONS = ['successor-json-v1', 'successor-json-v2', 'successor-json-v3', 'successor-json-v4', 'successor-json-v5', 'successor-json-v6'];

    public const DRAFT_PROPOSAL = 'draft_proposal';

    public const EDUCATION_PROPOSALS = 'education_relationship_proposals';

    /** @param array<string,mixed> $content */
    public static function version(array $content): string
    {
        if (array_key_exists(self::DRAFT_PROPOSAL, $content) || array_key_exists(self::EDUCATION_PROPOSALS, $content)) {
            return 'successor-json-v6';
        }
        if (array_key_exists(self::SYNTHETIC_CONTEXT, $content)) {
            return 'successor-json-v5';
        }
        if (array_key_exists(self::SYNTHETIC_GENERATION, $content)) {
            return 'successor-json-v4';
        }
        if (array_key_exists(self::PROFILES, $content)) {
            return 'successor-json-v3';
        }

        return array_key_exists(self::UNREVIEWED_IDENTITIES, $content) ? 'successor-json-v2' : 'successor-json-v1';
    }

    /** @param array<string,mixed> $content */
    public static function validate(array $content, ?string $authoringVersion = null): void
    {
        $authoringVersion ??= self::version($content);
        $versions = self::AUTHORING_VERSIONS;
        if (! in_array($authoringVersion, $versions, true)
            || ($authoringVersion === 'successor-json-v1' && (array_key_exists(self::UNREVIEWED_IDENTITIES, $content) || array_key_exists(self::PROFILES, $content)))
            || ($authoringVersion === 'successor-json-v2' && (! array_key_exists(self::UNREVIEWED_IDENTITIES, $content) || array_key_exists(self::PROFILES, $content)))
            || ($authoringVersion === 'successor-json-v3' && (! array_key_exists(self::PROFILES, $content) || array_key_exists(self::SYNTHETIC_GENERATION, $content)))
            || ($authoringVersion === 'successor-json-v4' && (! array_key_exists(self::PROFILES, $content) || ($content[self::SYNTHETIC_GENERATION] ?? null) !== self::GENERATOR_IDENTITY))
            || ($authoringVersion === 'successor-json-v5' && (! array_key_exists(self::PROFILES, $content) || ! array_key_exists(self::SYNTHETIC_CONTEXT, $content)))) {
            throw ValidationException::withMessages(['content' => 'This draft uses an unsupported authoring version.']);
        }

        $allowed = ['categories', 'weights'];
        if ($authoringVersion === 'successor-json-v6') {
            $allowed = [...$allowed, self::DRAFT_PROPOSAL, self::EDUCATION_PROPOSALS, self::UNREVIEWED_IDENTITIES, self::PROFILES, self::SYNTHETIC_GENERATION, self::SYNTHETIC_CONTEXT];
            self::validateProposal($content);
            if (array_key_exists(self::PROFILES, $content)) {
                self::validateProfiles($content[self::PROFILES], true);
            }
            if (array_key_exists(self::SYNTHETIC_CONTEXT, $content)) {
                self::validateSyntheticContext($content[self::SYNTHETIC_CONTEXT], $content[self::PROFILES] ?? [], true);
            }
        }
        if (in_array($authoringVersion, ['successor-json-v2', 'successor-json-v3', 'successor-json-v4', 'successor-json-v5'], true)) {
            $allowed[] = self::UNREVIEWED_IDENTITIES;
        }
        if (in_array($authoringVersion, ['successor-json-v3', 'successor-json-v4', 'successor-json-v5'], true)) {
            $allowed[] = self::PROFILES;
            self::validateProfiles($content[self::PROFILES], in_array($authoringVersion, ['successor-json-v4', 'successor-json-v5'], true));
        }
        if (in_array($authoringVersion, ['successor-json-v4', 'successor-json-v5', 'successor-json-v6'], true) && array_key_exists(self::SYNTHETIC_GENERATION, $content)) {
            $allowed[] = self::SYNTHETIC_GENERATION;
            if ($content[self::SYNTHETIC_GENERATION] !== self::GENERATOR_IDENTITY) {
                throw ValidationException::withMessages(['content.synthetic_generation' => 'The generation marker is unsupported.']);
            }
        }
        if ($authoringVersion === 'successor-json-v5') {
            $allowed[] = self::SYNTHETIC_CONTEXT;
            self::validateSyntheticContext($content[self::SYNTHETIC_CONTEXT], $content[self::PROFILES]);
        }
        if (in_array($authoringVersion, ['successor-json-v2', 'successor-json-v3', 'successor-json-v4', 'successor-json-v5', 'successor-json-v6'], true)
            && array_key_exists(self::UNREVIEWED_IDENTITIES, $content)) {
            self::validateUnreviewedIdentities($content[self::UNREVIEWED_IDENTITIES]);
        }
        foreach (['categories', 'weights'] as $section) {
            if (array_key_exists($section, $content) && ! is_array($content[$section])) {
                throw ValidationException::withMessages(["content.$section" => 'This field must be an array.']);
            }
        }
        foreach ($content['categories'] ?? [] as $category => $metrics) {
            if (! is_array($metrics)) {
                throw ValidationException::withMessages(["content.categories.$category" => 'This field must be an array.']);
            }
            foreach ($metrics as $metric => $endpoints) {
                if (! is_array($endpoints)) {
                    throw ValidationException::withMessages(["content.categories.$category.$metric" => 'This field must be an array.']);
                }
                foreach ($endpoints as $endpoint => $value) {
                    self::requireFiniteOrNull($value, "content.categories.$category.$metric.$endpoint");
                }
            }
        }
        foreach ($content['weights'] ?? [] as $weight => $value) {
            self::requireFiniteOrNull($value, "content.weights.$weight");
        }
        Validator::make(['content' => $content], ['content' => ['present', 'array:'.implode(',', $allowed)]] + self::rules())->validate();
    }

    /** @param array<string,mixed> $content */
    private static function validateProposal(array $content): void
    {
        Validator::make($content, [
            self::DRAFT_PROPOSAL => ['required', 'array:identity,version,status,program_code,sources,assumptions,rationale'],
            self::DRAFT_PROPOSAL.'.identity' => ['required', 'string', 'max:255'],
            self::DRAFT_PROPOSAL.'.version' => ['required', 'integer', 'in:1'],
            self::DRAFT_PROPOSAL.'.status' => ['required', 'in:unreviewed'],
            self::DRAFT_PROPOSAL.'.program_code' => ['required', 'string', 'max:64'],
            self::DRAFT_PROPOSAL.'.rationale' => ['required', 'string', 'max:16000'],
            self::DRAFT_PROPOSAL.'.sources' => ['required', 'array', 'min:1', 'max:100'],
            self::DRAFT_PROPOSAL.'.sources.*' => ['required', 'array:url,title'],
            self::DRAFT_PROPOSAL.'.sources.*.url' => ['required', 'url:http,https', 'max:2400'],
            self::DRAFT_PROPOSAL.'.sources.*.title' => ['sometimes', 'string', 'max:1000'],
            self::DRAFT_PROPOSAL.'.assumptions' => ['required', 'array', 'min:1', 'max:64'],
            self::DRAFT_PROPOSAL.'.assumptions.*' => ['required', 'string', 'max:4000'],
            self::EDUCATION_PROPOSALS => ['present', 'array', 'list', 'max:1000'],
            self::EDUCATION_PROPOSALS.'.*' => ['required', 'array:pathway,source_namespace,source_key,category,status,rationale,sources,assumptions'],
            self::EDUCATION_PROPOSALS.'.*.pathway' => ['required', 'in:new,transferee'],
            self::EDUCATION_PROPOSALS.'.*.source_namespace' => ['required', 'string', 'max:255'],
            self::EDUCATION_PROPOSALS.'.*.source_key' => ['required', 'string', 'max:255'],
            self::EDUCATION_PROPOSALS.'.*.category' => ['present', 'nullable', 'in:'.implode(',', self::CATEGORIES)],
            self::EDUCATION_PROPOSALS.'.*.status' => ['required', 'in:unreviewed'],
            self::EDUCATION_PROPOSALS.'.*.rationale' => ['required', 'string', 'max:8000'],
            self::EDUCATION_PROPOSALS.'.*.sources' => ['present', 'array', 'max:100'],
            self::EDUCATION_PROPOSALS.'.*.sources.*' => ['required', 'url:http,https', 'max:2400'],
            self::EDUCATION_PROPOSALS.'.*.assumptions' => ['required', 'array', 'min:1', 'max:64'],
            self::EDUCATION_PROPOSALS.'.*.assumptions.*' => ['required', 'string', 'max:4000'],
        ])->validate();
        $seen = [];
        foreach ($content[self::EDUCATION_PROPOSALS] as $proposal) {
            $key = $proposal['pathway']."\0".$proposal['source_namespace']."\0".$proposal['source_key'];
            if (isset($seen[$key])) {
                throw ValidationException::withMessages(['content.'.self::EDUCATION_PROPOSALS => 'An exact source identity can have only one proposed relationship per pathway.']);
            }
            $seen[$key] = true;
        }
    }

    /** @param array<string,mixed> $profiles */
    private static function validateSyntheticContext(mixed $context, array $profiles, bool $proposal = false): void
    {
        if (! is_array($context) || array_diff(array_keys($context), ['definition', 'profiles']) !== []
            || array_diff(['definition', 'profiles'], array_keys($context)) !== []
            || $context['definition'] !== ($proposal ? CmiDefinition::IDENTITY : self::SYNTHETIC_CONTEXT_DEFINITION)
            || ! is_array($context['profiles'])) {
            throw ValidationException::withMessages(['content.synthetic_context' => 'The synthetic context must use the supported exact schema.']);
        }

        foreach ($context['profiles'] as $identity => $selection) {
            $identity = (string) $identity;
            if (! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $identity)
                || ! array_key_exists($identity, $profiles)) {
                throw ValidationException::withMessages(["content.synthetic_context.profiles.$identity" => 'A selected synthetic profile must exist in the draft.']);
            }
            if (! is_array($selection) || array_diff(array_keys($selection), ['pathway', 'category']) !== []
                || array_diff(['pathway', 'category'], array_keys($selection)) !== []
                || ! in_array($selection['pathway'] ?? null, ['new', 'transferee', 'als', 'unknown'], true)
                || (($selection['pathway'] ?? null) === 'als' && $selection['category'] !== null)
                || (($selection['pathway'] ?? null) === 'unknown' && $selection['category'] !== null)
                || (in_array($selection['pathway'] ?? null, ['new', 'transferee'], true)
                    && $selection['category'] !== null
                    && ! in_array($selection['category'], self::CATEGORIES, true))) {
                throw ValidationException::withMessages(["content.synthetic_context.profiles.$identity" => 'The selected synthetic education context is invalid.']);
            }
        }
    }

    private static function validateProfiles(mixed $profiles, bool $allowGeneration): void
    {
        if (! is_array($profiles)) {
            throw ValidationException::withMessages(['content.profiles' => 'Profiles must be an object map.']);
        }
        foreach ($profiles as $identity => $profile) {
            $identity = (string) $identity;
            if (! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $identity)) {
                throw ValidationException::withMessages(['content.profiles' => 'Each profile key must be a canonical lowercase UUID.']);
            }
            if (! is_array($profile)) {
                throw ValidationException::withMessages(["content.profiles.$identity" => 'Each profile must be an object.']);
            }
            foreach (array_keys($profile) as $key) {
                if (! in_array($key, $allowGeneration ? ['name', 'values', 'target_y', 'generation'] : ['name', 'values', 'target_y'], true)) {
                    throw ValidationException::withMessages(["content.profiles.$identity.$key" => 'This profile field is not supported.']);
                }
            }
            if (! array_key_exists('values', $profile) || ! is_array($profile['values'])) {
                throw ValidationException::withMessages(["content.profiles.$identity.values" => 'Exactly seven numeric profile values are required.']);
            }
            self::validateVector($profile['values'], "content.profiles.$identity.values");
            if (array_key_exists('name', $profile) && $profile['name'] !== null
                && (! is_string($profile['name']) || $profile['name'] !== trim($profile['name']) || mb_strlen($profile['name']) > 255)) {
                throw ValidationException::withMessages(["content.profiles.$identity.name" => 'A profile name must be null or a trimmed string of at most 255 characters.']);
            }
            if (array_key_exists('target_y', $profile) && $profile['target_y'] !== null
                && ((! is_int($profile['target_y']) && ! is_float($profile['target_y'])) || ! is_finite((float) $profile['target_y']))) {
                throw ValidationException::withMessages(["content.profiles.$identity.target_y" => 'The draft target must be null or a finite JSON number.']);
            }
            if (array_key_exists('generation', $profile)) {
                if (! $allowGeneration) {
                    throw ValidationException::withMessages(["content.profiles.$identity.generation" => 'Generated provenance requires successor-json-v4.']);
                }
                self::validateGeneration($profile['generation'], "content.profiles.$identity.generation");
            }
        }
    }

    private static function validateVector(mixed $values, string $path): void
    {
        if (! is_array($values)) {
            throw ValidationException::withMessages([$path => 'Exactly seven numeric profile values are required.']);
        }
        $actual = array_keys($values);
        $expected = self::METRICS;
        sort($actual);
        sort($expected);
        if ($actual !== $expected) {
            throw ValidationException::withMessages([$path => 'Exactly seven numeric profile values are required.']);
        }
        foreach (self::METRICS as $metric) {
            $value = $values[$metric];
            if ((! is_int($value) && ! is_float($value)) || ! is_finite((float) $value)) {
                throw ValidationException::withMessages(["$path.$metric" => 'Profile values must be finite JSON numbers.']);
            }
        }
    }

    private static function validateGeneration(mixed $generation, string $path): void
    {
        $expected = ['generator_identity', 'candidate_id', 'source_revision_identity', 'source_content_sha256', 'pattern', 'anchor', 'education_scenario', 'original_name', 'original_values', 'proposed_y', 'issues'];
        if (! is_array($generation) || array_diff(array_keys($generation), $expected) !== [] || array_diff($expected, array_keys($generation)) !== []) {
            throw ValidationException::withMessages([$path => 'Generated provenance is incomplete or contains unsupported fields.']);
        }
        if (($generation['generator_identity'] ?? null) !== self::GENERATOR_IDENTITY
            || ! is_string($generation['candidate_id']) || ! preg_match('/\A[0-9a-f]{64}\z/D', $generation['candidate_id'])
            || ! is_string($generation['source_revision_identity']) || ! preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\z/D', $generation['source_revision_identity'])
            || ! is_string($generation['source_content_sha256']) || ! preg_match('/\A[0-9a-f]{64}\z/D', $generation['source_content_sha256'])
            || ! is_array($generation['pattern']) || ! in_array($generation['anchor'], ['lower', 'midpoint', 'upper'], true)
            || ! is_string($generation['original_name']) || trim($generation['original_name']) !== $generation['original_name'] || mb_strlen($generation['original_name']) > 255
            || ! is_array($generation['issues']) || ! array_is_list($generation['issues'])) {
            throw ValidationException::withMessages([$path => 'Generated provenance fields are invalid.']);
        }
        $patternKeys = array_keys($generation['pattern']);
        $metricKeys = self::METRICS;
        sort($patternKeys);
        sort($metricKeys);
        if ($patternKeys !== $metricKeys) {
            throw ValidationException::withMessages(["$path.pattern" => 'A generated pattern must contain all seven metrics.']);
        }
        foreach ($generation['pattern'] as $category) {
            if (! in_array($category, ['not', 'less', 'good', 'highly'], true)) {
                throw ValidationException::withMessages(["$path.pattern" => 'The generated pattern category is invalid.']);
            }
        }
        $scenario = $generation['education_scenario'];
        if (! is_array($scenario) || array_diff(array_keys($scenario), ['kind', 'pathway', 'category']) !== []
            || array_diff(['kind', 'pathway', 'category'], array_keys($scenario)) !== []
            || ! in_array($scenario['kind'] ?? null, ['synthetic', 'unknown', 'als'], true)
            || ! in_array($scenario['pathway'] ?? null, ['new', 'transferee', 'als', 'unknown'], true)
            || (($scenario['kind'] ?? null) === 'synthetic'
                && (! in_array($scenario['pathway'], ['new', 'transferee'], true) || ! in_array($scenario['category'], ['not', 'less', 'good', 'highly'], true)))
            || (($scenario['kind'] ?? null) === 'als' && ($scenario['pathway'] !== 'als' || $scenario['category'] !== null))
            || (($scenario['kind'] ?? null) === 'unknown'
                && (! in_array($scenario['pathway'], ['new', 'transferee', 'unknown'], true) || $scenario['category'] !== null))) {
            throw ValidationException::withMessages(["$path.education_scenario" => 'The generated education scenario is invalid.']);
        }
        self::validateVector($generation['original_values'], "$path.original_values");
        if ($generation['proposed_y'] !== null
            && ((! is_int($generation['proposed_y']) && ! is_float($generation['proposed_y']))
                || ! is_finite((float) $generation['proposed_y'])
                || $generation['proposed_y'] < 0 || $generation['proposed_y'] > 1)) {
            throw ValidationException::withMessages(["$path.proposed_y" => 'A proposed target must be null or a finite value in [0,1].']);
        }
        foreach ($generation['issues'] as $issue) {
            if (! is_string($issue) || $issue === '') {
                throw ValidationException::withMessages(["$path.issues" => 'Generated issues must be nonempty strings.']);
            }
        }
    }

    private static function validateUnreviewedIdentities(mixed $identities): void
    {
        if (! is_array($identities) || ! array_is_list($identities)) {
            throw ValidationException::withMessages(['content.'.self::UNREVIEWED_IDENTITIES => 'Unreviewed identities must be a list.']);
        }
        $seen = [];
        foreach ($identities as $index => $identity) {
            $path = 'content.'.self::UNREVIEWED_IDENTITIES.'.'.$index;
            if (! is_array($identity) || array_diff(array_keys($identity), ['pathway', 'source_entry_id', 'source_entry_version', 'snapshot']) !== []
                || ! in_array($identity['pathway'] ?? null, ['strands', 'previous_courses'], true)
                || ! is_int($identity['source_entry_id'] ?? null) || $identity['source_entry_id'] < 1
                || ! is_int($identity['source_entry_version'] ?? null) || $identity['source_entry_version'] < 1 || ! is_array($identity['snapshot'] ?? null)) {
                throw ValidationException::withMessages([$path => 'The captured catalog identity is invalid.']);
            }
            $identityKey = $identity['pathway'].':'.$identity['source_entry_id'];
            if (isset($seen[$identityKey])) {
                throw ValidationException::withMessages([$path => 'A source identity may appear only once in the unreviewed pool.']);
            }
            $seen[$identityKey] = true;
            $snapshot = $identity['snapshot'];
            if (array_diff(array_keys($snapshot), ['institution_id', 'entry_id', 'category', 'version', 'label', 'acronym', 'demo_label', 'classification', 'aliases', 'crosswalk']) !== []
                || ! is_int($snapshot['institution_id'] ?? null) || $snapshot['institution_id'] < 1
                || ($snapshot['entry_id'] ?? null) !== $identity['source_entry_id'] || ($snapshot['category'] ?? null) !== $identity['pathway']
                || ($snapshot['version'] ?? null) !== $identity['source_entry_version'] || ! is_string($snapshot['label'] ?? null)
                || (array_key_exists('demo_label', $snapshot) && (
                    ! is_string($snapshot['demo_label'])
                    || trim($snapshot['demo_label']) === ''
                    || mb_strlen($snapshot['demo_label']) > 255
                    || (is_string($snapshot['acronym'] ?? null) && trim($snapshot['acronym']) !== '')
                ))
                || ! is_array($snapshot['aliases'] ?? null) || (($snapshot['crosswalk'] ?? null) !== null && ! is_array($snapshot['crosswalk']))) {
                throw ValidationException::withMessages([$path.'.snapshot' => 'The immutable catalog source snapshot is invalid.']);
            }
            $crosswalk = $snapshot['crosswalk'] ?? null;
            if ($crosswalk !== null && (array_diff(array_keys($crosswalk), ['source_namespace', 'source_key', 'source_url', 'source_as_of', 'source_version', 'source_category', 'source_classification', 'source_status']) !== []
                || ! is_string($crosswalk['source_namespace'] ?? null) || ! is_string($crosswalk['source_key'] ?? null))) {
                throw ValidationException::withMessages([$path.'.snapshot.crosswalk' => 'The source crosswalk snapshot is invalid.']);
            }
        }
    }

    private static function requireFiniteOrNull(mixed $value, string $attribute): void
    {
        if ($value !== null && (! is_numeric($value) || ! is_finite((float) $value))) {
            throw ValidationException::withMessages([$attribute => 'This field must be a finite number or unset.']);
        }
    }

    /** @return array<string,array<int,string>> */
    public static function rules(): array
    {
        $rules = [
            'content.categories' => ['sometimes', 'array:'.implode(',', self::CATEGORIES)],
            'content.weights' => ['sometimes', 'array:'.implode(',', self::WEIGHTS)],
            'content.'.self::UNREVIEWED_IDENTITIES => ['sometimes', 'array'],
            'content.'.self::PROFILES => ['sometimes', 'array'],
            'content.'.self::SYNTHETIC_GENERATION => ['sometimes', 'in:'.self::GENERATOR_IDENTITY],
        ];
        foreach (self::WEIGHTS as $weight) {
            $rules['content.weights.'.$weight] = ['sometimes', 'nullable', 'numeric'];
        }
        foreach (self::CATEGORIES as $category) {
            $rules['content.categories.'.$category] = ['sometimes', 'array:'.implode(',', self::METRICS)];
            foreach (self::METRICS as $metric) {
                $cell = 'content.categories.'.$category.'.'.$metric;
                $rules[$cell] = ['sometimes', 'array:from,to'];
                $rules[$cell.'.from'] = ['sometimes', 'nullable', 'numeric'];
                $rules[$cell.'.to'] = ['sometimes', 'nullable', 'numeric'];
            }
        }

        return $rules;
    }
}
