export const EDUCATION_CATALOG_IMPORT_LIMITS = {
    maxBytes: 1_048_576,
    maxRows: 1_000,
    maxFieldCharacters: 2_000,
    maxNameCharacters: 255,
    maxAliasCharacters: 255,
    maxAcronymCharacters: 32,
    maxAliases: 50,
} as const;

export type EducationCatalogCategory =
    'schools' | 'strands' | 'previous_courses';
export type EducationCatalogImportFormat = 'json' | 'csv';

export interface EducationCatalogImportRow {
    id: string | null;
    expected_version: number | null;
    name: string;
    acronym?: string | null;
    aliases: string[];
    address: string | null;
    legacy: boolean | null;
    qualification_level?: string | null;
    discipline_code?: string | null;
    discipline_name?: string | null;
}

export interface EducationCatalogImportPreviewRow {
    rowNumber: number;
    value: EducationCatalogImportRow | null;
    errors: string[];
    requestedActive: boolean | null;
}

export interface EducationCatalogImportResult {
    category: EducationCatalogCategory;
    rows: EducationCatalogImportPreviewRow[];
    errors: string[];
}

const fields = [
    'id',
    'expected_version',
    'name',
    'acronym',
    'aliases',
    'address',
    'legacy',
    'active',
    'qualification_level',
    'discipline_code',
    'discipline_name',
] as const;
type ImportField = (typeof fields)[number];
const fieldSet: Record<string, true> = Object.fromEntries(
    fields.map((field) => [field, true] as const),
);
const categories: Record<EducationCatalogCategory, true> = {
    schools: true,
    strands: true,
    previous_courses: true,
};
const categoryFields: Record<
    EducationCatalogCategory,
    Partial<Record<ImportField, true>>
> = {
    schools: {
        id: true,
        expected_version: true,
        name: true,
        aliases: true,
        address: true,
        legacy: true,
        active: true,
    },
    strands: {
        id: true,
        expected_version: true,
        name: true,
        acronym: true,
        aliases: true,
        legacy: true,
        active: true,
    },
    previous_courses: {
        id: true,
        expected_version: true,
        name: true,
        acronym: true,
        aliases: true,
        legacy: true,
        active: true,
        qualification_level: true,
        discipline_code: true,
        discipline_name: true,
    },
};

/** Parse and validate an import preview only. This function performs no catalog writes or lifecycle changes. */
export function parseEducationCatalogImport(
    source: string,
    category: EducationCatalogCategory,
    format: EducationCatalogImportFormat,
): EducationCatalogImportResult {
    const result: EducationCatalogImportResult = {
        category,
        rows: [],
        errors: [],
    };

    if (categories[category] !== true) {
        result.errors.push('Unknown catalog category.');
        return result;
    }
    if (
        typeof source !== 'string' ||
        new TextEncoder().encode(source).byteLength >
            EDUCATION_CATALOG_IMPORT_LIMITS.maxBytes
    ) {
        result.errors.push('Import exceeds the 1 MiB file limit.');
        return result;
    }
    if (format !== 'json' && format !== 'csv') {
        result.errors.push('Unsupported import format.');
        return result;
    }

    if (format === 'json') {
        parseJson(source, category, result);
    } else {
        parseCsv(source, category, result);
    }

    return result;
}

function parseJson(
    source: string,
    category: EducationCatalogCategory,
    result: EducationCatalogImportResult,
): void {
    let parsed: unknown;
    try {
        parsed = JSON.parse(source);
    } catch {
        result.errors.push('Invalid JSON.');
        return;
    }

    if (
        !isRecord(parsed) ||
        !hasOnlyKeys(parsed, ['version', 'category', 'rows'])
    ) {
        result.errors.push(
            'JSON must contain only version, category, and rows.',
        );
        return;
    }
    if (
        parsed.version !== 1 ||
        parsed.category !== category ||
        !Array.isArray(parsed.rows)
    ) {
        result.errors.push('JSON version, category, or rows are invalid.');
        return;
    }
    if (parsed.rows.length > EDUCATION_CATALOG_IMPORT_LIMITS.maxRows) {
        result.errors.push('Import exceeds the 1,000 row limit.');
        return;
    }

    parsed.rows.forEach((row, index) => {
        result.rows.push(validateRow(row, index + 1, category));
    });
}

function parseCsv(
    source: string,
    category: EducationCatalogCategory,
    result: EducationCatalogImportResult,
): void {
    const parsed = readCsvRecords(source);
    if (parsed.error) {
        result.errors.push(parsed.error);
        return;
    }
    if (parsed.records.length === 0) {
        result.errors.push('CSV must include a header row.');
        return;
    }

    const [header, ...records] = parsed.records;
    if (
        header.length === 0 ||
        new Set(header).size !== header.length ||
        header.some((field) => fieldSet[field] !== true)
    ) {
        result.errors.push(
            `CSV header must contain supported fields exactly once: ${fields.join(', ')}.`,
        );
        return;
    }
    if (records.length > EDUCATION_CATALOG_IMPORT_LIMITS.maxRows) {
        result.errors.push('Import exceeds the 1,000 row limit.');
        return;
    }

    records.forEach((record, index) => {
        if (record.length !== header.length) {
            result.rows.push({
                rowNumber: index + 2,
                value: null,
                errors: [
                    `Expected ${header.length} columns but found ${record.length}.`,
                ],
                requestedActive: null,
            });
            return;
        }
        const row: Record<string, unknown> = {};
        header.forEach((field, column) => {
            const value =
                field === 'aliases'
                    ? splitAliases(record[column])
                    : parseCsvScalar(field as ImportField, record[column]);
            if (
                categoryFields[category][field as ImportField] === true ||
                value !== null
            ) {
                row[field] = value;
            }
        });
        result.rows.push(validateRow(row, index + 2, category));
    });
}

function validateRow(
    input: unknown,
    rowNumber: number,
    category: EducationCatalogCategory,
): EducationCatalogImportPreviewRow {
    const errors: string[] = [];
    if (!isRecord(input)) {
        return {
            rowNumber,
            value: null,
            errors: ['Row must be an object.'],
            requestedActive: null,
        };
    }
    for (const key of Object.keys(input)) {
        if (fieldSet[key] !== true) {
            errors.push(`Unknown field “${key}”.`);
        }
    }

    const id =
        input.id === undefined || input.id === null || input.id === ''
            ? null
            : boundedStringField(
                  input.id,
                  'id',
                  errors,
                  false,
                  EDUCATION_CATALOG_IMPORT_LIMITS.maxFieldCharacters,
              );
    const expectedVersion =
        input.expected_version === undefined ||
        input.expected_version === null ||
        input.expected_version === ''
            ? null
            : positiveInteger(
                  input.expected_version,
                  'expected_version',
                  errors,
              );
    const name =
        boundedStringField(
            input.name,
            'name',
            errors,
            true,
            EDUCATION_CATALOG_IMPORT_LIMITS.maxNameCharacters,
        ) ?? '';
    const acronym = nullableBoundedStringField(
        input.acronym,
        'acronym',
        errors,
        EDUCATION_CATALOG_IMPORT_LIMITS.maxAcronymCharacters,
    );
    const address = nullableBoundedStringField(
        input.address,
        'address',
        errors,
        500,
    );
    const aliases = parseAliases(input.aliases, errors);
    const legacy = nullableBoolean(input.legacy, 'legacy', errors);
    const requestedActive = nullableBoolean(input.active, 'active', errors);
    const qualificationLevel = nullableBoundedStringField(
        input.qualification_level,
        'qualification_level',
        errors,
        24,
    );
    const disciplineCode = nullableBoundedStringField(
        input.discipline_code,
        'discipline_code',
        errors,
        64,
    );
    const disciplineName = nullableBoundedStringField(
        input.discipline_name,
        'discipline_name',
        errors,
        255,
    );
    if (category !== 'strands' && legacy !== null)
        errors.push('legacy is supported only for strands.');
    if (id === null && expectedVersion !== null)
        errors.push('expected_version requires a known id.');
    else if (id !== null && expectedVersion === null)
        errors.push('expected_version is required when id is present.');
    if (
        category === 'strands' &&
        (input.acronym === undefined ||
            input.acronym === null ||
            input.acronym === '' ||
            (typeof input.acronym === 'string' && input.acronym.trim() === ''))
    ) {
        errors.push('acronym is required for strands.');
    } else if (
        category === 'schools' &&
        Object.prototype.hasOwnProperty.call(input, 'acronym') &&
        acronym !== null
    ) {
        errors.push(
            'acronym is supported only for strands and previous courses.',
        );
    }
    if (
        category !== 'schools' &&
        Object.prototype.hasOwnProperty.call(input, 'address') &&
        input.address !== null &&
        input.address !== ''
    ) {
        errors.push('address is supported only for schools.');
    }
    if (
        category !== 'previous_courses' &&
        ['qualification_level', 'discipline_code', 'discipline_name'].some(
            (field) => Object.prototype.hasOwnProperty.call(input, field),
        )
    ) {
        errors.push(
            'Classification metadata is supported only for previous courses.',
        );
    }
    if (category === 'previous_courses') {
        if (
            Object.prototype.hasOwnProperty.call(input, 'discipline_code') !==
            Object.prototype.hasOwnProperty.call(input, 'discipline_name')
        ) {
            errors.push(
                'A classification correction must include both discipline code and name.',
            );
        }
        if (
            qualificationLevel !== null &&
            ![
                'bachelor',
                'associate',
                'diploma',
                'postgraduate',
                'other',
            ].includes(qualificationLevel)
        ) {
            errors.push(
                'qualification_level must be bachelor, associate, diploma, postgraduate, or other.',
            );
        }
        if ((disciplineCode === null) !== (disciplineName === null)) {
            errors.push(
                'discipline_code and discipline_name must both be supplied or both be empty.',
            );
        }
    }

    return {
        rowNumber,
        value: {
            id,
            expected_version: expectedVersion,
            name,
            aliases,
            address,
            legacy,
            ...(Object.prototype.hasOwnProperty.call(input, 'acronym')
                ? { acronym }
                : {}),
            ...(Object.prototype.hasOwnProperty.call(
                input,
                'qualification_level',
            )
                ? { qualification_level: qualificationLevel }
                : {}),
            ...(Object.prototype.hasOwnProperty.call(input, 'discipline_code')
                ? { discipline_code: disciplineCode }
                : {}),
            ...(Object.prototype.hasOwnProperty.call(input, 'discipline_name')
                ? { discipline_name: disciplineName }
                : {}),
        },
        errors,
        requestedActive,
    };
}

function parseAliases(value: unknown, errors: string[]): string[] {
    if (value === undefined || value === null || value === '') {
        return [];
    }
    let aliases: unknown = value;
    if (typeof value === 'string') {
        try {
            aliases = JSON.parse(value);
        } catch {
            aliases = value.split('|');
        }
    }
    if (
        !Array.isArray(aliases) ||
        aliases.length > EDUCATION_CATALOG_IMPORT_LIMITS.maxAliases
    ) {
        errors.push('aliases must be an array of at most 50 strings.');
        return [];
    }
    return aliases.map(
        (alias, index) =>
            boundedStringField(
                alias,
                `aliases[${index}]`,
                errors,
                true,
                EDUCATION_CATALOG_IMPORT_LIMITS.maxAliasCharacters,
            ) ?? '',
    );
}

function splitAliases(value: string): string[] {
    return value.trim() === '' ? [] : value.split('|');
}

function parseCsvScalar(field: ImportField, value: string): unknown {
    const text = value.trim();
    if (text === '') {
        return null;
    }
    if (field === 'aliases') {
        return splitAliases(value);
    }
    if (field === 'expected_version') {
        return /^\d+$/.test(text) ? Number(text) : text;
    }
    if (field === 'legacy' || field === 'active') {
        if (text.toLowerCase() === 'true' || text.toLowerCase() === 'false') {
            return text.toLowerCase() === 'true';
        }
        return text;
    }
    return value;
}

function readCsvRecords(source: string): {
    records: string[][];
    error: string | null;
} {
    const records: string[][] = [];
    let record: string[] = [];
    let field = '';
    let inQuotes = false;
    let quoteClosed = false;

    for (let index = 0; index < source.length; index += 1) {
        const character = source[index];
        if (inQuotes) {
            if (character === '"') {
                if (source[index + 1] === '"') {
                    field += '"';
                    index += 1;
                } else {
                    inQuotes = false;
                    quoteClosed = true;
                }
            } else {
                field += character;
            }
        } else if (
            quoteClosed &&
            character !== ',' &&
            character !== '\r' &&
            character !== '\n'
        ) {
            return {
                records,
                error: 'Malformed CSV: unexpected content after a quoted field.',
            };
        } else if (character === '"') {
            if (field.length !== 0) {
                return {
                    records,
                    error: 'Malformed CSV: quote inside an unquoted field.',
                };
            }
            inQuotes = true;
            quoteClosed = false;
        } else if (character === ',') {
            record.push(field);
            field = '';
            quoteClosed = false;
        } else if (character === '\n' || character === '\r') {
            if (character === '\r' && source[index + 1] === '\n') {
                index += 1;
            }
            record.push(field);
            records.push(record);
            record = [];
            field = '';
            quoteClosed = false;
            if (records.length > EDUCATION_CATALOG_IMPORT_LIMITS.maxRows + 1) {
                return {
                    records: [],
                    error: 'Import exceeds the 1,000 row limit.',
                };
            }
        } else {
            field += character;
            quoteClosed = false;
        }
        if (field.length > EDUCATION_CATALOG_IMPORT_LIMITS.maxFieldCharacters) {
            return {
                records: [],
                error: 'A CSV field exceeds the 2,000 character limit.',
            };
        }
    }
    if (inQuotes) {
        return { records, error: 'Malformed CSV: quoted field is not closed.' };
    }
    if (field.length > 0 || record.length > 0 || quoteClosed) {
        record.push(field);
        records.push(record);
    }
    if (records.length > EDUCATION_CATALOG_IMPORT_LIMITS.maxRows + 1) {
        return { records: [], error: 'Import exceeds the 1,000 row limit.' };
    }
    return { records, error: null };
}

function boundedStringField(
    value: unknown,
    label: string,
    errors: string[],
    required: boolean,
    maxCharacters: number,
): string | null {
    if (value === undefined || value === null || value === '') {
        if (required) {
            errors.push(`${label} is required.`);
        }
        return null;
    }
    if (typeof value !== 'string') {
        errors.push(`${label} must be a string.`);
        return null;
    }
    const trimmed = value.trim();
    if (required && trimmed === '') {
        errors.push(`${label} is required.`);
        return '';
    }
    if (trimmed.length > maxCharacters) {
        errors.push(`${label} exceeds the ${maxCharacters} character limit.`);
        return null;
    }
    return trimmed;
}

function nullableBoundedStringField(
    value: unknown,
    label: string,
    errors: string[],
    maxCharacters: number,
): string | null {
    return value === undefined || value === null || value === ''
        ? null
        : boundedStringField(value, label, errors, false, maxCharacters);
}

function positiveInteger(
    value: unknown,
    label: string,
    errors: string[],
): number | null {
    if (
        typeof value !== 'number' ||
        !Number.isSafeInteger(value) ||
        value < 1
    ) {
        errors.push(`${label} must be a positive safe integer.`);
        return null;
    }
    return value;
}

function nullableBoolean(
    value: unknown,
    label: string,
    errors: string[],
): boolean | null {
    if (value === undefined || value === null || value === '') {
        return null;
    }
    if (typeof value !== 'boolean') {
        errors.push(`${label} must be a boolean.`);
        return null;
    }
    return value;
}

function isRecord(value: unknown): value is Record<string, unknown> {
    return typeof value === 'object' && value !== null && !Array.isArray(value);
}

function hasOnlyKeys(
    record: Record<string, unknown>,
    allowed: readonly string[],
): boolean {
    return Object.keys(record).every((key) => allowed.includes(key));
}
