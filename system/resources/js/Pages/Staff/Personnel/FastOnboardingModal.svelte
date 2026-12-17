<script>
    import * as Dialog from '@/Components/ui/dialog';
    import { Button } from '@/Components/ui/button';
    import { Input } from '@/Components/ui/input';
    import { Badge } from '@/Components/ui/badge';
    import {
        AlertTriangle,
        Check,
        Download,
        Plus,
        Printer,
        Trash2,
    } from 'lucide-svelte';
    import { filterRoleOptionsForOffice } from '@/lib/staffing/role-options';
    import VoucherPrintLayoutToggle from './VoucherPrintLayoutToggle.svelte';

    let {
        open = $bindable(false),
        cycles = [],
        programs = [],
        roleOptions = [],
        can_full_hr = false,
        actor_office = 'admin',
        onSuccess = () => {},
    } = $props();

    let targetCycle = $state('');
    let voucherMode = $state('extended_180d');
    let busy = $state(false);
    let errorMessage = $state('');
    let successMessage = $state('');
    let lostRevealMessage = $state('');

    let rows = $state([createEmptyRow()]);
    let provisionedCards = $state([]);
    let previousReveals = $state(new Map());
    let showPrintOutput = $state(false);
    let printLayout = $state('grouped');
    let printObjectUrl = $state(null);
    let wasOpen = false;
    let batchOperationId = crypto.randomUUID();

    function roleOptionsForOffice(office) {
        return filterRoleOptionsForOffice(roleOptions, office);
    }

    function createEmptyRow() {
        const office = can_full_hr ? 'program' : actor_office;
        const choices = roleOptionsForOffice(office);
        return {
            operation_id: crypto.randomUUID(),
            first_name: '',
            middle_name: '',
            last_name: '',
            suffix: '',
            ...(can_full_hr ? { credentials: '' } : {}),
            office,
            roles: choices.length > 0 ? [choices[0].name] : [],
            program_codes: [],
        };
    }

    $effect(() => {
        const isOpen = open;
        if (isOpen && !wasOpen) {
            targetCycle = cycles[0]?.code ?? '';
            voucherMode = can_full_hr
                ? 'never_expires_single_use'
                : 'extended_180d';
            errorMessage = '';
            successMessage = '';
            showPrintOutput = false;
            printLayout = 'grouped';
            provisionedCards = [];
            previousReveals = new Map();
            lostRevealMessage = '';
            rows = [createEmptyRow()];
            batchOperationId = crypto.randomUUID();
        }
        wasOpen = isOpen;
    });

    function addRow() {
        rows = [...rows, createEmptyRow()];
    }

    function removeRow(index) {
        if (rows.length <= 1) {
            rows = [createEmptyRow()];
            return;
        }
        rows = rows.filter((_, i) => i !== index);
    }

    async function commit() {
        if (busy) return;
        const validRows = rows.filter((row) =>
            [row.first_name, row.middle_name, row.last_name, row.suffix].some(
                (part) => part.trim().length > 0,
            ),
        );
        if (validRows.length === 0) {
            errorMessage =
                'Enter first and last name for at least one staff member.';
            return;
        }
        if (
            validRows.some(
                (row) => !row.first_name.trim() || !row.last_name.trim(),
            )
        ) {
            errorMessage =
                'Complete the first and last name for each entered staff row.';
            return;
        }

        busy = true;
        errorMessage = '';
        successMessage = '';

        try {
            const response = await fetch('/staff/personnel/fast-provision', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN':
                        document.querySelector('meta[name="csrf-token"]')
                            ?.content ?? '',
                },
                body: JSON.stringify({
                    destination_cycle_code: targetCycle,
                    voucher_mode: voucherMode,
                    operation_id: batchOperationId,
                    recipients: validRows,
                }),
            });

            const data = await response.json();
            if (!response.ok) {
                throw new Error(
                    data.message ?? 'Failed to provision personnel roster.',
                );
            }

            const results = (data.rows ?? []).map((result) => {
                const input =
                    validRows.find(
                        (row) => row.operation_id === result.operation_id,
                    ) ?? {};
                return { ...input, ...result };
            });
            const hadLostReveal = results.some(
                (row) =>
                    row.status === 'already_committed' &&
                    !previousReveals.has(row.operation_id),
            );
            for (const result of results) {
                if (result.status === 'issued') {
                    previousReveals.set(result.operation_id, result);
                }
            }
            previousReveals = new Map(previousReveals);
            provisionedCards = results.map((result) => ({
                ...result,
                ...(previousReveals.get(result.operation_id) ?? {}),
                status: result.status,
                message: result.message,
            }));
            showPrintOutput = true;
            const issuedCount = results.filter(
                (row) => row.status === 'issued',
            ).length;
            const failedCount = results.filter(
                (row) => row.status === 'failed' || row.status === 'conflicted',
            ).length;
            successMessage =
                issuedCount > 0
                    ? `Successfully onboarded ${issuedCount} staff account${issuedCount === 1 ? '' : 's'}.`
                    : '';
            lostRevealMessage = hadLostReveal
                ? 'A previous request committed these accounts, but one-time voucher details cannot be recovered. Use the authorized replacement voucher workflow if needed.'
                : '';
            const messages = [];
            if (failedCount > 0) {
                messages.push(
                    `${failedCount} row${failedCount === 1 ? '' : 's'} need correction. Review each result below.`,
                );
            }
            errorMessage = messages.join(' ');
            onSuccess();
        } catch (e) {
            errorMessage =
                e instanceof Error ? e.message : 'Provisioning failed.';
        } finally {
            busy = false;
        }
    }
    function correctProvisioningRow(card) {
        const index = rows.findIndex(
            (row) => row.operation_id === card.operation_id,
        );
        const row =
            index >= 0 ? { ...rows[index] } : { ...createEmptyRow(), ...card };
        const availableRoles = roleOptionsForOffice(row.office);
        row.roles = (row.roles ?? []).filter((role) =>
            availableRoles.some((option) => option.name === role),
        );
        if (row.roles.length === 0 && availableRoles.length > 0) {
            row.roles = [availableRoles[0].name];
        }
        if (row.office !== 'program') {
            row.program_codes = [];
        }
        if (card.status === 'conflicted') {
            row.operation_id = crypto.randomUUID();
            batchOperationId = crypto.randomUUID();
        }
        rows =
            index >= 0
                ? rows.map((current, rowIndex) =>
                      rowIndex === index ? row : current,
                  )
                : [...rows, row];
        showPrintOutput = false;
    }

    async function printSlips(format = 'pdf') {
        if (!provisionedCards.some((row) => row.token)) return;
        try {
            const response = await fetch(
                '/staff/personnel/vouchers/batch/print',
                {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        Accept:
                            format === 'pdf' ? 'application/pdf' : 'text/html',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN':
                            document.querySelector('meta[name="csrf-token"]')
                                ?.content ?? '',
                    },
                    body: JSON.stringify({
                        format,
                        layout: printLayout,
                        cards: provisionedCards
                            .filter((row) => row.token)
                            .map((row) => ({
                                user_id: row.user_id,
                                reference: row.public_reference,
                                token: row.token,
                                fallback: row.fallback,
                                hash: row.print_hash,
                            })),
                    }),
                },
            );

            if (!response.ok) {
                throw new Error('Could not render printable voucher slips.');
            }

            const blob = await response.blob();
            if (printObjectUrl) URL.revokeObjectURL(printObjectUrl);
            printObjectUrl = URL.createObjectURL(blob);

            if (format === 'html') {
                window.open(printObjectUrl, '_blank', 'noopener');
            } else {
                const link = document.createElement('a');
                link.href = printObjectUrl;
                link.download = `NEXIAM-Staff-Slips-${targetCycle}.pdf`;
                link.click();
            }
        } catch (e) {
            errorMessage = e instanceof Error ? e.message : 'Printing failed.';
        }
    }
</script>

<Dialog.Root bind:open>
    <Dialog.Portal>
        <Dialog.Overlay />
        <Dialog.Content
            class="border-border/80 max-h-[90dvh] w-[calc(100vw-2rem)] max-w-4xl overflow-y-auto border p-4 shadow-2xl sm:max-w-4xl sm:p-6 lg:max-w-5xl"
        >
            <Dialog.Header class="border-border/60 border-b pb-3">
                <Dialog.Title class="text-lg font-bold"
                    >Fast Onboard Personnel</Dialog.Title
                >
                <Dialog.Description>
                    Define incoming staff accounts for {targetCycle ||
                        'active cycle'} and issue private single-use activation vouchers
                    immediately.
                </Dialog.Description>
            </Dialog.Header>

            {#if successMessage}
                <div
                    class="my-4 flex items-center gap-2 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-3 text-sm text-emerald-800 dark:text-emerald-300"
                >
                    <Check class="size-4 shrink-0" />
                    <span>{successMessage}</span>
                </div>
            {/if}

            {#if errorMessage}
                <div
                    class="border-destructive/30 bg-destructive/10 text-destructive my-4 flex items-center gap-2 rounded-lg border p-3 text-sm"
                    role="alert"
                >
                    <AlertTriangle class="size-4 shrink-0" />
                    <span>{errorMessage}</span>
                </div>
            {/if}

            {#if !showPrintOutput}
                <div class="my-4 space-y-4">
                    <div
                        class="border-border/40 grid grid-cols-1 gap-3 border-b pb-4 sm:grid-cols-2"
                    >
                        <div class="space-y-1.5">
                            <label
                                for="fast-destination-cycle"
                                class="text-muted-foreground block text-xs font-semibold tracking-wider uppercase"
                            >
                                Target Cycle
                            </label>
                            <select
                                id="fast-destination-cycle"
                                bind:value={targetCycle}
                                class="border-input bg-background h-9 w-full rounded-md border px-3 text-xs font-medium"
                            >
                                {#each cycles as cycle (cycle.code)}
                                    <option value={cycle.code}>
                                        {cycle.name} ({cycle.code}) {cycle.is_active
                                            ? '· Active'
                                            : ''}
                                    </option>
                                {/each}
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <label
                                for="fast-voucher-lifetime"
                                class="text-muted-foreground block text-xs font-semibold tracking-wider uppercase"
                            >
                                Voucher Mode
                            </label>
                            <select
                                id="fast-voucher-lifetime"
                                bind:value={voucherMode}
                                class="border-input bg-background h-9 w-full rounded-md border px-3 text-xs font-medium"
                            >
                                <option value="standard_24h">24 Hours</option>
                                <option value="extended_7d">7 Days</option>
                                <option value="extended_30d">30 Days</option>
                                <option value="extended_180d"
                                    >180 Days (Recommended)</option
                                >
                                {#if can_full_hr}
                                    <option value="never_expires_single_use"
                                        >No Expiry (HR Single-Use)</option
                                    >
                                {/if}
                            </select>
                        </div>
                    </div>

                    <div class="space-y-3">
                        {#each rows as row, index (row.operation_id)}
                            <div
                                class="border-border/70 bg-muted/20 space-y-3 rounded-xl border p-4"
                            >
                                <div
                                    class="border-border/40 flex items-center justify-between gap-2 border-b pb-2"
                                >
                                    <span
                                        class="text-muted-foreground font-mono text-xs font-semibold tracking-wider uppercase"
                                    >
                                        Staff Member #{index + 1}
                                    </span>
                                    <Button
                                        type="button"
                                        size="icon"
                                        variant="ghost"
                                        class="text-muted-foreground hover:text-destructive size-8 shrink-0"
                                        onclick={() => removeRow(index)}
                                        aria-label="Remove row"
                                    >
                                        <Trash2 class="size-4" />
                                    </Button>
                                </div>

                                <div
                                    class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                                >
                                    <div class="space-y-1">
                                        <label
                                            for={`fast-first-name-${row.operation_id}`}
                                            class="text-muted-foreground block text-xs font-medium"
                                        >
                                            First Name <span
                                                class="text-destructive">*</span
                                            >
                                        </label>
                                        <Input
                                            id={`fast-first-name-${row.operation_id}`}
                                            placeholder="First name"
                                            aria-label={`First name for row ${index + 1}`}
                                            bind:value={row.first_name}
                                            required
                                            class="bg-background"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <label
                                            for={`fast-middle-name-${row.operation_id}`}
                                            class="text-muted-foreground block text-xs font-medium"
                                        >
                                            Middle Name
                                        </label>
                                        <Input
                                            id={`fast-middle-name-${row.operation_id}`}
                                            placeholder="Middle name (optional)"
                                            aria-label={`Middle name for row ${index + 1}`}
                                            bind:value={row.middle_name}
                                            class="bg-background"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <label
                                            for={`fast-last-name-${row.operation_id}`}
                                            class="text-muted-foreground block text-xs font-medium"
                                        >
                                            Last Name <span
                                                class="text-destructive">*</span
                                            >
                                        </label>
                                        <Input
                                            id={`fast-last-name-${row.operation_id}`}
                                            placeholder="Last name"
                                            aria-label={`Last name for row ${index + 1}`}
                                            bind:value={row.last_name}
                                            required
                                            class="bg-background"
                                        />
                                    </div>
                                    <div class="space-y-1">
                                        <label
                                            for={`fast-suffix-${row.operation_id}`}
                                            class="text-muted-foreground block text-xs font-medium"
                                        >
                                            Suffix
                                        </label>
                                        <Input
                                            id={`fast-suffix-${row.operation_id}`}
                                            placeholder="Suffix (optional)"
                                            aria-label={`Suffix for row ${index + 1}`}
                                            bind:value={row.suffix}
                                            class="bg-background"
                                        />
                                    </div>
                                    {#if can_full_hr}
                                        <div
                                            class="space-y-1 sm:col-span-2 lg:col-span-4"
                                        >
                                            <label
                                                for={`fast-credentials-${row.operation_id}`}
                                                class="text-muted-foreground block text-xs font-medium"
                                            >
                                                Credentials (optional)
                                            </label>
                                            <Input
                                                id={`fast-credentials-${row.operation_id}`}
                                                placeholder="e.g. RGC, PhD, MAEd"
                                                aria-label={`Credentials for row ${index + 1}`}
                                                bind:value={row.credentials}
                                                class="bg-background"
                                            />
                                        </div>
                                    {/if}
                                </div>

                                <div
                                    class={`grid grid-cols-1 gap-3 ${row.office === 'program' ? 'sm:grid-cols-3' : 'sm:grid-cols-2'}`}
                                >
                                    <div class="space-y-1">
                                        <label
                                            for={`fast-office-${row.operation_id}`}
                                            class="text-muted-foreground block text-xs font-medium"
                                        >
                                            Office
                                        </label>
                                        <select
                                            id={`fast-office-${row.operation_id}`}
                                            bind:value={row.office}
                                            aria-label={`Office for row ${index + 1}`}
                                            onchange={(event) => {
                                                row.office =
                                                    event.currentTarget.value;
                                                const choices =
                                                    roleOptionsForOffice(
                                                        row.office,
                                                    );
                                                row.roles =
                                                    choices.length > 0
                                                        ? [choices[0].name]
                                                        : [];
                                                row.program_codes = [];
                                            }}
                                            class="border-input bg-background min-h-11 w-full rounded-md border px-2.5 text-sm sm:min-h-9 sm:text-xs"
                                        >
                                            {#if can_full_hr}
                                                <option value="admin"
                                                    >Admin</option
                                                >
                                                <option value="registrar"
                                                    >Registrar</option
                                                >
                                                <option value="guidance"
                                                    >Guidance</option
                                                >
                                                <option value="program"
                                                    >Academic</option
                                                >
                                            {:else}
                                                <option value={actor_office}
                                                    >{actor_office}</option
                                                >
                                            {/if}
                                        </select>
                                    </div>

                                    <div class="space-y-1">
                                        <label
                                            for={`fast-role-${row.operation_id}`}
                                            class="text-muted-foreground block text-xs font-medium"
                                        >
                                            Role
                                        </label>
                                        <select
                                            id={`fast-role-${row.operation_id}`}
                                            value={row.roles[0] ?? ''}
                                            aria-label={`Role for row ${index + 1}`}
                                            onchange={(event) =>
                                                (row.roles = [
                                                    event.currentTarget.value,
                                                ])}
                                            class="border-input bg-background min-h-11 w-full rounded-md border px-2.5 text-sm sm:min-h-9 sm:text-xs"
                                        >
                                            {#each roleOptionsForOffice(row.office) as role (role.name)}
                                                <option value={role.name}
                                                    >{role.display_name}</option
                                                >
                                            {/each}
                                        </select>
                                    </div>

                                    {#if row.office === 'program'}
                                        <div class="space-y-1">
                                            <label
                                                for={`fast-program-${row.operation_id}`}
                                                class="text-muted-foreground block text-xs font-medium"
                                            >
                                                Program Assignment
                                            </label>
                                            <select
                                                id={`fast-program-${row.operation_id}`}
                                                value={row.program_codes[0] ??
                                                    ''}
                                                aria-label={`Program assignments for row ${index + 1}`}
                                                onchange={(event) =>
                                                    (row.program_codes = event
                                                        .currentTarget.value
                                                        ? [
                                                              event
                                                                  .currentTarget
                                                                  .value,
                                                          ]
                                                        : [])}
                                                class="border-input bg-background min-h-11 w-full rounded-md border px-2.5 text-sm sm:min-h-9 sm:text-xs"
                                            >
                                                <option value=""
                                                    >Select Program</option
                                                >
                                                {#each programs as prog (prog.code)}
                                                    <option value={prog.code}
                                                        >{prog.name ??
                                                            prog.code}</option
                                                    >
                                                {/each}
                                            </select>
                                        </div>
                                    {/if}
                                </div>

                                {#if row.office === 'program'}
                                    <p class="text-muted-foreground text-xs">
                                        Dean designation remains in the existing
                                        authorized Department assignment
                                        workflow.
                                    </p>
                                {/if}
                            </div>
                        {/each}
                    </div>

                    <Button
                        type="button"
                        size="sm"
                        variant="outline"
                        class="w-full"
                        onclick={addRow}
                    >
                        <Plus class="mr-1.5 size-3.5" />
                        Add Another Staff Row
                    </Button>
                </div>

                <Dialog.Footer
                    class="border-border/60 flex flex-col items-center justify-between gap-3 border-t pt-4 sm:flex-row"
                >
                    <Button
                        type="button"
                        variant="ghost"
                        onclick={() => (open = false)}>Cancel</Button
                    >
                    <Button
                        type="button"
                        onclick={commit}
                        disabled={busy ||
                            rows.every(
                                (row) =>
                                    ![
                                        row.first_name,
                                        row.middle_name,
                                        row.last_name,
                                        row.suffix,
                                    ].some((part) => part.trim().length > 0),
                            ) ||
                            rows.some(
                                (row) =>
                                    [
                                        row.first_name,
                                        row.middle_name,
                                        row.last_name,
                                        row.suffix,
                                    ].some((part) => part.trim().length > 0) &&
                                    (!row.first_name.trim() ||
                                        !row.last_name.trim()),
                            )}
                    >
                        {busy
                            ? 'Provisioning...'
                            : `Commit & Generate Vouchers (${rows.filter((row) => row.first_name.trim().length > 0 && row.last_name.trim().length > 0).length})`}
                    </Button>
                </Dialog.Footer>
            {:else}
                <div class="my-4 space-y-3" aria-live="polite">
                    {#if lostRevealMessage}
                        <p
                            class="rounded-md border border-amber-500/30 bg-amber-500/10 p-3 text-sm"
                            role="status"
                        >
                            {lostRevealMessage}
                        </p>
                    {/if}
                    {#each provisionedCards as card (card.operation_id)}
                        <div
                            class="border-border/60 space-y-1 rounded-md border p-3"
                        >
                            <div
                                class="flex flex-wrap items-center justify-between gap-2"
                            >
                                <strong class="text-sm font-semibold"
                                    >{card.name ?? 'Staff account'}</strong
                                >
                                <Badge variant="outline" class="text-xs"
                                    >{card.office ?? 'Personnel'}</Badge
                                >
                            </div>
                            <p class="text-xs font-medium">
                                {card.status.replaceAll('_', ' ')}
                            </p>
                            {#if card.message}<p
                                    class="text-muted-foreground text-sm"
                                >
                                    {card.message}
                                </p>{/if}
                            {#if card.status === 'issued' || card.token}
                                <p
                                    class="text-muted-foreground font-mono text-xs"
                                >
                                    Ref: {card.public_reference} · Fallback PIN: {card.fallback}
                                </p>
                                <p class="text-muted-foreground text-[11px]">
                                    Expiry: {card.expires_at_display}
                                </p>
                            {:else if card.status === 'failed' || card.status === 'conflicted'}
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onclick={() => correctProvisioningRow(card)}
                                >
                                    Correct this row
                                </Button>
                            {/if}
                        </div>
                    {/each}
                    {#if provisionedCards.some((row) => row.token)}
                        <VoucherPrintLayoutToggle
                            bind:layout={printLayout}
                            disabled={busy}
                        />
                    {/if}
                </div>

                <Dialog.Footer
                    class="border-border/60 flex flex-col items-center justify-between gap-2 border-t pt-4 sm:flex-row"
                >
                    <div class="flex flex-wrap items-center gap-2">
                        <Button
                            type="button"
                            onclick={() => printSlips('html')}
                            disabled={!provisionedCards.some(
                                (row) => row.token,
                            )}
                        >
                            <Printer class="mr-2 size-4" />
                            {printLayout === 'combined'
                                ? 'Print Combined Slips (A4)'
                                : 'Print Grouped Slips (A4)'}
                        </Button>
                        <Button
                            type="button"
                            variant="outline"
                            onclick={() => printSlips('pdf')}
                            disabled={!provisionedCards.some(
                                (row) => row.token,
                            )}
                        >
                            <Download class="mr-2 size-4" />
                            {printLayout === 'combined'
                                ? 'Download Combined PDF'
                                : 'Download PDF Grid'}
                        </Button>
                    </div>
                    <Button
                        type="button"
                        variant="ghost"
                        onclick={() => (open = false)}>Close</Button
                    >
                </Dialog.Footer>
            {/if}
        </Dialog.Content>
    </Dialog.Portal>
</Dialog.Root>
