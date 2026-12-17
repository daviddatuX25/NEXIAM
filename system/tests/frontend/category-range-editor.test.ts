// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, describe, expect, it, vi } from 'vitest';
import CategoryRangeEditor from '../../resources/js/Components/admission-support/CategoryRangeEditor.svelte';

afterEach(() => cleanup());

describe('CategoryRangeEditor', () => {
    it('retains synthetic edits by category, maps blank to null, preserves zero and unrelated content, and labels controls accessibly', async () => {
        let content = {
            note: 'Keep this metadata',
            categories: {
                highly: { gwa: { from: 85, to: 95 } },
                good: { gwa: { from: 70, to: 84 } },
                less: { gwa: { from: 50, to: 69 } },
                not: { gwa: { from: 20, to: 49 } },
            },
        };
        const onChange = vi.fn((next: typeof content) => {
            content = next;
            view.rerender({ content, onChange });
        });
        const view = render(CategoryRangeEditor, { props: { content, onChange } });
        expect(screen.getAllByLabelText(/ From$/)).toHaveLength(7);
        expect(screen.getAllByLabelText(/ To$/)).toHaveLength(7);

        expect(screen.getByRole('group', { name: 'Choose category' })).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Very strong alignment' })).toBeTruthy();
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '85');
        expect(screen.getByLabelText('GWA To')).toHaveProperty('value', '95');

        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '' } });
        expect(onChange).toHaveBeenLastCalledWith(expect.objectContaining({
            note: 'Keep this metadata',
            categories: expect.objectContaining({
                highly: expect.objectContaining({ gwa: { from: null, to: 95 } }),
            }),
        }));

        await fireEvent.input(screen.getByLabelText('GWA To'), { target: { value: '0' } });
        expect(onChange).toHaveBeenLastCalledWith(expect.objectContaining({
            categories: expect.objectContaining({
                highly: expect.objectContaining({ gwa: { from: null, to: 0 } }),
            }),
        }));

        await fireEvent.click(screen.getByRole('button', { name: 'Strong alignment' }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '70');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '0' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Very strong alignment' }));
        expect(screen.getByLabelText('GWA To')).toHaveProperty('value', '0');
        await fireEvent.click(screen.getByRole('button', { name: 'Strong alignment' }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '0');

        await fireEvent.click(screen.getByRole('button', { name: 'Moderate alignment' }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '50');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '51' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Low alignment' }));
        expect(screen.getByLabelText('GWA From')).toHaveProperty('value', '20');
        await fireEvent.input(screen.getByLabelText('GWA From'), { target: { value: '21' } });

        expect(onChange).toHaveBeenLastCalledWith(expect.objectContaining({
            note: 'Keep this metadata',
            categories: expect.objectContaining({
                highly: expect.objectContaining({ gwa: { from: null, to: 0 } }),
                good: expect.objectContaining({ gwa: { from: 0, to: 84 } }),
                less: expect.objectContaining({ gwa: { from: 51, to: 69 } }),
                not: expect.objectContaining({ gwa: { from: 21, to: 49 } }),
            }),
        }));
    });

    it('edits only the selected aptitude or GWA group while preserving the other metrics', async () => {
        const original = {
            metadata: 'retained',
            categories: {
                highly: {
                    LOGIC: { from: 10, to: 20 },
                    gwa: { from: 80, to: 90 },
                },
            },
        };
        const aptitudeChange = vi.fn();
        const aptitudeView = render(CategoryRangeEditor, {
            props: { content: original, metricGroup: 'aptitude', onChange: aptitudeChange },
        });
        expect(screen.getAllByLabelText(/ From$/)).toHaveLength(6);
        expect(screen.queryByLabelText('GWA From')).toBeNull();
        await fireEvent.input(screen.getByLabelText('General From'), { target: { value: '0' } });
        expect(aptitudeChange).toHaveBeenLastCalledWith(expect.objectContaining({
            metadata: 'retained',
            categories: expect.objectContaining({
                highly: expect.objectContaining({
                    LOGIC: { from: 0, to: 20 },
                    gwa: { from: 80, to: 90 },
                }),
            }),
        }));
        aptitudeView.unmount();

        const gwaChange = vi.fn();
        render(CategoryRangeEditor, {
            props: { content: original, metricGroup: 'gwa', onChange: gwaChange },
        });
        expect(screen.getAllByLabelText(/ From$/)).toHaveLength(1);
        const gwaFrom = screen.getByLabelText('GWA From') as HTMLInputElement;
        expect(gwaFrom.disabled).toBe(false);
        await fireEvent.input(gwaFrom, { target: { value: '' } });
        expect(gwaChange).toHaveBeenLastCalledWith(expect.objectContaining({
            categories: expect.objectContaining({
                highly: expect.objectContaining({
                    LOGIC: { from: 10, to: 20 },
                    gwa: { from: null, to: 90 },
                }),
            }),
        }));
    });

    it('disables selected metric group inputs without disabling category navigation', async () => {
        const onChange = vi.fn();
        render(CategoryRangeEditor, {
            props: { content: { categories: {} }, metricGroup: 'gwa', disabled: true, onChange },
        });
        const from = screen.getByLabelText('GWA From') as HTMLInputElement;
        expect(from.disabled).toBe(true);
        await fireEvent.input(from, { target: { value: '0' } });
        expect(onChange).not.toHaveBeenCalled();
    });


    it('does not allow editing when disabled', async () => {
        const onChange = vi.fn();
        render(CategoryRangeEditor, {
            props: {
                content: { categories: { highly: { gwa: { from: 1, to: 2 } } } },
                onChange,
                disabled: true,
            },
        });

        const from = screen.getByLabelText('GWA From') as HTMLInputElement;
        expect(from.disabled).toBe(true);
        expect(screen.getByLabelText('GWA To')).toHaveProperty('disabled', true);
        expect(screen.getAllByRole('button').every((button) => !button.hasAttribute('disabled'))).toBe(true);
        await fireEvent.input(from, { target: { value: '9' } });
        expect(onChange).not.toHaveBeenCalled();
    });
});
