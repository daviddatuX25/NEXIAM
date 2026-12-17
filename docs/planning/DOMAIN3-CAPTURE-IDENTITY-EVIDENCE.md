# Domain 3 capture identity evidence — shared adapter distinction

This clarification preserves, rather than changes, existing backend semantics.

Production `omrIntakeManifest.ts:53–69` allocates clientCaptureId at page1 and reuses it for subsequent pages in that logical sheet group. Do not change that production grouping as part of Domain3.

Diagnostic `CaptureOmrDiagnosticRun.php:199–214` looks up an existing capture by `(diagnostic_run_id,client_capture_id)` and then requires `existing.inputAsset.page_no === requested page_no`; reuse of the same UUID with Page2 is an idempotency conflict. It creates one diagnostic capture/input asset per image/page at approximately260–278. `RetakeOmrDiagnosticPage.php:51–60` likewise finds replay using run+client_capture_id.

Therefore Domain3 target.client_capture_id is allocated for one diagnostic physical page acquisition/replacement and retained over uncertain transport retries. It is not the logical mock-sheet grouping key. `instance_id`, stored as ledger `case_id`, groups pages; `(run,case,page)` selects the active attempt. Per-operation idempotency_key remains separate from capture identity.

The shared Workbench snapshots and forwards its server target unchanged. Its production and diagnostic adapters preserve their actual endpoint-specific grouping semantics behind the common interface. Do not normalize one adapter by breaking the other. The camera target latch also includes workbench/instance/page/target revision, so the distinction does not affect page-swap gating.

Acceptance: a two-page diagnostic instance creates two captures with distinct page-acquisition IDs; replay of either page reuses its own ID without duplication; page1's UUID deliberately submitted for page2 fails; production multi-page manifest retains its existing sheet-group ID. A replacement photo creates a new acquisition ID with predecessor lineage; retry/reprocessing follows its endpoint's existing versioned child-attempt semantics and preserves instance/page selection.
