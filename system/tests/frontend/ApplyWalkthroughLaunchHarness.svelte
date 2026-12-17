<script lang="ts">
    import { setContext } from 'svelte';
    import ApplicationRoot from '../../resources/js/Components/ApplicationRoot.svelte';
    import Apply from '../../resources/js/Pages/Admission/Apply.svelte';

    let { initialProps }: { initialProps: Record<string, unknown> } = $props();

    const page = $state({
        component: 'Admission/Apply',
        url: '/apply',
        props: {
            auth: { user: null, staff_inactivity_generation: null },
            csrf_token: 'test-csrf',
            walkthroughProgress: null,
            practice_workspace: null,
            ...initialProps,
        },
    });

    setContext('walkthrough-test-page', page);

    export function updateProps(nextProps: Record<string, unknown>): void {
        page.props = {
            ...page.props,
            ...nextProps,
        };
    }
</script>

<ApplicationRoot App={Apply} appProps={page.props} />
