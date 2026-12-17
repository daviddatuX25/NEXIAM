<script>
    import PolicyForm from './PolicyForm.svelte';
    let props = $props();
</script>

<div class="min-w-0" data-xiam-surface="page:Communications/Policies/Edit">
    <div class="min-w-0" data-tour="policies-form-workspace" data-tour-spotlight>
        {#key props.policy?.id}
            <PolicyForm {...props} />
        {/key}
    </div>
</div>
