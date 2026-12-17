// @vitest-environment jsdom
import { cleanup, render, screen } from '@testing-library/svelte';
import { afterEach, expect, it } from 'vitest';
import ContextualImportModal from '../../resources/js/Components/Ingestion/ContextualImportModal.svelte';

afterEach(() => cleanup());

it.each(['scores_only', 'applicants_only'])('opens %s before analysis with review disabled', (importType) => {
    render(ContextualImportModal, { props: { open: true, importType } });

    const review = screen.getByRole('button', { name: 'Review rows' });
    expect(review.hasAttribute('disabled')).toBe(true);
    expect(screen.getByRole('button', { name: 'Cancel' }).hasAttribute('disabled')).toBe(false);
    expect(screen.getByRole('dialog')).toBeTruthy();
});
