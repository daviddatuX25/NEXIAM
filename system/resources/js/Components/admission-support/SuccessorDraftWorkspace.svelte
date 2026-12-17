<script>
    import { untrack } from 'svelte';
    import CategoryRangeEditor from '@/Components/admission-support/CategoryRangeEditor.svelte';
    import EducationRelationshipEditor from '@/Components/admission-support/EducationRelationshipEditor.svelte';
    import GenerationWeightEditor from '@/Components/admission-support/GenerationWeightEditor.svelte';
    import UnreviewedEducationPicker from '@/Components/admission-support/UnreviewedEducationPicker.svelte';
    import ManualProfileEditor from '@/Components/admission-support/ManualProfileEditor.svelte';
    import SyntheticProfilePreview from '@/Components/admission-support/SyntheticProfilePreview.svelte';
    import { Button } from '@/Components/ui/button';
    import { Label } from '@/Components/ui/label';
    import { Textarea } from '@/Components/ui/textarea';
    import {
        CMI_DEFINITION,
        reapplySyntheticContext,
    } from '@/lib/syntheticCmi';
    import {
        governanceError,
        governanceRequest,
        isUncertainCommandOutcome,
    } from '@/lib/governanceRequests';
    import { newIdempotencyKey } from '@/lib/utils';

    let {
        program,
        cycle,
        permissions = {},
        syntheticCmiEnabled = false,
        urls,
        onstatechange = () => {},
    } = $props();

    let loading = $state(true);
    let loadError = $state('');
    let accessUnavailable = $state(false);
    let writeDenied = $state(false);
    let accessUnavailableMessage = $state(
        'Access to this program and academic cycle is unavailable. Draft content is not shown.',
    );
    let draft = $state(null);
    let revision = $state(null);
    let savedContent = $state(null);
    let workingContent = $state(null);
    let defaultsLoading = $state(false);
    let defaultsError = $state('');
    let defaultsSources = $state([]);
    let relationshipSources = $state(null);
    let defaultsPreview = $state(null);
    let defaultsScope = $state('');
    let defaultsApplyArmed = $state(false);
    let defaultsSequence = 0;
    let startReason = $state('');
    let recoveredStartReason = $state('');
    let saveReason = $state('');
    let stagedEducationIdentities = $state([]);
    let educationRelationshipSelections = $state([]);
    let activeSection = $state('definitions');
    let activeDefinition = $state('aptitude');
    let educationRelationshipState = $state(null);
    let educationRelationshipFormDirty = $state(false);
    const definitions = [
        { key: 'aptitude', label: 'Aptitude fit' },
        { key: 'education', label: 'Education fit' },
        { key: 'gwa', label: 'GWA' },
    ];
    let manualProfileState = $state(null);
    let manualProfileFormDirty = $state(false);
    let manualProfileScope = $state('');
    let localEditorEpoch = $state(0);
    let pendingProfileGenerations = $state([]);
    let generationViewState = $state(null);
    let history = $state([]);
    let historyLoading = $state(false);
    let historyError = $state('');
    let selectedRevisionIdentity = $state('');
    let restoreReason = $state('');
    let commandBusy = $state(false);
    let commandError = $state('');
    let commandNotice = $state('');
    let pendingCommand = $state(null);
    let pendingCommandUncertain = $state(false);
    let readAccessRechecking = $state(false);
    let accessRecheckSequence = 0;
    let conflictLocalSave = $state(null);
    let protectedSaveRecovery = $state(null);
    let workingContentEditEpoch = $state(0);
    let activeController = null;
    let requestSequence = 0;
    let protectedStateGeneration = 0;
    let historyController = null;
    let historySequence = 0;
    let commandSequence = 0;
    let educationFreshnessSequence = 0;
    let conflictRevision = $state(null);
    let conflictError = $state('');
    let inspectedRevision = $state(null);
    let scopeRestored = $state(false);
    const scopeSnapshots = new Map();
    let activeScope = '';
    let skipScopeLoad = false;

    const canView = $derived(permissions?.view === true);
    const canEdit = $derived(
        permissions?.edit === true &&
            canView &&
            !accessUnavailable &&
            !writeDenied &&
            !readAccessRechecking,
    );
    const isDirty = $derived(
        savedContent !== null &&
            workingContent !== null &&
            stableString(savedContent) !== stableString(workingContent),
    );
    const hasDraftChanges = $derived(
        isDirty ||
            stagedEducationIdentities.length > 0 ||
            pendingProfileGenerations.length > 0 ||
            manualProfileFormDirty ||
            educationRelationshipFormDirty,
    );
    const hasUnsavedWork = $derived(
        hasDraftChanges ||
            commandBusy ||
            pendingCommand !== null ||
            conflictLocalSave !== null ||
            protectedSaveRecovery !== null ||
            Boolean(
                startReason.trim() ||
                recoveredStartReason.trim() ||
                saveReason.trim() ||
                restoreReason.trim(),
            ),
    );
    const scopeIdentity = $derived(`${program?.id ?? ''}:${cycle?.id ?? ''}`);
    const generationSourceDirty = $derived(
        stableString(savedContent?.categories) !==
            stableString(workingContent?.categories) ||
            stableString(savedContent?.weights) !==
                stableString(workingContent?.weights),
    );
    const existingGeneratedCandidateIds = $derived(
        Object.values(workingContent?.profiles ?? {})
            .map((profile) => profile?.generation?.candidate_id)
            .filter((id) => typeof id === 'string'),
    );
    const removedEditedProfileIds = $derived.by(() => {
        if (!conflictRevision) return [];
        const base =
            (conflictLocalSave?.baseContent ?? savedContent)?.profiles ?? {};
        const local = workingContent?.profiles ?? {};
        const current = conflictRevision.content?.profiles ?? {};
        return Object.keys(base).filter(
            (id) =>
                Object.hasOwn(local, id) &&
                !Object.hasOwn(current, id) &&
                (stableString(base[id]) !== stableString(local[id]) ||
                    stableString(
                        (conflictLocalSave?.baseContent ?? savedContent)
                            ?.synthetic_context?.profiles?.[id],
                    ) !==
                        stableString(
                            workingContent?.synthetic_context?.profiles?.[id],
                        )),
        );
    });

    function endpoint(value, identity = null) {
        if (typeof value === 'function') {
            return value(identity);
        }
        if (typeof value !== 'string' || value === '') {
            throw new Error('A required draft endpoint was not provided.');
        }
        if (identity === null) {
            return value;
        }
        const encoded = encodeURIComponent(identity);
        if (value.includes('{draftIdentity}')) {
            return value.replaceAll('{draftIdentity}', encoded);
        }
        if (value.includes(':draftIdentity')) {
            return value.replaceAll(':draftIdentity', encoded);
        }
        return `${value.replace(/\/$/, '')}/${encoded}`;
    }

    function clone(value) {
        return value === null || value === undefined
            ? value
            : JSON.parse(JSON.stringify(value));
    }

    function stableString(value) {
        if (Array.isArray(value)) {
            return `[${value.map(stableString).join(',')}]`;
        }
        if (value && typeof value === 'object') {
            return `{${Object.keys(value)
                .sort()
                .map(
                    (key) =>
                        `${JSON.stringify(key)}:${stableString(value[key])}`,
                )
                .join(',')}}`;
        }
        return JSON.stringify(value);
    }
    function isRecord(value) {
        return (
            value !== null && typeof value === 'object' && !Array.isArray(value)
        );
    }

    function reapplyLocalDelta(base, local, latest) {
        if (stableString(base) === stableString(local)) {
            return clone(latest);
        }
        if (base !== undefined && latest === undefined) {
            return clone(local);
        }
        if (!isRecord(local) || (base !== undefined && !isRecord(base))) {
            return clone(local);
        }

        const baseRecord = isRecord(base) ? base : {};
        const merged = isRecord(latest) ? clone(latest) : {};
        const changedKeys = new Set([
            ...Object.keys(baseRecord),
            ...Object.keys(local),
        ]);
        for (const key of changedKeys) {
            const hadBaseValue = Object.hasOwn(baseRecord, key);
            const hasLocalValue = Object.hasOwn(local, key);
            if (
                hadBaseValue === hasLocalValue &&
                (!hadBaseValue ||
                    stableString(baseRecord[key]) === stableString(local[key]))
            ) {
                continue;
            }
            if (!hasLocalValue) {
                delete merged[key];
                continue;
            }
            const latestHasValue =
                isRecord(latest) && Object.hasOwn(latest, key);
            merged[key] = reapplyLocalDelta(
                hadBaseValue ? baseRecord[key] : undefined,
                local[key],
                latestHasValue ? latest[key] : undefined,
            );
        }
        return merged;
    }
    function authoringSection(content, key) {
        const value = content?.[key];
        return key === 'profiles' && Array.isArray(value) && value.length === 0
            ? {}
            : value;
    }
    function applyLocalSaveToLatest(latestContent, recovery) {
        const content = clone(latestContent);
        for (const key of [
            'categories',
            'weights',
            'profiles',
            'synthetic_generation',
            'draft_proposal',
            'education_relationship_proposals',
        ]) {
            const value = reapplyLocalDelta(
                authoringSection(recovery.baseContent, key),
                authoringSection(recovery.submittedContent, key),
                authoringSection(content, key),
            );
            if (value === undefined) {
                delete content[key];
            } else {
                content[key] = value;
            }
        }
        const context = reapplySyntheticContext(
            recovery.baseContent?.synthetic_context,
            recovery.submittedContent?.synthetic_context,
            latestContent?.synthetic_context,
        );
        if (context === undefined) delete content.synthetic_context;
        else content.synthetic_context = context;
        return content;
    }
    function localDraftRecovery() {
        return {
            baseVersion: Number(revision?.version),
            baseContent: clone(savedContent),
            submittedContent: clone(workingContent),
            stagedEducationIdentities: clone(stagedEducationIdentities),
            educationRelationshipSelections: clone(
                educationRelationshipSelections,
            ),
            pendingProfileGenerations: clone(pendingProfileGenerations),
            manualProfileState: clone(manualProfileState),
            manualProfileFormDirty,
            educationRelationshipState: clone(educationRelationshipState),
            educationRelationshipFormDirty,
            saveReason,
        };
    }

    function restoreLocalRecoveryState(recovery) {
        const captured = savedContent?.unreviewed_education_identities ?? [];
        stagedEducationIdentities = clone(
            recovery.stagedEducationIdentities ?? [],
        ).filter(
            (selection) =>
                !captured.some(
                    (item) =>
                        item.pathway === selection.pathway &&
                        Number(item.source_entry_id) ===
                            Number(selection.source_entry_id) &&
                        Number(item.source_entry_version) ===
                            Number(selection.expected_entry_version),
                ),
        );
        pendingProfileGenerations = clone(
            recovery.pendingProfileGenerations ?? [],
        )
            .map((batch) => ({
                ...batch,
                selections: Object.fromEntries(
                    Object.entries(batch.selections).filter(
                        ([id, candidateId]) =>
                            workingContent?.profiles?.[id] &&
                            !(
                                savedContent?.profiles?.[id]?.generation
                                    ?.candidate_id === candidateId &&
                                stableString(
                                    savedContent.profiles[id].generation,
                                ) ===
                                    stableString(
                                        workingContent.profiles[id].generation,
                                    )
                            ),
                    ),
                ),
            }))
            .filter((batch) => Object.keys(batch.selections).length > 0);
        educationRelationshipSelections = clone(
            recovery.educationRelationshipSelections ?? [],
        ).filter((selection) => {
            const row = workingContent?.education_relationship_proposals?.find(
                (proposal) =>
                    proposal.pathway === selection.pathway &&
                    proposal.source_namespace === selection.source_namespace &&
                    proposal.source_key === selection.source_key,
            );
            const saved = savedContent?.education_relationship_proposals?.find(
                (proposal) =>
                    proposal.pathway === selection.pathway &&
                    proposal.source_namespace === selection.source_namespace &&
                    proposal.source_key === selection.source_key,
            );
            return (
                row !== undefined && (!saved || row.category !== saved.category)
            );
        });
        manualProfileState = clone(recovery.manualProfileState ?? null);
        manualProfileFormDirty = recovery.manualProfileFormDirty === true;
        educationRelationshipState = clone(
            recovery.educationRelationshipState ?? null,
        );
        educationRelationshipFormDirty =
            recovery.educationRelationshipFormDirty === true;
        saveReason = recovery.saveReason ?? '';
        localEditorEpoch += 1;
        updateWorkingContent(workingContent);
    }

    function presentProtectedSaveRecovery() {
        if (!protectedSaveRecovery || pendingCommand !== null || !revision)
            return;
        const recovery = protectedSaveRecovery;
        protectedSaveRecovery = null;
        if (Number(revision.version) === Number(recovery.baseVersion)) {
            workingContent = applyLocalSaveToLatest(revision.content, recovery);
            restoreLocalRecoveryState(recovery);
            commandNotice =
                'Retained local draft values were recovered. Review them before saving when write access is available.';
            return;
        }
        conflictLocalSave = recovery;
        conflictRevision = clone(revision);
        savedContent = clone(revision.content);
        workingContent = applyLocalSaveToLatest(revision.content, recovery);
        restoreLocalRecoveryState(recovery);
        commandNotice = `Retained local values were based on revision ${recovery.baseVersion}. Review them against current revision ${revision.version}.`;
    }

    function presentConflictLocalSave(
        latestDraft,
        latestRevision,
        preserveWorking = false,
    ) {
        if (!conflictLocalSave || !latestRevision) return;
        const recovery =
            preserveWorking && workingContent !== null
                ? localDraftRecovery()
                : conflictLocalSave;
        draft = latestDraft;
        revision = latestRevision;
        savedContent = clone(latestRevision.content);
        workingContent = applyLocalSaveToLatest(
            latestRevision.content,
            recovery,
        );
        restoreLocalRecoveryState(recovery);
        conflictRevision = clone(latestRevision);
        commandNotice = `Retained local values are shown against current revision ${latestRevision.version}. Review before choosing how to continue.`;
    }

    function isRevision(value) {
        return (
            value &&
            typeof value.revision_identity === 'string' &&
            Number.isInteger(Number(value.version)) &&
            value.content &&
            typeof value.content === 'object'
        );
    }

    function acceptCurrent(data) {
        if (!data || data.status !== 'success') {
            throw new Error(
                'The current draft response could not be confirmed.',
            );
        }
        if (data.draft === null) {
            draft = null;
            revision = null;
            savedContent = null;
            workingContent = null;
            relationshipSources = Array.isArray(data.education_sources)
                ? clone(data.education_sources)
                : null;
            history = [];
            scopeRestored = false;
            return;
        }
        if (typeof data.draft?.draft_identity !== 'string') {
            throw new Error(
                'The current draft response did not include a valid draft identity.',
            );
        }
        if (startReason.trim()) {
            recoveredStartReason = startReason;
            startReason = '';
        }
        relationshipSources = Array.isArray(data.education_sources)
            ? clone(data.education_sources)
            : null;
        draft = data.draft;
        revision = isRevision(data.draft.revision) ? data.draft.revision : null;
        savedContent = revision ? clone(revision.content) : null;
        workingContent = clone(savedContent);
        history = [];
        selectedRevisionIdentity = '';
        inspectedRevision = null;
        restoreReason = '';
        scopeRestored = false;
        if (revision !== null) {
            void loadHistory();
        }
    }

    function clearProtectedDraftState() {
        if (
            savedContent !== null &&
            workingContent !== null &&
            revision !== null &&
            (hasDraftChanges ||
                Boolean(saveReason.trim()) ||
                pendingCommand?.kind === 'save')
        ) {
            protectedSaveRecovery = localDraftRecovery();
        } else if (pendingCommand?.kind === 'save' && pendingCommand.recovery) {
            protectedSaveRecovery = clone(pendingCommand.recovery);
        }
        accessUnavailable = true;
        accessUnavailableMessage =
            'Access to this program and academic cycle is unavailable. Draft content is not shown.';
        writeDenied = true;
        readAccessRechecking = false;
        accessRecheckSequence += 1;
        draft = null;
        revision = null;
        savedContent = null;
        workingContent = null;
        relationshipSources = [];
        stagedEducationIdentities = [];
        pendingProfileGenerations = [];
        educationRelationshipSelections = [];
        resetLocalEditors();
        startReason = '';
        recoveredStartReason = '';
        saveReason = '';
        restoreReason = '';
        history = [];
        historyError = '';
        historyLoading = false;
        selectedRevisionIdentity = '';
        inspectedRevision = null;
        conflictRevision = null;
        conflictError = '';
        commandError = '';
        commandNotice = '';
        scopeRestored = false;
        loading = false;
        protectedStateGeneration += 1;
        requestSequence += 1;
        activeController?.abort();
        scopeSnapshots.delete(scopeIdentity);
        historySequence += 1;
        historyController?.abort();
    }

    async function recheckReadAccessAfterCommandDenial(
        operation,
        commandId,
        enableRetry = false,
        denialStatus = null,
    ) {
        const generation = protectedStateGeneration;
        const checkSequence = ++accessRecheckSequence;
        readAccessRechecking = true;
        try {
            const current = await governanceRequest(endpoint(urls?.current));
            if (
                operation?.scope !== undefined &&
                operation.scope !== scopeIdentity
            )
                return;
            if (
                commandId !== commandSequence ||
                generation !== protectedStateGeneration ||
                checkSequence !== accessRecheckSequence
            )
                return;
            if (enableRetry && operation && pendingCommand !== operation)
                return;
            if (
                current?.status !== 'success' ||
                !canView ||
                accessUnavailable
            ) {
                throw new Error(
                    'The current draft read could not confirm access.',
                );
            }
            writeDenied = !enableRetry || permissions?.edit !== true;
            commandNotice = enableRetry
                ? pendingCommandUncertain
                    ? permissions?.edit === true
                        ? 'Read access confirmed. Retry the exact request to recheck write access and resolve its original outcome.'
                        : 'Read access confirmed. The exact request is retained until edit access is available.'
                    : 'Read access confirmed. Local edits are preserved; write access will be checked on your next command.'
                : pendingCommandUncertain
                  ? 'The earlier command outcome remains uncertain. The exact request is retained until access is restored.'
                  : denialStatus === 401 || denialStatus === 419
                    ? 'The command was rejected because authentication was not confirmed. Read access remains, so local edits are retained.'
                    : 'Write access was denied. Read access remains, so local edits are retained.';
        } catch (failure) {
            if (
                operation?.scope !== undefined &&
                operation.scope !== scopeIdentity
            )
                return;
            if (
                commandId !== commandSequence ||
                generation !== protectedStateGeneration ||
                checkSequence !== accessRecheckSequence
            )
                return;
            if (operation?.kind === 'save' && operation.recovery) {
                protectedSaveRecovery = clone(operation.recovery);
            }
            clearProtectedDraftState();
            accessUnavailableMessage =
                failure?.status === 403
                    ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                    : failure?.status === 401 || failure?.status === 419
                      ? 'Authentication or read access could not be confirmed. Draft content is hidden.'
                      : 'Read access could not be confirmed. Draft content is hidden.';
            commandNotice = pendingCommandUncertain
                ? 'The command outcome remains uncertain. The exact request is retained until access is restored.'
                : failure?.status === 403
                  ? 'The command was denied and draft content was hidden because read access is no longer available.'
                  : 'The command was denied. Read access could not be confirmed, so draft content is hidden.';
        } finally {
            if (checkSequence === accessRecheckSequence) {
                readAccessRechecking = false;
            }
        }
    }

    async function loadCurrent() {
        skipScopeLoad = false;
        const sequence = ++requestSequence;
        activeController?.abort();
        const controller = new AbortController();
        activeController = controller;
        loading = true;
        const commandWasConfirmed = commandError.includes(
            'command was confirmed as revision',
        );
        loadError = '';
        conflictError = '';
        accessUnavailable = false;
        try {
            const response = await governanceRequest(
                endpoint(urls?.current),
                undefined,
                controller.signal,
            );
            if (
                sequence !== requestSequence ||
                controller.signal.aborted ||
                !canView
            )
                return;
            const priorCommandError = commandError;
            acceptCurrent(response);
            if (permissions?.edit === true) {
                writeDenied = false;
            }
            if (conflictLocalSave) {
                presentConflictLocalSave(draft, revision);
            } else {
                presentProtectedSaveRecovery();
            }
            if (commandWasConfirmed) {
                commandError = '';
                commandNotice =
                    'Current server state was refreshed after the confirmed command.';
            }
            if (priorCommandError) {
                commandError = '';
            }
        } catch (failure) {
            if (sequence !== requestSequence || controller.signal.aborted)
                return;
            loadError = governanceError(failure);
            if ([401, 403, 419].includes(failure?.status)) {
                clearProtectedDraftState();
                accessUnavailableMessage =
                    failure?.status === 403
                        ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                        : 'Authentication or read access could not be confirmed. Draft content is hidden.';
                commandNotice = pendingCommandUncertain
                    ? 'The command outcome remains uncertain. The exact request is retained until access is restored.'
                    : '';
                loadError = '';
            }
        } finally {
            if (sequence === requestSequence) {
                loading = false;
            }
        }
    }

    $effect(() => {
        const scope = scopeIdentity;
        const allowed = canView;
        if (scope !== activeScope) {
            if (activeScope !== '') {
                untrack(() => {
                    if (hasUnsavedWork || generationViewState !== null) {
                        scopeSnapshots.set(activeScope, {
                            draft,
                            revision,
                            savedContent: clone(savedContent),
                            workingContent: clone(workingContent),
                            startReason,
                            recoveredStartReason,
                            saveReason,
                            restoreReason,
                            history: clone(history),
                            historyError,
                            pendingCommand,
                            pendingCommandUncertain:
                                pendingCommandUncertain ||
                                (commandBusy && pendingCommand !== null),
                            commandError,
                            conflictRevision,
                            selectedRevisionIdentity,
                            inspectedRevision,
                            workingContentEditEpoch,
                            conflictLocalSave: clone(conflictLocalSave),
                            protectedSaveRecovery: clone(protectedSaveRecovery),
                            stagedEducationIdentities: clone(
                                stagedEducationIdentities,
                            ),
                            relationshipSources: clone(relationshipSources),
                            educationRelationshipSelections: clone(
                                educationRelationshipSelections,
                            ),
                            activeSection,
                            activeDefinition,
                            educationRelationshipState: clone(
                                educationRelationshipState,
                            ),
                            educationRelationshipFormDirty,
                            manualProfileState: clone(manualProfileState),
                            manualProfileFormDirty,
                            pendingProfileGenerations: clone(
                                pendingProfileGenerations,
                            ),
                            generationViewState: clone(generationViewState),
                            requiresReview: hasUnsavedWork,
                        });
                    }
                });
            }
            activeScope = scope;
            defaultsSequence += 1;
            defaultsLoading = false;
            defaultsPreview = null;
            defaultsSources = [];
            defaultsScope = '';
            relationshipSources = null;
            defaultsApplyArmed = false;
            accessRecheckSequence += 1;
            readAccessRechecking = false;
            workingContentEditEpoch = 0;
            commandSequence += 1;
            commandBusy = false;
            commandError = '';
            commandNotice = '';
            writeDenied = false;
            accessUnavailable = false;
            conflictRevision = null;
            conflictError = '';
            loadError = '';
            const snapshot = scopeSnapshots.get(scope);
            if (snapshot) {
                draft = snapshot.draft;
                revision = snapshot.revision;
                savedContent = clone(snapshot.savedContent);
                workingContent = clone(snapshot.workingContent);
                startReason = snapshot.startReason;
                recoveredStartReason = snapshot.recoveredStartReason;
                saveReason = snapshot.saveReason;
                restoreReason = snapshot.restoreReason;
                history = clone(snapshot.history);
                historyError = snapshot.historyError;
                pendingCommand = snapshot.pendingCommand;
                pendingCommandUncertain = snapshot.pendingCommandUncertain;
                commandError = snapshot.commandError;
                conflictRevision = snapshot.conflictRevision;
                selectedRevisionIdentity = snapshot.selectedRevisionIdentity;
                inspectedRevision = snapshot.inspectedRevision;
                workingContentEditEpoch = snapshot.workingContentEditEpoch ?? 0;
                conflictLocalSave = clone(snapshot.conflictLocalSave);
                protectedSaveRecovery = clone(snapshot.protectedSaveRecovery);
                relationshipSources = clone(snapshot.relationshipSources ?? []);
                stagedEducationIdentities = clone(
                    snapshot.stagedEducationIdentities ?? [],
                );
                educationRelationshipSelections = clone(
                    snapshot.educationRelationshipSelections ?? [],
                );
                activeSection = snapshot.activeSection ?? 'definitions';
                activeDefinition = snapshot.activeDefinition ?? 'aptitude';
                educationRelationshipState = clone(
                    snapshot.educationRelationshipState ?? null,
                );
                educationRelationshipFormDirty =
                    snapshot.educationRelationshipFormDirty ?? false;
                manualProfileState = clone(snapshot.manualProfileState);
                manualProfileFormDirty =
                    snapshot.manualProfileFormDirty ?? false;
                pendingProfileGenerations = clone(
                    snapshot.pendingProfileGenerations ?? [],
                );
                generationViewState = clone(snapshot.generationViewState);
                scopeSnapshots.delete(scope);
                scopeRestored = snapshot.requiresReview !== false;
                skipScopeLoad = scopeRestored;
                commandNotice = scopeRestored
                    ? 'Restored this program and cycle’s local workspace. Review current server state before continuing if another editor may have changed it.'
                    : 'Restored this course’s local generation settings.';
                loading = false;
            } else {
                pendingCommand = null;
                pendingCommandUncertain = false;
                workingContentEditEpoch = 0;
                conflictLocalSave = null;
                protectedSaveRecovery = null;
                draft = null;
                revision = null;
                savedContent = null;
                workingContent = null;
                relationshipSources = null;
                startReason = '';
                recoveredStartReason = '';
                saveReason = '';
                restoreReason = '';
                stagedEducationIdentities = [];
                educationRelationshipSelections = [];
                activeSection = 'definitions';
                activeDefinition = 'aptitude';
                educationRelationshipState = null;
                educationRelationshipFormDirty = false;
                manualProfileState = null;
                manualProfileFormDirty = false;
                pendingProfileGenerations = [];
                generationViewState = null;
                history = [];
                historyError = '';
                selectedRevisionIdentity = '';
                inspectedRevision = null;
                historyLoading = false;
                scopeRestored = false;
                skipScopeLoad = false;
            }
            manualProfileScope = scope;
        }
        if (!allowed) {
            if (!accessUnavailable) {
                clearProtectedDraftState();
            }
            loading = false;
            return;
        }
        if (!skipScopeLoad) {
            untrack(() => {
                void loadCurrent();
            });
        }
        return () => {
            requestSequence += 1;
            activeController?.abort();
            historySequence += 1;
            historyController?.abort();
        };
    });

    $effect(() => {
        const state = {
            scope: scopeIdentity,
            dirty: hasDraftChanges,
            unsaved: hasUnsavedWork,
            busy: commandBusy,
            pending: pendingCommand !== null,
        };
        onstatechange(state);
        if (!state.unsaved) {
            return;
        }
        const warn = (event) => {
            event.preventDefault();
            event.returnValue = '';
        };
        window.addEventListener('beforeunload', warn);
        return () => window.removeEventListener('beforeunload', warn);
    });

    function currentRevisionFrom(data) {
        if (
            data?.status !== 'success' ||
            typeof data.draft?.draft_identity !== 'string' ||
            !isRevision(data.draft.revision)
        ) {
            throw new Error(
                'The current draft revision could not be confirmed.',
            );
        }
        return { draft: data.draft, revision: data.draft.revision };
    }

    async function loadConflictRevision() {
        const scope = scopeIdentity;
        const generation = protectedStateGeneration;
        conflictError = '';
        try {
            const current = await governanceRequest(endpoint(urls?.current));
            if (
                scope !== scopeIdentity ||
                generation !== protectedStateGeneration ||
                !canView ||
                accessUnavailable
            )
                return;
            if (draft === null && workingContent === null) {
                acceptCurrent(current);
                const hasSaveRecovery =
                    conflictLocalSave !== null ||
                    protectedSaveRecovery !== null;
                if (conflictLocalSave) {
                    presentConflictLocalSave(draft, revision);
                } else {
                    presentProtectedSaveRecovery();
                }
                commandError = '';
                conflictError = '';
                if (!hasSaveRecovery) {
                    commandNotice =
                        draft === null
                            ? 'Current state was refreshed; no draft currently exists.'
                            : 'A draft created by another editor is now loaded.';
                }
                return;
            }
            const latest = currentRevisionFrom(current);
            relationshipSources = Array.isArray(current.education_sources)
                ? clone(current.education_sources)
                : [];
            draft = latest.draft;
            revision = latest.revision;
            if (conflictLocalSave) {
                presentConflictLocalSave(latest.draft, latest.revision, true);
            } else {
                conflictRevision = latest.revision;
            }
        } catch (failure) {
            if (
                scope !== scopeIdentity ||
                generation !== protectedStateGeneration ||
                !canView ||
                accessUnavailable
            )
                return;
            conflictRevision = null;
            conflictError = governanceError(failure);
            if ([401, 403, 419].includes(failure?.status)) {
                clearProtectedDraftState();
                conflictError = '';
                accessUnavailableMessage =
                    failure?.status === 403
                        ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                        : 'Authentication or read access could not be confirmed. Draft content is hidden.';
            }
        }
    }

    function useCurrentRevision() {
        if (!conflictRevision) return;
        draft = {
            ...(draft ?? {}),
            draft_identity: conflictRevision.draft_identity,
            current_version: conflictRevision.version,
        };
        revision = conflictRevision;
        savedContent = clone(conflictRevision.content);
        workingContent = clone(conflictRevision.content);
        stagedEducationIdentities = [];
        pendingProfileGenerations = [];
        educationRelationshipSelections = [];
        resetLocalEditors();
        workingContentEditEpoch += 1;
        conflictRevision = null;
        conflictLocalSave = null;
        protectedSaveRecovery = null;
        conflictError = '';
        commandError = '';
        scopeRestored = false;
        commandNotice =
            'Current server values loaded. Local edits were discarded by your choice.';
        void loadHistory();
    }

    function keepLocalAgainstCurrent() {
        if (!conflictRevision) return;
        const latestContent = applyLocalSaveToLatest(conflictRevision.content, {
            baseContent: savedContent,
            submittedContent: workingContent,
        });
        for (const id of removedEditedProfileIds) {
            delete latestContent.profiles[id];
            if (latestContent.synthetic_context?.profiles)
                delete latestContent.synthetic_context.profiles[id];
        }
        draft = {
            ...(draft ?? {}),
            draft_identity: conflictRevision.draft_identity,
            current_version: conflictRevision.version,
        };
        revision = conflictRevision;
        savedContent = clone(conflictRevision.content);
        updateWorkingContent(latestContent);
        const captured =
            conflictRevision.content?.unreviewed_education_identities ?? [];
        stagedEducationIdentities = stagedEducationIdentities.filter(
            (selection) =>
                !captured.some(
                    (item) =>
                        item.pathway === selection.pathway &&
                        Number(item.source_entry_id) ===
                            Number(selection.source_entry_id) &&
                        Number(item.source_entry_version) ===
                            Number(selection.expected_entry_version),
                ),
        );
        workingContentEditEpoch += 1;
        conflictRevision = null;
        conflictLocalSave = null;
        protectedSaveRecovery = null;
        conflictError = '';
        commandError = '';
        scopeRestored = false;
        commandNotice = `You chose to keep local edits against revision ${revision.version}. Review them before saving.`;
        void loadHistory();
    }

    async function reconcileCommand(operation, receipt) {
        const generation = protectedStateGeneration;
        const current = await governanceRequest(endpoint(urls?.current));
        if (
            operation.scope !== scopeIdentity ||
            generation !== protectedStateGeneration ||
            !canView ||
            accessUnavailable
        )
            return;
        const latest = currentRevisionFrom(current);
        if (Number(latest.revision.version) < Number(receipt.version)) {
            throw new Error(
                'The current read is older than the confirmed command receipt. Refresh before continuing.',
            );
        }
        const hasPostSubmitEdits =
            operation.workingContentEditEpoch !== workingContentEditEpoch;
        draft = latest.draft;
        revision = latest.revision;
        savedContent = clone(latest.revision.content);
        if (
            operation.kind === 'restore' ||
            operation.kind === 'start' ||
            (operation.kind === 'save' && !hasPostSubmitEdits)
        ) {
            workingContent = clone(latest.revision.content);
        }
        if (operation.kind === 'save' || operation.kind === 'restore') {
            stagedEducationIdentities = [];
            pendingProfileGenerations = [];
            educationRelationshipSelections =
                hasPostSubmitEdits && operation.kind === 'save'
                    ? educationRelationshipSelections.filter((selection) =>
                          workingContent?.education_relationship_proposals?.some(
                              (row) =>
                                  row.pathway === selection.pathway &&
                                  row.source_namespace ===
                                      selection.source_namespace &&
                                  row.source_key === selection.source_key &&
                                  row.category !==
                                      (
                                          latest.revision.content
                                              ?.education_relationship_proposals ??
                                          []
                                      ).find(
                                          (saved) =>
                                              saved.pathway === row.pathway &&
                                              saved.source_namespace ===
                                                  row.source_namespace &&
                                              saved.source_key ===
                                                  row.source_key,
                                      )?.category,
                          ),
                      )
                    : [];
        }
        saveReason = '';
        startReason = '';
        conflictRevision = null;
        scopeRestored = false;
        history = [];
        historyError = '';
        selectedRevisionIdentity = '';
        inspectedRevision = null;
        restoreReason = '';
        if (latest.revision.revision_identity === receipt.revision_identity) {
            commandNotice = `Revision ${latest.revision.version} is current.`;
        } else {
            commandNotice = `Your command was confirmed as revision ${receipt.version}; a newer revision ${latest.revision.version} is current.`;
        }
        void loadHistory();
    }

    async function sendOperation(operation) {
        const commandId = ++commandSequence;
        const retryingUncertainCommand =
            pendingCommandUncertain && pendingCommand === operation;
        commandBusy = true;
        commandError = '';
        commandNotice = '';
        try {
            const response = await governanceRequest(
                operation.url,
                operation.payload,
            );
            if (
                operation.scope !== scopeIdentity ||
                commandId !== commandSequence
            )
                return;
            if (
                response?.status !== 'success' ||
                !isRevision(response.revision)
            ) {
                throw new Error(
                    'The server response could not confirm this draft change. Retry the same request.',
                );
            }
            startReason = '';
            saveReason = '';
            restoreReason = '';
            selectedRevisionIdentity = '';
            pendingCommand = null;
            pendingCommandUncertain = false;
            if (operation.kind === 'save' || operation.kind === 'restore') {
                stagedEducationIdentities = [];
                pendingProfileGenerations = [];
            }
            if (operation.kind === 'save') {
                protectedSaveRecovery = null;
                conflictLocalSave = null;
            }
            try {
                await reconcileCommand(operation, response.revision);
            } catch (failure) {
                if (
                    operation.scope !== scopeIdentity ||
                    commandId !== commandSequence
                )
                    return;
                if ([401, 403, 419].includes(failure?.status)) {
                    clearProtectedDraftState();
                    commandError = '';
                    conflictError = '';
                    accessUnavailableMessage =
                        failure?.status === 403
                            ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                            : 'Authentication or read access could not be confirmed. Draft content is hidden.';
                    commandNotice = `Command confirmed as revision ${response.revision.version}. Draft content is hidden until read access is confirmed.`;
                } else {
                    const message = `The command was confirmed as revision ${response.revision.version}, but current state could not be refreshed: ${governanceError(failure)}`;
                    commandError = message;
                    conflictRevision = null;
                    conflictError = message;
                }
            }
        } catch (failure) {
            if (
                operation.scope !== scopeIdentity ||
                commandId !== commandSequence
            )
                return;
            if (
                failure?.status === 409 &&
                failure?.conflictCode === 'draft_version_changed'
            ) {
                pendingCommand = null;
                pendingCommandUncertain = false;
                const recovery = operation.recovery ?? protectedSaveRecovery;
                if (operation.kind === 'save' && recovery) {
                    conflictLocalSave = clone(recovery);
                    protectedSaveRecovery = null;
                }
                commandError =
                    'A newer revision was saved by another editor. Review the current server revision before choosing how to continue.';
                await loadConflictRevision();
            } else {
                const authenticationRejected =
                    failure?.status === 401 || failure?.status === 419;
                const retainUncertainCommand =
                    retryingUncertainCommand &&
                    [401, 403, 419].includes(failure?.status);
                commandError = governanceError(failure);
                if (isUncertainCommandOutcome(failure)) {
                    pendingCommand = operation;
                    pendingCommandUncertain = true;
                    commandError = `${commandError} The outcome is uncertain. Retry this exact request before starting another change.`;
                } else if (retainUncertainCommand) {
                    pendingCommand = operation;
                    pendingCommandUncertain = true;
                    commandError = `${commandError} The earlier outcome remains uncertain. The exact request is retained until access is restored.`;
                } else {
                    pendingCommand = null;
                    pendingCommandUncertain = false;
                }
                if (authenticationRejected || failure?.status === 403) {
                    await recheckReadAccessAfterCommandDenial(
                        operation,
                        commandId,
                        false,
                        failure?.status,
                    );
                }
            }
        } finally {
            if (commandId === commandSequence) {
                commandBusy = false;
            }
        }
    }

    function beginOperation(kind, url, payload) {
        const operation = {
            kind,
            scope: scopeIdentity,
            url,
            payload: { ...payload, idempotency_key: newIdempotencyKey() },
            workingContentEditEpoch,
        };
        if (kind === 'save') {
            operation.recovery = localDraftRecovery();
        }
        pendingCommand = operation;
        pendingCommandUncertain = false;
        void sendOperation(operation);
    }

    async function loadStartingProposal() {
        if (
            !canView ||
            !urls?.defaults ||
            defaultsLoading ||
            commandBusy ||
            pendingCommand !== null
        )
            return;
        const scope = scopeIdentity;
        const sequence = ++defaultsSequence;
        defaultsLoading = true;
        defaultsError = '';
        defaultsApplyArmed = false;
        try {
            const response = await governanceRequest(endpoint(urls.defaults));
            if (
                sequence !== defaultsSequence ||
                scope !== scopeIdentity ||
                !canView ||
                accessUnavailable
            )
                return;
            const proposal = response?.proposal;
            if (
                response?.version !== 'unreviewed-cmi-default-proposal-v1' ||
                !proposal?.draft_proposal ||
                !proposal?.categories ||
                !proposal?.weights ||
                !Array.isArray(proposal?.education_relationship_proposals) ||
                !Array.isArray(response?.education_sources)
            ) {
                throw new Error(
                    'The starting proposal response was incomplete or not recognized.',
                );
            }
            defaultsSources = clone(response.education_sources);
            defaultsPreview = clone(proposal);
            defaultsScope = scope;
        } catch (failure) {
            if (sequence === defaultsSequence && scope === scopeIdentity) {
                defaultsError = governanceError(failure);
                defaultsPreview = null;
                defaultsScope = '';
            }
        } finally {
            if (sequence === defaultsSequence) defaultsLoading = false;
        }
    }

    function applyStartingProposal() {
        if (
            !canEdit ||
            !defaultsPreview ||
            defaultsScope !== scopeIdentity ||
            commandBusy ||
            pendingCommand !== null ||
            conflictRevision ||
            conflictLocalSave
        )
            return;
        if (!defaultsApplyArmed) {
            defaultsApplyArmed = true;
            return;
        }
        updateWorkingContent({
            ...workingContent,
            categories: clone(defaultsPreview.categories),
            weights: clone(defaultsPreview.weights),
            draft_proposal: clone(defaultsPreview.draft_proposal),
            education_relationship_proposals: clone(
                defaultsPreview.education_relationship_proposals,
            ),
            ...(workingContent?.synthetic_context
                ? {
                      synthetic_context: {
                          ...clone(workingContent.synthetic_context),
                          definition: CMI_DEFINITION,
                      },
                  }
                : {}),
        });
        relationshipSources = clone(defaultsSources);
        workingContentEditEpoch += 1;
        defaultsApplyArmed = false;
        commandNotice =
            'Unreviewed proposal applied to this local draft only. Review and use the ordinary course Save to create a revision.';
    }

    function submitStart(event) {
        event.preventDefault();
        const reason = startReason.trim();
        if (!canEdit || !reason || pendingCommand || commandBusy) return;
        beginOperation('start', endpoint(urls?.start), { reason });
    }

    function submitSave(event) {
        event.preventDefault();
        if (
            !canEdit ||
            !draft ||
            !revision ||
            manualProfileFormDirty ||
            educationRelationshipFormDirty ||
            (!isDirty && stagedEducationIdentities.length === 0) ||
            pendingCommand ||
            commandBusy ||
            conflictRevision ||
            conflictLocalSave
        )
            return;
        beginOperation('save', endpoint(urls?.save), {
            content: clone(workingContent),
            expected_version: Number(revision.version),
            reason: saveReason.trim(),
            pending_education_identities: clone(stagedEducationIdentities),
            pending_profile_generations: clone(pendingProfileGenerations),
            education_relationship_selections: clone(
                educationRelationshipSelections,
            ),
        });
    }

    function resetLocalEditors() {
        manualProfileState = null;
        manualProfileFormDirty = false;
        educationRelationshipState = null;
        educationRelationshipFormDirty = false;
        generationViewState = null;
        untrack(() => {
            localEditorEpoch += 1;
        });
    }

    function updateManualProfileState(state) {
        manualProfileState = state.state;
        manualProfileFormDirty = state.dirty;
    }

    function updateEducationRelationshipState({ state, dirty }) {
        educationRelationshipState = state;
        educationRelationshipFormDirty = dirty;
    }

    function selectDefinition(event, index) {
        const step =
            event.key === 'ArrowRight' ? 1 : event.key === 'ArrowLeft' ? -1 : 0;
        if (!step && !['Home', 'End'].includes(event.key)) return;
        event.preventDefault();
        const next =
            event.key === 'Home'
                ? 0
                : event.key === 'End'
                  ? definitions.length - 1
                  : (index + step + definitions.length) % definitions.length;
        activeDefinition = definitions[next].key;
        event.currentTarget.parentElement
            .querySelectorAll('[role="tab"]')
            [next]?.focus();
    }

    function updateWorkingContent(content) {
        const profiles = content?.profiles ?? {};
        pendingProfileGenerations = pendingProfileGenerations
            .map((batch) => ({
                ...batch,
                selections: Object.fromEntries(
                    Object.entries(batch.selections).filter(([id]) =>
                        Object.hasOwn(profiles, id),
                    ),
                ),
            }))
            .filter((batch) => Object.keys(batch.selections).length > 0);
        let next = content;
        if (next?.synthetic_context) {
            next = {
                ...next,
                synthetic_context: {
                    ...next.synthetic_context,
                    profiles: Object.fromEntries(
                        Object.entries(
                            next.synthetic_context.profiles ?? {},
                        ).filter(([id]) => Object.hasOwn(profiles, id)),
                    ),
                },
            };
            if (
                !savedContent?.synthetic_context &&
                Object.keys(next.synthetic_context.profiles).length === 0
            ) {
                delete next.synthetic_context;
            }
        }
        if (
            pendingProfileGenerations.length === 0 &&
            !savedContent?.synthetic_generation &&
            next?.synthetic_generation
        ) {
            next = { ...next };
            delete next.synthetic_generation;
        }
        if (
            Object.keys(profiles).length === 0 &&
            Object.hasOwn(next ?? {}, 'profiles')
        ) {
            if (!Object.hasOwn(savedContent ?? {}, 'profiles')) {
                next = { ...next };
                delete next.profiles;
            } else if (Object.keys(savedContent.profiles ?? {}).length === 0) {
                next = { ...next, profiles: clone(savedContent.profiles) };
            }
        }
        workingContent = next;
        workingContentEditEpoch += 1;
    }

    function updateGenerationViewState({ state }) {
        generationViewState = state;
    }

    async function fetchGenerationPreview(request, signal) {
        const scope = scopeIdentity;
        const generation = protectedStateGeneration;
        try {
            const result = await governanceRequest(
                endpoint(urls?.generationPreview),
                request,
                signal,
            );
            if (
                scope !== scopeIdentity ||
                generation !== protectedStateGeneration ||
                !canView ||
                accessUnavailable
            ) {
                throw new Error('The selected course or access changed.');
            }
            if (
                result?.status !== 'success' ||
                result.generator_identity !== 'synthetic-quarter-v1' ||
                result.source?.revision_identity !==
                    request.source_revision_identity ||
                result.source?.draft_identity !== draft?.draft_identity ||
                typeof result.source?.content_sha256 !== 'string' ||
                !/^[0-9a-f]{64}$/.test(result.source.content_sha256) ||
                !Array.isArray(result.candidates) ||
                !Array.isArray(result.settings?.mixed_patterns) ||
                result.candidate_count !== result.candidates.length ||
                result.candidate_count !==
                    12 + 3 * result.settings.mixed_patterns.length
            ) {
                throw new Error(
                    'The saved-source generation preview could not be confirmed.',
                );
            }
            return result;
        } catch (failure) {
            if (
                scope === scopeIdentity &&
                generation === protectedStateGeneration &&
                [401, 403, 419].includes(failure?.status)
            ) {
                clearProtectedDraftState();
                accessUnavailableMessage =
                    'Access to this course is unavailable. Preview content is hidden.';
            }
            throw failure;
        }
    }

    function addGeneratedProfiles({ preview, candidateIds }) {
        if (
            !canEdit ||
            commandBusy ||
            pendingCommand ||
            manualProfileFormDirty ||
            conflictRevision ||
            scopeRestored ||
            generationSourceDirty ||
            !revision ||
            preview?.source?.revision_identity !== revision.revision_identity ||
            preview?.source?.draft_identity !== draft?.draft_identity ||
            preview?.generator_identity !== 'synthetic-quarter-v1'
        ) {
            commandError =
                'Review the current saved course before adding synthetic proposals.';
            return false;
        }
        if (
            !Array.isArray(candidateIds) ||
            candidateIds.length === 0 ||
            new Set(candidateIds).size !== candidateIds.length
        ) {
            commandError = 'Select distinct complete proposals before adding.';
            return false;
        }
        const candidates = new Map(
            (preview.candidates ?? []).map((candidate) => [
                candidate.candidate_id,
                candidate,
            ]),
        );
        const selected = candidateIds.map((id) => candidates.get(id));
        if (
            selected.some(
                (candidate) =>
                    !candidate?.can_add ||
                    existingGeneratedCandidateIds.includes(
                        candidate.candidate_id,
                    ) ||
                    candidate.generation?.candidate_id !==
                        candidate.candidate_id ||
                    candidate.generation?.source_revision_identity !==
                        preview.source.revision_identity ||
                    candidate.generation?.source_content_sha256 !==
                        preview.source.content_sha256,
            )
        ) {
            commandError =
                'A selected proposal is incomplete, already present or no longer matches its preview.';
            return false;
        }
        const profiles = { ...(workingContent?.profiles ?? {}) };
        const selections = {};
        for (const candidate of selected) {
            const id = crypto.randomUUID().toLowerCase();
            if (Object.hasOwn(profiles, id)) {
                commandError =
                    'A distinct profile identity could not be allocated. Retry adding the proposals.';
                return false;
            }
            profiles[id] = {
                name: candidate.name,
                values: clone(candidate.values),
                target_y: candidate.target_y,
                generation: clone(candidate.generation),
            };
            selections[id] = candidate.candidate_id;
        }
        pendingProfileGenerations = [
            ...pendingProfileGenerations,
            {
                source_revision_identity: preview.source.revision_identity,
                settings: clone(preview.settings),
                selections,
            },
        ];
        updateWorkingContent({
            ...workingContent,
            profiles,
            synthetic_generation: 'synthetic-quarter-v1',
        });
        commandError = '';
        commandNotice = `${selected.length} synthetic proposals added locally. Save the course draft to commit them.`;
        return true;
    }

    async function fetchEducationSources({
        pathway,
        cursor,
        search = '',
        discipline_code = '',
        qualification_level = '',
        assignment = '',
    }) {
        const scope = scopeIdentity;
        const generation = protectedStateGeneration;
        const params = new URLSearchParams({ pathway });
        if (cursor !== null) params.set('after', String(cursor));
        if (search) params.set('search', search);
        if (discipline_code) params.set('discipline_code', discipline_code);
        if (qualification_level)
            params.set('qualification_level', qualification_level);
        if (assignment) params.set('assignment', assignment);
        try {
            const page = await governanceRequest(
                `${endpoint(urls?.sources)}?${params}`,
            );
            if (
                scope !== scopeIdentity ||
                !canView ||
                accessUnavailable ||
                generation !== protectedStateGeneration
            ) {
                throw new Error('The selected scope or access changed.');
            }
            return page;
        } catch (failure) {
            if (
                scope === scopeIdentity &&
                generation === protectedStateGeneration &&
                [401, 403, 419].includes(failure?.status)
            ) {
                clearProtectedDraftState();
                accessUnavailableMessage =
                    failure?.status === 403
                        ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                        : 'Authentication or read access could not be confirmed. Draft content is hidden.';
                commandNotice = pendingCommandUncertain
                    ? 'The command outcome remains uncertain. The exact request is retained until access is restored.'
                    : '';
            }
            throw failure;
        }
    }
    /**
     * @param {{ pathway: 'new' | 'transferee', cursor: number | null, search: string, discipline_code: string, qualification_level: string, assignment: 'all' | 'assigned' | 'unassigned' }} request
     */
    async function fetchRelationshipSources({
        pathway,
        cursor,
        search,
        discipline_code,
        qualification_level,
        assignment,
    }) {
        const scope = scopeIdentity;
        const generation = protectedStateGeneration;
        const page = await fetchEducationSources({
            pathway: pathway === 'new' ? 'strands' : 'previous_courses',
            cursor,
            search,
            discipline_code,
            qualification_level,
            assignment,
        });
        if (
            scope !== scopeIdentity ||
            !canView ||
            accessUnavailable ||
            generation !== protectedStateGeneration
        ) {
            throw new Error('The selected scope or access changed.');
        }
        return {
            ...page,
            items: (page.items ?? []).map((item) => ({
                ...item,
                pathway,
                active: true,
            })),
        };
    }
    async function refreshEducationSourceFreshness() {
        const scope = scopeIdentity;
        const generation = protectedStateGeneration;
        const commandGeneration = commandSequence;
        const freshnessSequence = ++educationFreshnessSequence;
        try {
            const current = await governanceRequest(endpoint(urls?.current));
            if (
                scope !== scopeIdentity ||
                generation !== protectedStateGeneration ||
                !canView ||
                accessUnavailable
            ) {
                throw new Error('The selected scope or access changed.');
            }
            if (
                current?.status !== 'success' ||
                !current.draft ||
                !isRevision(current.draft.revision)
            ) {
                throw new Error(
                    'Current source freshness could not be confirmed.',
                );
            }
            if (
                freshnessSequence !== educationFreshnessSequence ||
                commandGeneration !== commandSequence ||
                Number(current.draft.revision.version) <
                    Number(revision?.version)
            )
                return;
            const latestRevision = current.draft.revision;
            draft = {
                ...draft,
                education_source_freshness:
                    current.draft.education_source_freshness ?? [],
            };
            if (Number(latestRevision.version) > Number(revision?.version)) {
                conflictRevision = latestRevision;
                commandError =
                    'A newer draft revision exists. Resolve the draft conflict before saving staged selections.';
            }
        } catch (failure) {
            if (
                scope === scopeIdentity &&
                generation === protectedStateGeneration &&
                [401, 403, 419].includes(failure?.status)
            ) {
                clearProtectedDraftState();
                accessUnavailableMessage =
                    failure?.status === 403
                        ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                        : 'Authentication or read access could not be confirmed. Draft content is hidden.';
            }
            throw failure;
        }
    }

    function stageEducationIdentity(pathway, source) {
        if (
            !canEdit ||
            !draft ||
            !revision ||
            pendingCommand ||
            commandBusy ||
            conflictRevision ||
            scopeRestored
        )
            return;
        stagedEducationIdentities = [
            ...stagedEducationIdentities.filter(
                (item) =>
                    item.pathway !== pathway ||
                    item.source_entry_id !== Number(source.id),
            ),
            {
                pathway,
                source_entry_id: Number(source.id),
                expected_entry_version: Number(source.version),
            },
        ];
        commandError = '';
        commandNotice =
            'Source selection staged locally. Save the draft to commit it.';
    }

    function removeStagedEducationIdentity(pathway, sourceEntryId) {
        if (commandBusy || pendingCommand || !canEdit) return;
        stagedEducationIdentities = stagedEducationIdentities.filter(
            (item) =>
                item.pathway !== pathway ||
                item.source_entry_id !== sourceEntryId,
        );
    }

    function retryPending() {
        if (!pendingCommand || commandBusy || !canEdit) return;
        void sendOperation(pendingCommand);
    }

    function recheckWriteAccess() {
        if (!writeDenied || readAccessRechecking || commandBusy) return;
        const operation = pendingCommandUncertain ? pendingCommand : null;
        void recheckReadAccessAfterCommandDenial(
            operation,
            commandSequence,
            true,
        );
    }

    async function loadHistory() {
        if (!canView || !draft?.draft_identity) return;
        const sequence = ++historySequence;
        historyController?.abort();
        const controller = new AbortController();
        historyController = controller;
        historyLoading = true;
        historyError = '';
        try {
            const response = await governanceRequest(
                endpoint(urls?.history, draft.draft_identity),
                undefined,
                controller.signal,
            );
            if (sequence !== historySequence || !canView || accessUnavailable)
                return;
            if (
                response?.status !== 'success' ||
                response.draft_identity !== draft.draft_identity ||
                !Array.isArray(response.revisions)
            ) {
                throw new Error('Draft history could not be confirmed.');
            }
            history = response.revisions.filter(isRevision);
        } catch (failure) {
            if (
                sequence !== historySequence ||
                controller.signal.aborted ||
                !canView ||
                accessUnavailable
            )
                return;
            historyError = governanceError(failure);
            if ([401, 403, 419].includes(failure?.status)) {
                clearProtectedDraftState();
                accessUnavailableMessage =
                    failure?.status === 403
                        ? 'Access to this program and academic cycle is unavailable. Draft content is not shown.'
                        : 'Authentication or read access could not be confirmed. Draft content is hidden.';
                commandNotice = pendingCommandUncertain
                    ? 'The command outcome remains uncertain. The exact request is retained until access is restored.'
                    : '';
            }
        } finally {
            if (sequence === historySequence) historyLoading = false;
        }
    }

    function selectRevision(item) {
        selectedRevisionIdentity = item.revision_identity;
        inspectedRevision = item;
        restoreReason = '';
        commandError = '';
        commandNotice = '';
    }

    function inspectRevision(item) {
        inspectedRevision = item;
    }

    function discardLocalEdits() {
        if (savedContent === null) return;
        workingContent = clone(savedContent);
        workingContentEditEpoch += 1;
        stagedEducationIdentities = [];
        pendingProfileGenerations = [];
        resetLocalEditors();
        conflictLocalSave = null;
        protectedSaveRecovery = null;
        saveReason = '';
        commandError = '';
        commandNotice =
            'Unsaved local edits and staged source selections were discarded.';
    }

    function discardLocalWork() {
        workingContent = savedContent === null ? null : clone(savedContent);
        workingContentEditEpoch += 1;
        stagedEducationIdentities = [];
        pendingProfileGenerations = [];
        resetLocalEditors();
        conflictLocalSave = null;
        protectedSaveRecovery = null;
        startReason = '';
        recoveredStartReason = '';
        saveReason = '';
        restoreReason = '';
        selectedRevisionIdentity = '';
        inspectedRevision = null;
        conflictRevision = null;
        conflictError = '';
        commandError = '';
        commandNotice =
            'Unsaved local work was discarded on this device. No server request was sent.';
    }

    function dismissRecoveredStartReason() {
        recoveredStartReason = '';
        commandNotice = 'The unsubmitted start reason was discarded locally.';
    }

    function submitRestore(event) {
        event.preventDefault();
        const reason = restoreReason.trim();
        if (
            !canEdit ||
            !draft ||
            !revision ||
            !selectedRevisionIdentity ||
            !reason ||
            pendingCommand ||
            commandBusy ||
            conflictRevision
        )
            return;
        if (hasDraftChanges) {
            commandError =
                'Save or explicitly discard unsaved changes before restoring a historical revision.';
            return;
        }
        beginOperation(
            'restore',
            endpoint(urls?.restore, draft.draft_identity),
            {
                source_revision_identity: selectedRevisionIdentity,
                expected_version: Number(revision.version),
                reason,
            },
        );
    }

    function formatDate(value) {
        if (!value) return 'Time unavailable';
        const date = new Date(value);
        return Number.isNaN(date.getTime())
            ? 'Time unavailable'
            : new Intl.DateTimeFormat(undefined, {
                  dateStyle: 'medium',
                  timeStyle: 'short',
              }).format(date);
    }
    function capturedIdentityIdentifier(identity) {
        const crosswalk = identity?.snapshot?.crosswalk;
        return crosswalk
            ? `${crosswalk.source_namespace}:${crosswalk.source_key} · catalog #${identity.source_entry_id} · v${identity.source_entry_version}`
            : `catalog #${identity?.source_entry_id ?? 'unknown'} · v${identity?.source_entry_version ?? 'unknown'}`;
    }

    function capturedPathwayLabel(identity) {
        return identity?.pathway === 'strands'
            ? 'SHS strands and tracks'
            : 'Previous college courses';
    }
    function updateEducationRelationships(proposals, selections = []) {
        if (
            !canEdit ||
            commandBusy ||
            pendingCommand !== null ||
            conflictRevision !== null ||
            !workingContent
        )
            return;
        const existingPins = new Map(
            educationRelationshipSelections.map((selection) => [
                `${selection.pathway}\0${selection.source_namespace}\0${selection.source_key}`,
                selection,
            ]),
        );
        for (const selection of selections) {
            existingPins.set(
                `${selection.pathway}\0${selection.source_namespace}\0${selection.source_key}`,
                selection,
            );
        }
        const savedRows = savedContent?.education_relationship_proposals ?? [];
        const proposalByIdentity = new Map(
            proposals.map((row) => [
                `${row.pathway}\0${row.source_namespace}\0${row.source_key}`,
                row,
            ]),
        );
        educationRelationshipSelections = [...existingPins.entries()]
            .filter(([identity]) => {
                const proposal = proposalByIdentity.get(identity);
                const saved = savedRows.find(
                    (row) =>
                        `${row.pathway}\0${row.source_namespace}\0${row.source_key}` ===
                        identity,
                );
                return (
                    proposal !== undefined &&
                    (!saved || proposal.category !== saved.category)
                );
            })
            .map(([, selection]) => selection);
        updateWorkingContent({
            ...workingContent,
            education_relationship_proposals: clone(proposals),
        });
    }
</script>

<section
    class="min-w-0 space-y-5 [&_button:disabled]:cursor-not-allowed [&_button:disabled]:opacity-50 [&_button:not([role=checkbox])]:min-h-[44px] [&_input:not([type=checkbox])]:min-h-[44px] [&_select]:min-h-[44px] [&_summary]:min-h-[44px]"
    aria-labelledby="successor-draft-heading"
>
    <header class="space-y-1">
        <h2
            id="successor-draft-heading"
            class="text-foreground text-lg font-semibold"
        >
            Course draft
        </h2>
        <p class="text-muted-foreground text-sm">
            {program?.name ?? 'Program'}{cycle?.name ? ` · ${cycle.name}` : ''}.
            Changes remain an unpublished draft.
        </p>
    </header>
    {#if !canEdit && hasUnsavedWork && pendingCommand === null && !commandBusy}
        <div
            class="space-y-2 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4"
            role="status"
        >
            <p class="text-foreground text-sm">
                Write access is unavailable. Unsaved local work can be discarded
                here; no server request will be sent.
            </p>
            <button
                type="button"
                class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                onclick={discardLocalWork}>Discard unsaved local work</button
            >
        </div>
    {/if}

    {#if !canView}
        <p
            class="border-border bg-muted/40 text-muted-foreground rounded-lg border p-4 text-sm"
            role="status"
        >
            You do not have permission to view this draft.
        </p>
    {:else if loading}
        <div
            class="border-border bg-muted/30 text-muted-foreground rounded-lg border p-4 text-sm"
            role="status"
            aria-live="polite"
        >
            Loading the current draft…
        </div>
    {:else if readAccessRechecking}
        <div
            class="border-muted bg-muted/30 text-muted-foreground rounded-lg border p-4 text-sm"
            role="status"
            aria-live="polite"
        >
            Checking current read access. Draft content is hidden until access
            is confirmed.
        </div>
    {:else if accessUnavailable}
        <div
            class="border-destructive/40 bg-destructive/5 text-foreground space-y-2 rounded-lg border p-4 text-sm"
            role="alert"
        >
            <p>{accessUnavailableMessage}</p>
            {#if commandNotice}<p role="status" aria-live="polite">
                    {commandNotice}
                </p>{/if}
            <button
                type="button"
                class="border-input bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                onclick={loadCurrent}
                disabled={loading}>Check access and reload draft</button
            >
        </div>
    {:else if loadError}
        <div
            class="border-destructive/40 bg-destructive/5 space-y-3 rounded-lg border p-4"
            role="alert"
        >
            <p class="text-foreground text-sm">
                Could not load the current draft: {loadError}
            </p>
            {#if commandError}<p class="text-foreground text-sm" role="status">
                    {commandError}
                </p>{/if}
            <button
                type="button"
                class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                onclick={loadCurrent}>Retry loading</button
            >
        </div>
    {:else if draft === null}
        <div class="border-border bg-card space-y-4 rounded-lg border p-4">
            <p class="text-muted-foreground text-sm">
                No successor draft exists for this program and academic cycle.
            </p>
            {#if scopeRestored}
                <p class="text-sm text-amber-900" role="status">
                    This is preserved local form state. Refresh current state
                    before starting a draft.
                </p>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={loadCurrent}
                    disabled={pendingCommand !== null || commandBusy}
                    >Refresh current state</button
                >
            {/if}
            {#if commandNotice}<p
                    class="text-foreground text-sm"
                    role="status"
                    aria-live="polite"
                >
                    {commandNotice}
                </p>{/if}
            {#if commandError}<p
                    class="border-destructive/40 bg-destructive/5 text-foreground rounded-md border p-3 text-sm"
                    role="alert"
                >
                    {commandError}
                </p>{/if}
            {#if conflictError}
                <div
                    class="border-destructive/40 bg-destructive/5 space-y-2 rounded-md border p-3"
                    role="alert"
                >
                    <p class="text-foreground text-sm">
                        Current draft state needs to be refreshed: {conflictError}
                    </p>
                    <button
                        type="button"
                        class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                        onclick={loadCurrent}
                        disabled={commandBusy || pendingCommand !== null}
                        >Retry refresh</button
                    >
                </div>
            {/if}
            {#if pendingCommand && canEdit}
                <div
                    class="flex flex-col gap-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <p class="text-foreground text-sm">
                        The start request has an uncertain outcome. Retry it
                        unchanged to resolve the result.
                    </p>
                    <button
                        type="button"
                        class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                        onclick={retryPending}
                        disabled={commandBusy}>Retry same request</button
                    >
                </div>
            {/if}
            {#if canEdit}
                <form class="space-y-3" onsubmit={submitStart}>
                    <div class="space-y-1">
                        <label
                            class="text-foreground text-sm font-medium"
                            for="successor-draft-start-reason"
                            >Reason for starting the draft <span
                                aria-hidden="true">(required)</span
                            ></label
                        >
                        <textarea
                            id="successor-draft-start-reason"
                            class="border-input bg-background text-foreground focus-visible:ring-ring min-h-24 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            maxlength="500"
                            required
                            bind:value={startReason}
                            disabled={commandBusy || pendingCommand !== null}
                            aria-describedby="successor-draft-start-help"
                        ></textarea>
                        <p
                            id="successor-draft-start-help"
                            class="text-muted-foreground text-xs"
                        >
                            Explain why this draft is being opened. No ranges
                            are prefilled.
                        </p>
                    </div>
                    <button
                        type="submit"
                        class="bg-primary text-primary-foreground focus-visible:ring-ring min-h-11 w-full rounded-md px-4 py-2 text-sm font-semibold focus-visible:ring-2 focus-visible:outline-none sm:w-auto"
                        disabled={!startReason.trim() ||
                            commandBusy ||
                            pendingCommand !== null}>Start draft</button
                    >
                </form>
            {:else}
                <p class="text-muted-foreground text-sm">
                    You have read-only access. A draft can be started by someone
                    with draft-edit permission.
                </p>
            {/if}
        </div>
    {:else if !revision || workingContent === null}
        <div
            class="space-y-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4"
            role="alert"
        >
            <p class="text-foreground text-sm">
                The draft exists, but its current revision could not be loaded.
                No editable values have been assumed.
            </p>
            <button
                type="button"
                class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                onclick={loadCurrent}>Reload current draft</button
            >
        </div>
    {:else}
        <div
            class="border-border bg-muted/30 flex flex-wrap items-center justify-between gap-2 rounded-lg border p-3 text-sm"
        >
            <p>
                <span class="text-foreground font-medium"
                    >Current revision:</span
                > <span class="text-muted-foreground">{revision.version}</span>
            </p>
            {#if workingContent?.draft_proposal?.status === 'unreviewed'}
                <span class="text-muted-foreground text-xs"
                    >Unreviewed proposal</span
                >
            {/if}
            <p class="text-muted-foreground">
                {hasDraftChanges ? 'Unsaved local edits' : 'Up to date'}
            </p>
        </div>

        {#if commandNotice}<p
                class="text-foreground text-sm"
                role="status"
                aria-live="polite"
            >
                {commandNotice}
            </p>{/if}
        {#if commandError}<p
                class="border-destructive/40 bg-destructive/5 text-foreground rounded-md border p-3 text-sm"
                role="alert"
            >
                {commandError}
            </p>{/if}
        {#if recoveredStartReason}
            <div
                class="space-y-2 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4"
                role="status"
            >
                <p class="text-foreground text-sm font-medium">
                    This start reason was entered locally but was not submitted;
                    another editor’s current draft is loaded.
                </p>
                <blockquote
                    class="border-border text-muted-foreground border-s-2 ps-3 text-sm break-words"
                >
                    {recoveredStartReason}
                </blockquote>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={dismissRecoveredStartReason}
                    >Discard retained start reason</button
                >
            </div>
        {/if}
        {#if scopeRestored}
            <div
                class="space-y-2 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4"
                role="status"
            >
                <p class="text-foreground text-sm">
                    Local work for this scope was preserved while you navigated.
                    Its server base may be stale.
                </p>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={loadConflictRevision}
                    >Review current server revision</button
                >
            </div>
        {/if}
        {#if conflictError}
            <div
                class="border-destructive/40 bg-destructive/5 space-y-2 rounded-lg border p-4"
                role="alert"
            >
                <p class="text-foreground text-sm">
                    Could not load the current server revision: {conflictError}
                </p>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={loadConflictRevision}>Retry review</button
                >
            </div>
        {/if}
        {#if conflictRevision}
            <section
                class="space-y-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4"
                aria-labelledby="successor-conflict-heading"
            >
                <div>
                    <h3
                        id="successor-conflict-heading"
                        class="text-foreground font-semibold"
                    >
                        Review current server revision {conflictRevision.version}
                    </h3>
                    <p class="text-muted-foreground text-sm">
                        Your local copy is still shown below. Choose whether to
                        use the server values or deliberately keep local values
                        against this version.
                    </p>
                </div>
                {#if removedEditedProfileIds.length > 0}
                    <div
                        class="border-border bg-card space-y-1 rounded-md border p-3 text-sm"
                        role="alert"
                    >
                        <p>
                            These locally edited profiles were removed from the
                            current server revision. Their retired IDs cannot be
                            restored by Save. Keeping other edits will
                            explicitly discard the local changes to these
                            profiles only:
                        </p>
                        <ul class="list-inside list-disc">
                            {#each removedEditedProfileIds as id (id)}<li>
                                    {workingContent.profiles[id].name ||
                                        'Unnamed profile'}
                                </li>{/each}
                        </ul>
                    </div>
                {/if}
                <div
                    role="region"
                    aria-label={`Current server values for conflict review, revision ${conflictRevision.version}`}
                >
                    <CategoryRangeEditor
                        content={conflictRevision.content}
                        disabled={true}
                        idPrefix="conflict-current"
                    />
                    <GenerationWeightEditor
                        content={conflictRevision.content}
                        syntheticMode={conflictRevision.content
                            ?.synthetic_generation === 'synthetic-quarter-v1'}
                        disabled={true}
                        idPrefix="conflict-weights"
                    />
                    {#if conflictRevision.content?.profiles}
                        <ManualProfileEditor
                            content={conflictRevision.content}
                            readOnly={true}
                            idPrefix="conflict-profiles"
                        />
                    {/if}
                    <section
                        class="border-border bg-card space-y-2 rounded-md border p-3"
                        aria-label={`Captured identity snapshots in server revision ${conflictRevision.version}`}
                    >
                        <h4 class="text-foreground text-sm font-semibold">
                            Captured identity snapshots
                        </h4>
                        {#if (conflictRevision.content?.unreviewed_education_identities ?? []).length > 0}
                            <ul
                                class="divide-border border-border divide-y rounded-md border"
                            >
                                {#each conflictRevision.content.unreviewed_education_identities as identity (`${identity.pathway}:${identity.source_entry_id}`)}
                                    <li class="space-y-1 p-3">
                                        <p
                                            class="text-sm font-medium break-words"
                                        >
                                            {identity.snapshot?.label ??
                                                'Unnamed source'}
                                        </p>
                                        <p
                                            class="text-muted-foreground text-xs break-words"
                                        >
                                            {capturedPathwayLabel(identity)} · {capturedIdentityIdentifier(
                                                identity,
                                            )}
                                        </p>
                                        {#if identity.snapshot?.acronym}<p
                                                class="text-muted-foreground text-xs"
                                            >
                                                {identity.snapshot.acronym}
                                            </p>{/if}
                                        {#if identity.snapshot?.classification}<p
                                                class="text-muted-foreground text-xs"
                                            >
                                                {identity.snapshot
                                                    .classification}
                                            </p>{/if}
                                    </li>
                                {/each}
                            </ul>
                        {:else}
                            <p class="text-muted-foreground text-sm">
                                No captured education identities are present in
                                this revision.
                            </p>
                        {/if}
                    </section>
                </div>
                {#if canEdit}
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <button
                            type="button"
                            class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                            onclick={useCurrentRevision}
                            disabled={pendingCommand !== null || commandBusy}
                            >Use server values and discard local edits</button
                        >
                        <button
                            type="button"
                            class="bg-primary text-primary-foreground focus-visible:ring-ring min-h-11 rounded-md px-4 py-2 text-sm font-semibold focus-visible:ring-2 focus-visible:outline-none"
                            onclick={keepLocalAgainstCurrent}
                            disabled={pendingCommand !== null || commandBusy}
                            >{removedEditedProfileIds.length > 0
                                ? 'Keep other edits; discard changes to removed profiles'
                                : `Keep my local edits against version ${conflictRevision.version}`}</button
                        >
                    </div>
                {/if}
            </section>
        {/if}
        {#if pendingCommand && canEdit}
            <div
                class="flex flex-col gap-3 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-foreground text-sm">
                    A {pendingCommand.kind} request has an uncertain outcome. Retry
                    it unchanged to resolve the result.
                </p>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={retryPending}
                    disabled={commandBusy}>Retry same request</button
                >
            </div>
        {/if}
        {#if writeDenied}
            <div
                class="space-y-2 rounded-lg border border-amber-500/40 bg-amber-500/5 p-4"
                role="status"
            >
                <p class="text-muted-foreground text-sm">
                    Write access is no longer available. Your local edits are
                    retained but cannot be submitted.
                </p>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={recheckWriteAccess}
                    disabled={commandBusy || readAccessRechecking}
                    >Check access and keep local work</button
                >
            </div>
        {/if}

        {#if urls?.defaults && canEdit}
            <details
                class="border-border space-y-3 border-b pb-3"
                aria-labelledby="starting-proposal-heading"
            >
                <summary
                    id="starting-proposal-heading"
                    class="text-foreground min-h-11 cursor-pointer py-2 text-sm font-medium"
                    >Starting defaults</summary
                >
                <p class="text-muted-foreground text-sm">
                    Load an unreviewed proposal to review. Apply changes
                    locally; Save records a revision.
                </p>
                <button
                    type="button"
                    class="border-input bg-background text-foreground focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={loadStartingProposal}
                    disabled={defaultsLoading ||
                        commandBusy ||
                        pendingCommand !== null}
                >
                    {defaultsLoading
                        ? 'Loading proposal…'
                        : defaultsPreview && defaultsScope === scopeIdentity
                          ? 'Refresh starting proposal'
                          : 'Load starting proposal'}
                </button>
                {#if defaultsError}<p
                        class="text-destructive text-sm"
                        role="alert"
                    >
                        {defaultsError}
                    </p>{/if}
                {#if defaultsPreview && defaultsScope === scopeIdentity}
                    <div
                        class="space-y-2 rounded-md border border-amber-500/40 bg-amber-500/5 p-3"
                        aria-label="Unreviewed proposal preview"
                    >
                        <p class="text-foreground text-sm font-semibold">
                            UNREVIEWED · {defaultsPreview.draft_proposal
                                .program_code} · proposal v{defaultsPreview
                                .draft_proposal.version}
                        </p>
                        <p class="text-foreground text-sm">
                            {defaultsPreview.draft_proposal.rationale}
                        </p>
                        <div class="grid gap-3 text-sm sm:grid-cols-2">
                            <div>
                                <p class="text-foreground font-medium">
                                    Sources
                                </p>
                                {#if defaultsPreview.draft_proposal.sources.length}
                                    <ul
                                        class="text-muted-foreground list-inside list-disc break-words"
                                    >
                                        {#each defaultsPreview.draft_proposal.sources as source, index (`${source.url}:${index}`)}
                                            <li>
                                                <a
                                                    class="underline underline-offset-2"
                                                    href={source.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    >{source.title ||
                                                        source.url}</a
                                                >
                                            </li>
                                        {/each}
                                    </ul>
                                {:else}<p class="text-muted-foreground">
                                        No source URLs supplied.
                                    </p>{/if}
                            </div>
                            <div>
                                <p class="text-foreground font-medium">
                                    Assumptions
                                </p>
                                {#if defaultsPreview.draft_proposal.assumptions.length}
                                    <ul
                                        class="text-muted-foreground list-inside list-disc"
                                    >
                                        {#each defaultsPreview.draft_proposal.assumptions as assumption, index (`${assumption}:${index}`)}<li
                                            >
                                                {assumption}
                                            </li>{/each}
                                    </ul>
                                {:else}<p class="text-muted-foreground">
                                        No assumptions supplied.
                                    </p>{/if}
                            </div>
                        </div>
                        <p class="text-muted-foreground text-sm">
                            {defaultsPreview.education_relationship_proposals
                                .length} education relationship proposal(s); exact
                            source-qualified identities and null/unknown categories
                            are retained. Review/edit these alongside the draft before
                            Save.
                        </p>
                        <p class="text-muted-foreground text-xs">
                            Applying replaces local category ranges, generation
                            targets, and relationship proposals; it leaves
                            custom profiles and synthetic context untouched.
                            Proposed weights are draft-generation targets only,
                            never a live weighted score.
                        </p>
                        {#if hasDraftChanges}
                            <p
                                class="text-sm font-medium text-amber-950"
                                role="status"
                            >
                                This draft already has unsaved work. Applying
                                will replace only the proposal-owned sections
                                described above; your custom profiles remain.
                            </p>
                        {/if}
                        {#if defaultsApplyArmed}
                            <p class="text-foreground text-sm" role="status">
                                Confirm local replacement: this will not Save,
                                publish, or activate anything.
                            </p>
                        {/if}
                        <button
                            type="button"
                            class="bg-primary text-primary-foreground focus-visible:ring-ring min-h-11 rounded-md px-4 py-2 text-sm font-semibold focus-visible:ring-2 focus-visible:outline-none"
                            onclick={applyStartingProposal}
                            disabled={!canEdit ||
                                commandBusy ||
                                pendingCommand !== null ||
                                conflictRevision !== null ||
                                conflictLocalSave !== null}
                        >
                            {defaultsApplyArmed
                                ? 'Confirm apply to local draft'
                                : 'Preview / apply to local draft'}
                        </button>
                    </div>
                {/if}
            </details>
        {/if}

        <div
            class="border-border flex flex-wrap gap-2 border-b pb-3"
            role="group"
            aria-label="Course draft sections"
        >
            {#each [{ key: 'definitions', label: 'Definitions' }, { key: 'weights', label: 'Weights' }, { key: 'profiles', label: 'Profiles' }, { key: 'history', label: 'History' }] as section (section.key)}
                <button
                    type="button"
                    class={`focus-visible:ring-ring min-h-11 rounded-md px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none ${activeSection === section.key ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-muted hover:text-foreground'}`}
                    aria-pressed={activeSection === section.key}
                    aria-controls={`successor-section-${section.key}`}
                    onclick={() => {
                        activeSection = section.key;
                    }}>{section.label}</button
                >
            {/each}
        </div>

        <section
            id="successor-section-definitions"
            aria-label="Course definitions"
            class="min-w-0 space-y-5"
            hidden={activeSection !== 'definitions'}
        >
            <div
                class="border-border flex flex-wrap gap-1 border-b"
                role="tablist"
                aria-label="Definition areas"
            >
                {#each definitions as definition, index (definition.key)}
                    <button
                        type="button"
                        id={`definition-tab-${definition.key}`}
                        role="tab"
                        class={`focus-visible:ring-ring min-h-11 border-b-2 px-3 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none ${activeDefinition === definition.key ? 'border-primary text-primary' : 'text-muted-foreground hover:text-foreground border-transparent'}`}
                        aria-selected={activeDefinition === definition.key}
                        aria-controls={`definition-panel-${definition.key}`}
                        tabindex={activeDefinition === definition.key ? 0 : -1}
                        onclick={() => {
                            activeDefinition = definition.key;
                        }}
                        onkeydown={(event) => selectDefinition(event, index)}
                        >{definition.label}</button
                    >
                {/each}
            </div>
            <div
                role="region"
                aria-label="Current draft ranges"
                hidden={activeDefinition === 'education'}
            >
                <div
                    id="definition-panel-aptitude"
                    role="tabpanel"
                    tabindex="0"
                    aria-labelledby="definition-tab-aptitude"
                    hidden={activeDefinition !== 'aptitude'}
                    class="focus-visible:ring-ring focus-visible:ring-2 focus-visible:outline-none"
                >
                    <CategoryRangeEditor
                        content={workingContent}
                        metricGroup="aptitude"
                        idPrefix="aptitude-range"
                        disabled={!canEdit ||
                            commandBusy ||
                            pendingCommand !== null}
                        onChange={updateWorkingContent}
                    />
                </div>
                <div
                    id="definition-panel-gwa"
                    role="tabpanel"
                    tabindex="0"
                    aria-labelledby="definition-tab-gwa"
                    hidden={activeDefinition !== 'gwa'}
                    class="focus-visible:ring-ring focus-visible:ring-2 focus-visible:outline-none"
                >
                    <CategoryRangeEditor
                        content={workingContent}
                        metricGroup="gwa"
                        idPrefix="gwa-range"
                        disabled={!canEdit ||
                            commandBusy ||
                            pendingCommand !== null}
                        onChange={updateWorkingContent}
                    />
                </div>
            </div>
            <div
                id="definition-panel-education"
                role="tabpanel"
                tabindex="0"
                aria-labelledby="definition-tab-education"
                class="focus-visible:ring-ring min-w-0 focus-visible:ring-2 focus-visible:outline-none"
                hidden={activeDefinition !== 'education'}
            >
                {#if urls?.sources && urls?.save && !(workingContent?.draft_proposal && Array.isArray(workingContent?.education_relationship_proposals))}
                    {#key scopeIdentity}
                        <UnreviewedEducationPicker
                            pathway="strands"
                            currentCapturedItems={workingContent?.unreviewed_education_identities ??
                                []}
                            stagedSelections={stagedEducationIdentities}
                            freshness={draft?.education_source_freshness ?? []}
                            fetchSources={fetchEducationSources}
                            refreshFreshness={refreshEducationSourceFreshness}
                            onStage={stageEducationIdentity}
                            onRemoveStaged={removeStagedEducationIdentity}
                            dirty={scopeRestored}
                            busy={commandBusy}
                            pending={pendingCommand !== null}
                            conflict={conflictRevision !== null}
                            readOnly={!canEdit}
                            revoked={!canView || accessUnavailable}
                        />
                        <UnreviewedEducationPicker
                            pathway="previous_courses"
                            currentCapturedItems={workingContent?.unreviewed_education_identities ??
                                []}
                            stagedSelections={stagedEducationIdentities}
                            freshness={draft?.education_source_freshness ?? []}
                            fetchSources={fetchEducationSources}
                            refreshFreshness={refreshEducationSourceFreshness}
                            onStage={stageEducationIdentity}
                            onRemoveStaged={removeStagedEducationIdentity}
                            dirty={scopeRestored}
                            busy={commandBusy}
                            pending={pendingCommand !== null}
                            conflict={conflictRevision !== null}
                            readOnly={!canEdit}
                            revoked={!canView || accessUnavailable}
                        />
                    {/key}
                {/if}
                {#if workingContent?.draft_proposal && Array.isArray(workingContent?.education_relationship_proposals) && manualProfileScope === scopeIdentity}
                    {#key `relationships:${scopeIdentity}:${localEditorEpoch}`}
                        <EducationRelationshipEditor
                            proposals={workingContent.education_relationship_proposals}
                            sources={relationshipSources ?? []}
                            fetchSources={fetchRelationshipSources}
                            disabled={!canEdit ||
                                commandBusy ||
                                pendingCommand !== null ||
                                conflictRevision !== null ||
                                scopeRestored}
                            active={activeSection === 'definitions' &&
                                activeDefinition === 'education'}
                            initialState={educationRelationshipState}
                            onstatechange={updateEducationRelationshipState}
                            onChange={updateEducationRelationships}
                        />
                    {/key}
                {/if}
            </div>
        </section>

        <section
            id="successor-section-weights"
            aria-label="Course generation weights"
            hidden={activeSection !== 'weights'}
        >
            <GenerationWeightEditor
                content={workingContent}
                syntheticMode={Boolean(urls?.generationPreview) ||
                    workingContent?.synthetic_generation ===
                        'synthetic-quarter-v1'}
                disabled={!canEdit || commandBusy || pendingCommand !== null}
                onChange={updateWorkingContent}
            />
        </section>

        <section
            id="successor-section-profiles"
            aria-label="Course profiles"
            class="min-w-0 space-y-4"
            hidden={activeSection !== 'profiles'}
        >
            {#if manualProfileScope === scopeIdentity}
                {#if urls?.generationPreview && canEdit}
                    {#key `generation:${scopeIdentity}:${localEditorEpoch}`}
                        <SyntheticProfilePreview
                            revision={revision.revision_identity}
                            sourceVersion={revision.version}
                            disabled={!canEdit ||
                                commandBusy ||
                                pendingCommand !== null ||
                                manualProfileFormDirty ||
                                conflictRevision !== null ||
                                scopeRestored}
                            sourceDirty={generationSourceDirty}
                            fetchPreview={fetchGenerationPreview}
                            onAdd={addGeneratedProfiles}
                            existingCandidateIds={existingGeneratedCandidateIds}
                            initialState={generationViewState}
                            onstatechange={updateGenerationViewState}
                        />
                    {/key}
                {/if}
                <div
                    hidden={generationViewState?.open === true &&
                        Boolean(urls?.generationPreview) &&
                        canEdit}
                >
                    {#key `profiles:${scopeIdentity}:${localEditorEpoch}`}
                        <ManualProfileEditor
                            content={workingContent}
                            disabled={!canEdit ||
                                commandBusy ||
                                pendingCommand !== null ||
                                conflictRevision !== null}
                            readOnly={!canEdit}
                            {syntheticCmiEnabled}
                            initialState={manualProfileState}
                            onChange={updateWorkingContent}
                            onstatechange={updateManualProfileState}
                        />
                    {/key}
                </div>
            {/if}
        </section>

        <section
            id="successor-section-history"
            hidden={activeSection !== 'history'}
            class="min-w-0 space-y-3"
            aria-labelledby="successor-draft-history-heading"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3
                        id="successor-draft-history-heading"
                        class="text-foreground font-semibold"
                    >
                        Revision history
                    </h3>
                    <p class="text-muted-foreground text-sm">
                        Review recorded revisions. Restore creates a new
                        revision; it does not erase history.
                    </p>
                </div>
                <button
                    type="button"
                    class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                    onclick={loadHistory}
                    disabled={historyLoading}
                >
                    {historyLoading ? 'Loading history…' : 'Refresh history'}
                </button>
            </div>
            {#if historyError}<p class="text-destructive text-sm" role="alert">
                    Could not load revision history: {historyError}
                </p>{/if}
            {#if historyLoading && history.length === 0}
                <p
                    class="text-muted-foreground text-sm"
                    role="status"
                    aria-live="polite"
                >
                    Loading revision history…
                </p>
            {:else if !historyLoading && history.length === 0 && !historyError}
                <p
                    class="border-border text-muted-foreground rounded-lg border border-dashed p-4 text-sm"
                >
                    No revisions are available in history.
                </p>
            {:else if history.length > 0}
                <ol class="space-y-2">
                    {#each history as item (item.revision_identity)}
                        <li
                            class="border-border bg-card flex min-w-0 flex-col gap-3 rounded-lg border p-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0 space-y-1">
                                <p class="text-foreground text-sm font-medium">
                                    Revision {item.version}{item.revision_identity ===
                                    revision.revision_identity
                                        ? ' · current'
                                        : ''}
                                </p>
                                <p class="text-muted-foreground text-xs">
                                    {formatDate(item.created_at)}{item.reason
                                        ? ` · ${item.reason}`
                                        : ''}
                                </p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    class="border-border bg-background focus-visible:ring-ring min-h-11 shrink-0 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                                    onclick={() => inspectRevision(item)}
                                    >Inspect revision {item.version}</button
                                >
                                {#if canEdit}
                                    <button
                                        type="button"
                                        class="border-border bg-background focus-visible:ring-ring min-h-11 shrink-0 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                                        aria-label={`Select revision ${item.version} to restore`}
                                        aria-pressed={selectedRevisionIdentity ===
                                            item.revision_identity}
                                        onclick={() => selectRevision(item)}
                                        disabled={commandBusy ||
                                            pendingCommand !== null}
                                        >Select to restore</button
                                    >
                                {/if}
                            </div>
                        </li>
                    {/each}
                </ol>
            {/if}
            {#if inspectedRevision}
                <section
                    class="border-border bg-card space-y-3 rounded-lg border p-4"
                    aria-labelledby="inspected-revision-heading"
                >
                    <div>
                        <h4
                            id="inspected-revision-heading"
                            class="text-foreground font-semibold"
                        >
                            Revision {inspectedRevision.version} content
                        </h4>
                        <p class="text-muted-foreground text-sm">
                            {formatDate(
                                inspectedRevision.created_at,
                            )}{inspectedRevision.reason
                                ? ` · ${inspectedRevision.reason}`
                                : ''}
                        </p>
                        <p class="text-muted-foreground text-xs break-all">
                            Revision identity: {inspectedRevision.revision_identity}
                        </p>
                    </div>
                    <CategoryRangeEditor
                        content={inspectedRevision.content}
                        disabled={true}
                        idPrefix={`history-revision-${inspectedRevision.revision_identity}`}
                    />
                    <GenerationWeightEditor
                        content={inspectedRevision.content}
                        syntheticMode={inspectedRevision.content
                            ?.synthetic_generation === 'synthetic-quarter-v1'}
                        disabled={true}
                        idPrefix={`history-weights-${inspectedRevision.revision_identity}`}
                    />
                    {#if inspectedRevision.content?.profiles}
                        <ManualProfileEditor
                            content={inspectedRevision.content}
                            readOnly={true}
                            idPrefix={`history-profiles-${inspectedRevision.revision_identity}`}
                        />
                    {/if}
                    <section
                        class="border-border bg-muted/30 space-y-2 rounded-md border p-3"
                        aria-label={`Captured identity snapshots in revision ${inspectedRevision.version}`}
                    >
                        <h5 class="text-foreground text-sm font-semibold">
                            Captured identity snapshots
                        </h5>
                        {#if (inspectedRevision.content?.unreviewed_education_identities ?? []).length > 0}
                            <ul
                                class="divide-border border-border divide-y rounded-md border"
                            >
                                {#each inspectedRevision.content.unreviewed_education_identities as identity (`${identity.pathway}:${identity.source_entry_id}`)}
                                    <li class="space-y-1 p-3">
                                        <p
                                            class="text-sm font-medium break-words"
                                        >
                                            {identity.snapshot?.label ??
                                                'Unnamed source'}
                                        </p>
                                        <p
                                            class="text-muted-foreground text-xs break-words"
                                        >
                                            {capturedPathwayLabel(identity)} · {capturedIdentityIdentifier(
                                                identity,
                                            )}
                                        </p>
                                        {#if identity.snapshot?.acronym}<p
                                                class="text-muted-foreground text-xs"
                                            >
                                                {identity.snapshot.acronym}
                                            </p>{/if}
                                        {#if identity.snapshot?.classification}<p
                                                class="text-muted-foreground text-xs"
                                            >
                                                {identity.snapshot
                                                    .classification}
                                            </p>{/if}
                                    </li>
                                {/each}
                            </ul>
                        {:else}
                            <p class="text-muted-foreground text-sm">
                                No captured education identities are present in
                                this revision.
                            </p>
                        {/if}
                    </section>
                </section>
            {/if}
            {#if canEdit && selectedRevisionIdentity}
                <form
                    class="border-border bg-muted/30 space-y-3 rounded-lg border p-4"
                    onsubmit={submitRestore}
                >
                    <p class="text-foreground text-sm">
                        Restore selected revision <span class="font-medium"
                            >{history.find(
                                (item) =>
                                    item.revision_identity ===
                                    selectedRevisionIdentity,
                            )?.version ?? ''}</span
                        > as a new current revision?
                    </p>
                    {#if hasDraftChanges}
                        <div
                            class="space-y-2 rounded-md border border-amber-500/40 bg-amber-500/5 p-3"
                            role="alert"
                        >
                            <p class="text-foreground text-sm">
                                Resolve unsaved local edits before restoring.
                                Save them first or discard them explicitly.
                            </p>
                            <button
                                type="button"
                                class="border-border bg-background focus-visible:ring-ring min-h-11 rounded-md border px-4 py-2 text-sm font-medium focus-visible:ring-2 focus-visible:outline-none"
                                onclick={discardLocalEdits}
                                disabled={commandBusy ||
                                    pendingCommand !== null}
                                >Discard local edits</button
                            >
                        </div>
                    {/if}
                    <div class="space-y-1">
                        <label
                            class="text-foreground text-sm font-medium"
                            for="successor-draft-restore-reason"
                            >Reason for restoring <span aria-hidden="true"
                                >(required)</span
                            ></label
                        >
                        <textarea
                            id="successor-draft-restore-reason"
                            class="border-input bg-background text-foreground focus-visible:ring-ring min-h-20 w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:outline-none"
                            maxlength="500"
                            required
                            bind:value={restoreReason}
                            disabled={commandBusy || pendingCommand !== null}
                            aria-describedby="successor-draft-restore-help"
                        ></textarea>
                        <p
                            id="successor-draft-restore-help"
                            class="text-muted-foreground text-xs"
                        >
                            The selected revision stays in history; restoring
                            does not replace or remove prior revisions.
                        </p>
                    </div>
                    <button
                        type="submit"
                        class="border-border bg-background text-foreground focus-visible:ring-ring min-h-11 w-full rounded-md border px-4 py-2 text-sm font-semibold focus-visible:ring-2 focus-visible:outline-none sm:w-auto"
                        disabled={hasDraftChanges ||
                            !restoreReason.trim() ||
                            commandBusy ||
                            pendingCommand !== null}
                        >Restore as new revision</button
                    >
                </form>
            {/if}
        </section>
        {#if canEdit}
            <form
                class="border-border bg-card space-y-3 rounded-lg border p-4"
                onsubmit={submitSave}
            >
                {#if manualProfileFormDirty}
                    <div
                        class="flex flex-wrap items-center gap-2 text-sm"
                        role="status"
                    >
                        <p>
                            Add or cancel the open profile before saving this
                            course.
                        </p>
                        <button
                            type="button"
                            class="border-border focus-visible:ring-ring min-h-11 rounded-md border px-3 focus-visible:ring-2 focus-visible:outline-none"
                            onclick={() => {
                                activeSection = 'profiles';
                            }}>Review profile</button
                        >
                    </div>
                {/if}
                {#if educationRelationshipFormDirty}
                    <div
                        class="flex flex-wrap items-center gap-2 text-sm"
                        role="status"
                    >
                        <p>Finish pending education edits before saving.</p>
                        <Button
                            variant="outline"
                            size="cta"
                            onclick={() => {
                                activeSection = 'definitions';
                                activeDefinition = 'education';
                            }}>Review edits</Button
                        >
                    </div>
                {/if}
                <div class="space-y-2">
                    <Label
                        for="successor-draft-save-reason"
                        class="flex-wrap gap-1 leading-normal"
                        >Save reason <span
                            class="text-muted-foreground font-normal"
                            >(optional)</span
                        ></Label
                    >
                    <Textarea
                        id="successor-draft-save-reason"
                        rows="1"
                        class="min-h-11"
                        maxlength="500"
                        bind:value={saveReason}
                        disabled={commandBusy || pendingCommand !== null}
                        aria-describedby="successor-draft-save-help"
                    />
                    <p
                        id="successor-draft-save-help"
                        class="text-muted-foreground text-xs"
                    >
                        Recorded with the new revision.
                    </p>
                </div>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <Button
                        type="submit"
                        size="cta"
                        class="w-full sm:w-auto"
                        disabled={manualProfileFormDirty ||
                            educationRelationshipFormDirty ||
                            (!isDirty &&
                                stagedEducationIdentities.length === 0) ||
                            commandBusy ||
                            pendingCommand !== null ||
                            conflictRevision !== null ||
                            conflictLocalSave !== null}>Save draft</Button
                    >
                    {#if hasDraftChanges || saveReason.trim()}
                        <Button
                            variant="outline"
                            size="cta"
                            onclick={discardLocalEdits}
                            disabled={commandBusy || pendingCommand !== null}
                            >Discard local edits</Button
                        >
                    {/if}
                </div>
            </form>
        {:else}
            <p class="text-muted-foreground text-sm" role="status">
                Read-only view. You cannot edit, save, or restore revisions.
            </p>
        {/if}
    {/if}
</section>
