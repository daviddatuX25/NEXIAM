<script lang="ts">
  import GuestLayout from '@/Layouts/GuestLayout.svelte';
  import * as Card from '@/Components/ui/card';
  import { Link } from '@inertiajs/svelte';
  import { ArrowRight, GraduationCap, Users } from 'lucide-svelte';
  import ManualPageGuideTrigger from '@/Components/kit/Walkthrough/ManualPageGuideTrigger.svelte';

  type AppLaunchProps = {
    staff_login_url: string;
    applicant_login_url: string;
    home_url: string;
  };

  let { staff_login_url, applicant_login_url, home_url }: AppLaunchProps = $props();
</script>

<svelte:head>
  <title>Choose a NEXIAM sign-in</title>
</svelte:head>

<GuestLayout showInquiryLauncher={false}>
  <div data-xiam-surface="page:Auth/AppLaunch">
  <Card.Root variant="glass" class="border-border/60 border shadow-xl backdrop-blur-xl">
    <Card.Header>
      <div class="flex items-center justify-between gap-2" data-tour="auth-launch-header" data-tour-spotlight>
        <Card.Title class="text-2xl font-bold tracking-tight">Choose how to sign in</Card.Title>
        <ManualPageGuideTrigger tourKey="page:Auth/AppLaunch" label="Sign-in choice guide" location="beside the sign-in heading" />
      </div>
      <Card.Description>
        Select the sign-in page for your account. NEXIAM will verify your session before opening a workspace.
      </Card.Description>
    </Card.Header>
    <Card.Content class="space-y-3">
      <div class="space-y-3" data-tour="auth-launch-options" data-tour-spotlight>
      <Link href={staff_login_url} class="flex min-h-14 items-center justify-between gap-3 rounded-lg border border-border/70 bg-background/70 px-4 py-3 text-sm font-semibold transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
        <span class="flex items-center gap-3"><Users class="size-4 text-primary" aria-hidden="true" />Staff sign in</span>
        <ArrowRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      </Link>
      <Link href={applicant_login_url} class="flex min-h-14 items-center justify-between gap-3 rounded-lg border border-border/70 bg-background/70 px-4 py-3 text-sm font-semibold transition-colors hover:bg-accent focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring">
        <span class="flex items-center gap-3"><GraduationCap class="size-4 text-primary" aria-hidden="true" />Applicant sign in</span>
        <ArrowRight class="size-4 shrink-0 text-muted-foreground" aria-hidden="true" />
      </Link>
      </div>
      <div class="space-y-2" data-tour="auth-launch-note" data-tour-spotlight>
      <p class="text-xs text-muted-foreground">These links are sign-in choices only. Your account and current server-validated session determine which workspace opens.</p>
      <Link href={home_url} class="inline-flex min-h-14 items-center text-sm font-medium text-primary underline underline-offset-4 hover:text-primary/80">Return to the public home page</Link>
      </div>
    </Card.Content>
  </Card.Root>
  </div>
</GuestLayout>
