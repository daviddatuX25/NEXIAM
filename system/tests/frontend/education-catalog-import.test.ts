import { describe, expect, it } from 'vitest';
import {
    EDUCATION_CATALOG_IMPORT_LIMITS,
    parseEducationCatalogImport,
} from '../../resources/js/lib/education-catalog-import';

describe('education catalog import preview parsing', () => {
    it('does not offer ordinary import rows that claim protected source provenance', () => {
        const preview = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'previous_courses',
                rows: [
                    {
                        name: 'Bachelor of Computing',
                        aliases: [],
                        qualification_level: 'bachelor',
                        classification_provenance: {
                            publisher: 'Unvalidated claim',
                        },
                    },
                ],
            }),
            'previous_courses',
            'json',
        );
        expect(
            preview.rows[0].errors.some((error) =>
                error.includes('classification_provenance'),
            ),
        ).toBe(true);
        expect(
            Object.hasOwn(preview.rows[0].value!, 'classification_provenance'),
        ).toBe(false);
    });

    it('preserves the difference between omitted classification and an explicit request to clear it', () => {
        const preview = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'previous_courses',
                rows: [
                    {
                        id: '4',
                        expected_version: 2,
                        name: 'Existing degree',
                        aliases: [],
                    },
                    {
                        id: '5',
                        expected_version: 2,
                        name: 'Explicitly unclassified degree',
                        aliases: [],
                        acronym: null,
                        qualification_level: null,
                        discipline_code: null,
                        discipline_name: null,
                    },
                ],
            }),
            'previous_courses',
            'json',
        );
        for (const field of [
            'acronym',
            'qualification_level',
            'discipline_code',
            'discipline_name',
        ] as const) {
            expect(Object.hasOwn(preview.rows[0].value!, field)).toBe(false);
            expect(Object.hasOwn(preview.rows[1].value!, field)).toBe(true);
            expect(preview.rows[1].value![field]).toBeNull();
        }
    });

    it('parses quoted CSV fields, escaped quotes, and embedded newlines without applying requested status', () => {
        const source = [
            'id,expected_version,name,acronym,aliases,address,legacy,active',
            ',,"North, Valley ""Regional"" High School",,"NVHS|North Valley",,,"true"',
            ',,"Second line\nSchool",,,"Main Street, Suite 2",,false',
        ].join('\r\n');

        const parsed = parseEducationCatalogImport(source, 'schools', 'csv');

        expect(parsed.errors).toEqual([]);
        expect(parsed.rows).toHaveLength(2);
        expect(parsed.rows[0]).toMatchObject({
            rowNumber: 2,
            value: {
                id: null,
                expected_version: null,
                name: 'North, Valley "Regional" High School',
                aliases: ['NVHS', 'North Valley'],
                address: null,
                legacy: null,
            },
            requestedActive: true,
            errors: [],
        });
        expect(parsed.rows[1]).toMatchObject({
            rowNumber: 3,
            value: {
                name: 'Second line\nSchool',
                address: 'Main Street, Suite 2',
                legacy: null,
            },
            errors: [],
        });
        expect(parsed.rows[0].value).not.toHaveProperty('active');
    });

    it('rejects malformed CSV and oversized JSON before producing a preview', () => {
        const header =
            'id,expected_version,name,acronym,aliases,address,legacy,active\n';
        expect(
            parseEducationCatalogImport(
                `${header}id,2,"not closed`,
                'schools',
                'csv',
            ),
        ).toMatchObject({
            rows: [],
            errors: ['Malformed CSV: quoted field is not closed.'],
        });
        expect(
            parseEducationCatalogImport(
                'x'.repeat(EDUCATION_CATALOG_IMPORT_LIMITS.maxBytes + 1),
                'schools',
                'json',
            ),
        ).toMatchObject({
            rows: [],
            errors: ['Import exceeds the 1 MiB file limit.'],
        });
    });

    it('retains per-row validation errors and rejects unknown fields without guessing identity', () => {
        const parsed = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'schools',
                rows: [
                    {
                        id: 'school-known',
                        expected_version: 3,
                        name: 'North Valley High School',
                        aliases: ['NVHS'],
                    },
                    {
                        id: 'unknown-id',
                        expected_version: 2,
                        name: '',
                        label: 'do not map this into name',
                    },
                ],
            }),
            'schools',
            'json',
        );

        expect(parsed.errors).toEqual([]);
        expect(parsed.rows).toHaveLength(2);
        expect(parsed.rows[0]).toMatchObject({
            value: {
                id: 'school-known',
                expected_version: 3,
                name: 'North Valley High School',
            },
            errors: [],
        });
        expect(parsed.rows[1].rowNumber).toBe(2);
        expect(parsed.rows[1].value?.id).toBe('unknown-id');
        expect(parsed.rows[1].errors).toEqual(
            expect.arrayContaining([
                'Unknown field “label”.',
                'name is required.',
            ]),
        );
    });

    it('keeps distinct same-label entries and validates category-specific fields independently', () => {
        const parsed = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'strands',
                rows: [
                    {
                        name: 'General Academic Strand',
                        acronym: 'GAS',
                        aliases: ['General Studies'],
                    },
                    {
                        name: 'General Academic Strand',
                        acronym: 'GAS-ALT',
                        aliases: ['Alternative GAS'],
                    },
                    {
                        name: 'General Academic Strand',
                        acronym: 'GAS-OTHER',
                        address: 'School address is not a strand field',
                    },
                ],
            }),
            'strands',
            'json',
        );

        expect(parsed.rows).toHaveLength(3);
        expect(parsed.rows[0].value?.name).toBe(parsed.rows[1].value?.name);
        expect(parsed.rows[0].value?.acronym).not.toBe(
            parsed.rows[1].value?.acronym,
        );
        expect(parsed.rows[0].errors).toEqual([]);
        expect(parsed.rows[1].errors).toEqual([]);
        expect(parsed.rows[2].errors).toContain(
            'address is supported only for schools.',
        );
    });

    it('round-trips category-specific CSV template headers and leaves omitted classification unspecified', () => {
        const strand = parseEducationCatalogImport(
            'name,acronym,aliases\nGeneral Academic Strand,GAS,General Studies',
            'strands',
            'csv',
        );
        const course = parseEducationCatalogImport(
            'aliases,name\nComputer Fundamentals,Introduction to Computing',
            'previous_courses',
            'csv',
        );

        expect(strand.errors).toEqual([]);
        expect(strand.rows[0]).toMatchObject({
            value: {
                name: 'General Academic Strand',
                acronym: 'GAS',
                aliases: ['General Studies'],
                legacy: null,
            },
            requestedActive: null,
            errors: [],
        });
        expect(course.errors).toEqual([]);
        expect(course.rows[0]).toMatchObject({
            value: {
                name: 'Introduction to Computing',
                aliases: ['Computer Fundamentals'],
                legacy: null,
            },
            requestedActive: null,
            errors: [],
        });
    });

    it('enforces catalog name, alias, and acronym limits and strand acronym requiredness', () => {
        const parsed = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'strands',
                rows: [
                    { name: 'x'.repeat(256), acronym: 'GAS' },
                    {
                        name: 'Valid strand',
                        acronym: 'GAS',
                        aliases: ['x'.repeat(256)],
                    },
                    { name: 'Valid strand', acronym: 'A'.repeat(33) },
                    { name: 'Missing acronym' },
                ],
            }),
            'strands',
            'json',
        );

        expect(parsed.rows.map((row) => row.errors)).toEqual([
            ['name exceeds the 255 character limit.'],
            ['aliases[0] exceeds the 255 character limit.'],
            ['acronym exceeds the 32 character limit.'],
            ['acronym is required for strands.'],
        ]);
    });

    it('rejects malformed or category-inapplicable category fields while retaining row errors', () => {
        const parsed = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'previous_courses',
                rows: [
                    { name: 'Invalid acronym type', acronym: 42 },
                    { name: 'Invalid address type', address: 42 },
                    { name: 'Valid unaffected row' },
                ],
            }),
            'previous_courses',
            'json',
        );

        expect(parsed.errors).toEqual([]);
        expect(parsed.rows).toHaveLength(3);
        expect(
            parsed.rows[0].errors.some((error) => error.startsWith('acronym ')),
        ).toBe(true);
        expect(
            parsed.rows[1].errors.some((error) => error.startsWith('address ')),
        ).toBe(true);
        expect(parsed.rows[2]).toMatchObject({
            value: { legacy: null },
            errors: [],
        });
    });

    it('rejects non-empty CSV category fields that do not apply to the selected catalog', () => {
        const parsed = parseEducationCatalogImport(
            'name,acronym,address\nGeneral Academic Strand,GAS,not for a strand',
            'strands',
            'csv',
        );

        expect(parsed.errors).toEqual([]);
        expect(parsed.rows).toHaveLength(1);
        expect(parsed.rows[0].errors).toEqual([
            'address is supported only for schools.',
        ]);
    });
    it('rejects unsupported nonempty legacy values and whitespace-only required or alias values', () => {
        const json = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'previous_courses',
                rows: [
                    { name: 'Course', legacy: true },
                    { name: '   ' },
                    { name: 'Course', aliases: ['   '] },
                ],
            }),
            'previous_courses',
            'json',
        );

        expect(json.rows.map((row) => row.errors)).toEqual([
            ['legacy is supported only for strands.'],
            ['name is required.'],
            ['aliases[0] is required.'],
        ]);

        const csv = parseEducationCatalogImport(
            'name,acronym,aliases,address,legacy,active\nCourse,,,,true,\n',
            'previous_courses',
            'csv',
        );
        expect(csv.rows[0].errors).toContain(
            'legacy is supported only for strands.',
        );
        expect(csv.rows[0].value?.legacy).toBe(true);
    });

    it('validates trimmed name, acronym, and alias values while allowing entirely blank CSV columns', () => {
        const parsed = parseEducationCatalogImport(
            'name,acronym,aliases,address,legacy,active\n  STEM  ,  S  ,  Science | Technology  ,,,\n',
            'strands',
            'csv',
        );

        expect(parsed.rows[0]).toMatchObject({
            value: {
                name: 'STEM',
                acronym: 'S',
                aliases: ['Science', 'Technology'],
                address: null,
                legacy: null,
            },
            errors: [],
        });
        const whitespaceAcronym = parseEducationCatalogImport(
            JSON.stringify({
                version: 1,
                category: 'strands',
                rows: [{ name: 'STEM', acronym: '   ' }],
            }),
            'strands',
            'json',
        );
        expect(whitespaceAcronym.rows[0].errors).toContain(
            'acronym is required for strands.',
        );
    });

    it('rejects mismatched category and unknown JSON schema fields', () => {
        expect(
            parseEducationCatalogImport(
                JSON.stringify({ version: 1, category: 'schools', rows: [] }),
                'strands',
                'json',
            ).errors,
        ).toContain('JSON version, category, or rows are invalid.');
        expect(
            parseEducationCatalogImport(
                JSON.stringify({
                    version: 1,
                    category: 'schools',
                    rows: [],
                    replace: true,
                }),
                'schools',
                'json',
            ).errors,
        ).toContain('JSON must contain only version, category, and rows.');
    });
});
