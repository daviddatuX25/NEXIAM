import { describe, expect, it } from 'vitest';
import { buildSetupBookletsGuide } from '../../resources/js/lib/walkthrough/tours/setup-booklets';

describe('Setup Booklets guide', () => {
    it('summarizes lifecycle counts using only safe chrome targets without exposing record names or contents', () => {
        const guide = buildSetupBookletsGuide({
            page: 'index',
            can_view_question_content: false,
            enable_multi_set_booklets: true,
            booklets: [
                { id: 1, name: 'BOOKLET_NAME_SENTINEL', lifecycle_status: 'draft', mode: 'answer_keys_only' },
                { id: 2, name: 'OFFICIAL_NAME_SENTINEL', lifecycle_status: 'official' },
                { id: 3, name: 'ARCHIVED_NAME_SENTINEL', lifecycle_status: 'archived' },
            ],
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.id).toBe('page:Setup/BookletsIndex');
        expect(guide.title).toBe('Question Booklets Guide');
        expect(text).toContain('1 draft, 1 official, 1 archived');
        expect(text).toContain('does not grant view or edit permission');
        expect(text).not.toMatch(/(?:BOOKLET|OFFICIAL|ARCHIVED)_NAME_SENTINEL/);
        expect(guide.steps.map((step) => step.target?.dataTour)).toEqual([
            'setup-booklets-index-catalog',
            'setup-booklets-index-policy',
            'setup-booklets-index-actions',
        ]);
    });

    it('describes a Test Kit-bound answer-key-only workspace using non-content shell landmarks', () => {
        const guide = buildSetupBookletsGuide({
            page: 'detail',
            selected_booklet_id: 10,
            can_view_question_content: false,
            enable_multi_set_booklets: true,
            kit_context: { code: 'PRIVATE_KIT_SENTINEL', booklet_version_id: 12 },
            booklets: [{
                id: 10,
                name: 'PRIVATE_BOOKLET_NAME',
                lifecycle_status: 'draft',
                workspace: {
                    mode: 'answer_keys_only',
                    lifecycle_status: 'draft',
                    is_finalized: false,
                    items: [{ prompt: 'PRIVATE_PROMPT_SENTINEL', correct_option_code: 'PRIVATE_KEY_SENTINEL' }],
                },
            }],
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(guide.id).toBe('page:Setup/Booklets');
        expect(guide.title).toBe('Booklet Workspace Guide');
        expect(text).toContain('answer-key-only workspace');
        expect(text).toContain('Test Kit context');
        expect(text).not.toMatch(/PRIVATE_(?:BOOKLET_NAME|KIT_SENTINEL|PROMPT_SENTINEL|KEY_SENTINEL)/);
        expect(guide.steps.map((step) => step.target?.dataTour)).toEqual([
            'setup-booklets-workspace-header',
            'setup-booklets-workspace-shell',
            'setup-booklets-workspace-nav',
        ]);
    });

    it('explains stored-question mode without targeting individual questions or answer keys', () => {
        const guide = buildSetupBookletsGuide({
            page: 'detail',
            selected_booklet_id: 20,
            can_view_question_content: true,
            booklets: [{
                id: 20,
                lifecycle_status: 'official',
                workspace: { mode: 'stored_questions', lifecycle_status: 'official', is_finalized: true },
            }],
        });
        const text = guide.steps.map((step) => step.text).join(' ');

        expect(text).toContain('workspace stores question material');
        expect(text).toContain('official state');
        expect(text).toContain('never repeats or targets questions or answer keys');
        expect(guide.steps.every((step) => !/(question|item|key)/i.test(step.target?.dataTour ?? ''))).toBe(true);
    });
});
