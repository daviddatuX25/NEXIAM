export type XiamSessionCollectionRow = {
    id: number;
    code: string;
    status: string;
    starts_at: string | null;
    actions: Array<'view_facts' | 'ask'>;
};

export type XiamSessionCollection = {
    version: 1;
    kind: 'exam_sessions';
    id: string;
    run_id: string;
    source: 'exams.sessions.list@1';
    scope: 'current_institution';
    sample_limit: 5;
    returned_count: number;
    rows: XiamSessionCollectionRow[];
};

export type XiamOpeningHelp = {
    version: 1;
    starters: Array<{ id: string; label: string; prompt: string }>;
};

function record(value: unknown): value is Record<string, unknown> {
    return value !== null && typeof value === 'object' && !Array.isArray(value);
}

function exactKeys(value: Record<string, unknown>, keys: string[]): boolean {
    return (
        Object.keys(value).length === keys.length &&
        keys.every((key) => Object.hasOwn(value, key))
    );
}

export function decodeXiamSessionCollection(
    value: unknown,
): XiamSessionCollection | null {
    if (
        !record(value) ||
        !exactKeys(value, [
            'version',
            'kind',
            'id',
            'run_id',
            'source',
            'scope',
            'sample_limit',
            'returned_count',
            'rows',
        ]) ||
        value.version !== 1 ||
        value.kind !== 'exam_sessions' ||
        typeof value.id !== 'string' ||
        value.id.length === 0 ||
        value.id.length > 180 ||
        typeof value.run_id !== 'string' ||
        value.run_id.length === 0 ||
        value.run_id.length > 80 ||
        value.source !== 'exams.sessions.list@1' ||
        value.scope !== 'current_institution' ||
        value.sample_limit !== 5 ||
        !Array.isArray(value.rows) ||
        value.rows.length > 5 ||
        value.returned_count !== value.rows.length
    )
        return null;

    const ids = new Set<number>();
    for (const row of value.rows) {
        if (
            !record(row) ||
            !exactKeys(row, ['id', 'code', 'status', 'starts_at', 'actions']) ||
            !Number.isSafeInteger(row.id) ||
            Number(row.id) <= 0 ||
            ids.has(Number(row.id)) ||
            typeof row.code !== 'string' ||
            row.code.length === 0 ||
            row.code.length > 160 ||
            ![
                'draft',
                'published',
                'in_progress',
                'completed',
                'cancelled',
            ].includes(String(row.status)) ||
            !(
                row.starts_at === null ||
                (typeof row.starts_at === 'string' &&
                    /^\d{4}-\d{2}-\d{2}T.*(?:Z|[+-]\d{2}:\d{2})$/.test(
                        row.starts_at,
                    ) &&
                    Number.isFinite(Date.parse(row.starts_at)))
            ) ||
            !Array.isArray(row.actions) ||
            row.actions.length > 2 ||
            new Set(row.actions).size !== row.actions.length ||
            row.actions.some(
                (action) => action !== 'view_facts' && action !== 'ask',
            )
        )
            return null;
        ids.add(Number(row.id));
    }
    return value as XiamSessionCollection;
}

export function decodeXiamOpeningHelp(value: unknown): XiamOpeningHelp | null {
    if (
        !record(value) ||
        !exactKeys(value, ['version', 'starters']) ||
        value.version !== 1 ||
        !Array.isArray(value.starters) ||
        value.starters.length > 3
    )
        return null;
    const ids = new Set<string>();
    for (const starter of value.starters) {
        if (
            !record(starter) ||
            !exactKeys(starter, ['id', 'label', 'prompt']) ||
            typeof starter.id !== 'string' ||
            !starter.id ||
            ids.has(starter.id) ||
            typeof starter.label !== 'string' ||
            !starter.label ||
            starter.label.length > 120 ||
            typeof starter.prompt !== 'string' ||
            !starter.prompt ||
            starter.prompt.length > 400
        )
            return null;
        ids.add(starter.id);
    }
    return value as XiamOpeningHelp;
}
