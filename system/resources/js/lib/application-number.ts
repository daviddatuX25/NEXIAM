type ReferenceParts = {
    cycleYear: string;
    sequence: string;
};

export function displayApplicationNumber(
    referenceCode: string | null | undefined,
    cycleYear?: string | number | null,
): string {
    const raw = referenceCode?.trim() ?? '';
    if (raw === '') {
        return '—';
    }

    const normalized = raw.toUpperCase();
    const parts = referenceParts(normalized);
    const explicitCycleYear = cycleYear === null || cycleYear === undefined
        ? null
        : String(cycleYear).trim();

    if (parts !== null) {
        if (
            explicitCycleYear !== null &&
            /^\d{4}$/.test(explicitCycleYear) &&
            explicitCycleYear !== parts.cycleYear
        ) {
            return raw;
        }

        return format(parts.cycleYear, parts.sequence);
    }

    if (explicitCycleYear !== null && /^\d{4}$/.test(explicitCycleYear) && /^\d+$/.test(normalized)) {
        const sequence = normalized.replace(/^0+/, '');
        return sequence === '' ? raw : format(explicitCycleYear, sequence);
    }

    return raw;
}

function referenceParts(referenceCode: string): ReferenceParts | null {
    const icat = /^ICAT-TC(\d{4})-0*([1-9]\d*)$/.exec(referenceCode);
    if (icat) {
        return { cycleYear: icat[1], sequence: icat[2] };
    }

    const canonical = /^AY(\d{2})-0*([1-9]\d*)$/.exec(referenceCode);
    if (canonical) {
        return { cycleYear: `20${canonical[1]}`, sequence: canonical[2] };
    }

    const legacy = /^(?:APP|NOA)-(\d{4})-0*([1-9]\d*)$/.exec(referenceCode);
    if (legacy) {
        return { cycleYear: legacy[1], sequence: legacy[2] };
    }

    const yearAndSequence = /^(\d{2})(\d{5})$/.exec(referenceCode);
    if (yearAndSequence) {
        const sequence = yearAndSequence[2].replace(/^0+/, '');
        return sequence === '' ? null : { cycleYear: `20${yearAndSequence[1]}`, sequence };
    }

    return null;
}

function format(cycleYear: string, sequence: string): string {
    return `ICAT-TC${cycleYear}-${sequence.padStart(4, '0')}`;
}
