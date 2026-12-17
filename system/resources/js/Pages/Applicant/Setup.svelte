<script>
  import GuestLayout from '@/Layouts/GuestLayout.svelte';
  import E2PageState from '@/Pages/Admission/E2PageState.svelte';
  import { useForm } from '@inertiajs/svelte';
  import { Button } from '@/Components/ui/button';
  import { Input } from '@/Components/ui/input';
  import { Label } from '@/Components/ui/label';
  import ManualPageGuideTrigger from '@/Components/kit/Walkthrough/ManualPageGuideTrigger.svelte';

  let { page_state = 'ready' } = $props();

  const form = useForm({
    token: '',
    email: '',
    password: '',
    password_confirmation: '',
    name: '',
  });

  function submit(event) {
    event.preventDefault();
    form.post('/applicant/setup');
  }
</script>

<svelte:head><title>Applicant setup</title></svelte:head>

<GuestLayout>
  <div class="mx-auto max-w-md space-y-4 p-6" data-xiam-surface="page:Applicant/Setup">
    <div class="flex items-center justify-between gap-2" data-tour="applicant-setup-header" data-tour-spotlight>
      <h1 class="text-lg font-semibold">Applicant setup</h1>
      <ManualPageGuideTrigger tourKey="page:Applicant/Setup" label="Applicant setup guide" location="at the top of setup" />
    </div>
    <E2PageState state={page_state} />
    <form onsubmit={submit} data-walkthrough-dirty={form.isDirty || form.processing ? 'true' : 'false'} data-tour="applicant-setup-form" data-tour-spotlight class="space-y-3">
      <div><Label for="token">Setup token</Label><Input id="token" bind:value={form.token} required /></div>
      <div><Label for="name">Display name</Label><Input id="name" bind:value={form.name} required /></div>
      <div><Label for="email">Login email</Label><Input id="email" type="email" bind:value={form.email} required /></div>
      <div><Label for="password">Password</Label><Input id="password" type="password" bind:value={form.password} required /></div>
      <div><Label for="password_confirmation">Confirm</Label><Input id="password_confirmation" type="password" bind:value={form.password_confirmation} required /></div>
      <div class="inline-flex" data-tour="applicant-setup-submit" data-tour-spotlight>
        <Button type="submit">Complete setup</Button>
      </div>
    </form>
  </div>
</GuestLayout>
