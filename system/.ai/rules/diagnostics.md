---
paths:
  - 'system/{app/Assessment/Omr/**,resources/js/Components/Omr/Diagnostics/**}'
---

# Diagnostics

## Keep machine evidence immutable and reviews separate
Never modify source scan pixels or overwrite the OMR engine result during manual review. Persist a separate, versioned, audited review decision and derive an effective answer from machine evidence plus that decision. Sheet Builder reviews are scoped to verification captures and must not change raw qualification metrics; production scanner reviews may change the effective answer used downstream.
