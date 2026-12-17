import { describe, expect, it } from 'vitest';
import { displayApplicationNumber } from '../../resources/js/lib/application-number';

describe('displayApplicationNumber', () => {
    it('formats stored and previous ICAT references as the same display number', () => {
        expect(displayApplicationNumber('AY26-00001')).toBe('ICAT-TC2026-0001');
        expect(displayApplicationNumber('APP-2026-00001')).toBe('ICAT-TC2026-0001');
        expect(displayApplicationNumber('NOA-2026-00001')).toBe('ICAT-TC2026-0001');
        expect(displayApplicationNumber('ICAT-TC2026-00001')).toBe('ICAT-TC2026-0001');
    });

    it('uses four digits as a minimum and never truncates larger sequences', () => {
        expect(displayApplicationNumber('AY26-00001')).toBe('ICAT-TC2026-0001');
        expect(displayApplicationNumber('ICAT-TC2026-10000')).toBe('ICAT-TC2026-10000');
    });

    it('formats numeric shorthand only when its cycle year is known', () => {
        expect(displayApplicationNumber('1', '2026')).toBe('ICAT-TC2026-0001');
        expect(displayApplicationNumber('0001', '2026')).toBe('ICAT-TC2026-0001');
    });

    it('leaves non-reference values unchanged rather than inventing a number', () => {
        expect(displayApplicationNumber('SYN-CUSTOM')).toBe('SYN-CUSTOM');
        expect(displayApplicationNumber(null)).toBe('—');
    });
});
