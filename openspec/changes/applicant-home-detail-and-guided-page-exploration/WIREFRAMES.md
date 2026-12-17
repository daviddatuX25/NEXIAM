# Applicant Home/detail and first-exploration views

Planning reference, not screenshots or new visual tokens. Existing Home visual composition/grouping is authoritative; labels below describe pane roles rather than prescribe replacement Home card markup. Read with `design.md` and the three behavior specifications. Example department/program names are illustrative, not seeded facts.

## Desktop — approximately 30/70, one shell

```text
+------------------------------------------------------------------------+
| EXISTING INSTITUTION BRAND                    Utilities  Bell  Account  |
+-----------------------+------------------------------------------------+
| EXISTING HOME         | SELECTED DETAIL                                |
|                       |                                                |
| Existing identity     | Release Day                                    |
| Existing title        |                                                |
|                       | Your Release Day is complete                   |
| Existing progress     | Your decision has been recorded.               |
| line and grouped      |                                                |
| journey nodes         | Recorded Registrar instruction                 |
|                       | [Current applicant-safe instruction]           |
| Application           |                                                |
| Exam Scheduling       | [View available results]                       |
| Exam Day              |                                                |
| Exam Scoring          | Your program plans — optional                  |
| Release Day Scheduling| Recorded program: [program]                    |
| Release Day <         |                                                |
| Admission Clearance   | [Still my plan] [Something changed]            |
|                       |                                                |
| Existing secondary    |                                                |
| authorized links      |                                                |
+-----------------------+------------------------------------------------+
          ~30%                              ~70%
```

No additional sidebar/menu and no new next-step hero. Founder amendment2026-10-24 separates the existing scheduling and Release Day steps while retaining the phase groups. Preserve current Home node forms, spacing relationships and status meanings. Utility/details not represented by a milestone remain reachable through contextual/secondary links.

## Mobile — branded header on both Home and detail

```text
HOME                                  SELECTED DETAIL
+--------------------------------+    +--------------------------------+
| INSTITUTION BRAND   Bell Acct   |    | INSTITUTION BRAND   Bell Acct   |
+--------------------------------+    +--------------------------------+
| Existing Home title/identity   |    | Release Day                    |
|                                |    |                                |
| Existing Home progress line    |    | Your Release Day is complete   |
| and grouped journey nodes      |    |                                |
|                                |    | Recorded instructions          |
| Application                    |    | ...                            |
| Exam Scheduling                |    |                                |
| Exam Day                       | -> | [View available results]       |
| Exam Scoring                   |    |                                |
| Release Day Scheduling         |    | Your program plans — optional  |
| Release Day                    |    |                                |
| Admission Clearance            |    | ...                            |
|                                |    |                                |
+--------------------------------+    +--------------------------------+
| Home       QR Pass      Tools  |    | Home       QR Pass      Tools  |
+--------------------------------+    +--------------------------------+
```

No `‹ Home` header, no top Home breadcrumb. Bottom Home returns to preserved Home context/scroll. Detail content retains its own accessible heading/document title. Center QR retains its current elevated treatment; this schematic does not flatten/restyle it.

## Tools — exactly the three existing utility functions

```text
+--------------------------------+
| Existing content               |
|                                |
|       +-----------------------+|
|       | Tools                 ||
|       | Wayfinder           > ||
|       | Xiam Chat           > ||
|       | FAQs & Office Inquiry>||
|       +-----------------------+|
+--------------------------------+
| Home       QR Pass    [Tools]  |
+--------------------------------+
```

Use the requested three-part icon plus visible Tools label. Preserve keyboard dismissal/focus and contextual Find venue/Find department office without requiring Tools first.

## Release Day — same detail surface, different facts

```text
REVIEW ONLY                        APPEARANCE REQUESTED
+--------------------------------+ +--------------------------------+
| Release Day                    | | Release Day                    |
| Your program review is underway| | Visit your department office   |
|                                | |                                |
| [Department / target program]  | | [Department / target program]  |
| No appearance requested.       | | [Recorded safe purpose]        |
|                                | | [Recorded timing/instruction]  |
| [Current safe instruction]     | | [Building / floor if known]    |
|                                | | [Find department office]       |
| [Available results]            | | [Available results]            |
+--------------------------------+ +--------------------------------+
```

Referral is not a visit request. A missing destination shows a truthful contact fallback. Do not manufacture timing or expose private academic remarks.

## Clearance — staff work versus applicant work versus completion

```text
STAFF CHECKING             CORRECTION REQUEST         CURRENT CONFIRMATION
+------------------------+ +------------------------+ +------------------------+
| Admission Clearance    | | Admission Clearance    | | Admission Clearance    |
| Awaiting verification  | | Documents requested    | | Processing complete    |
|                        | |                        | |                        |
| No action requested.   | | [Exact requested item] | | Registrar has confirmed|
| [Not yet checked]      | | [Safe instruction]     | | admission clearance.   |
| [Verified items]       | | [Recorded how/where]   | |                        |
|                        | |                        | | [Recorded external     |
| [View details]         | | [View request]         | | enrollment instruction]|
+------------------------+ +------------------------+ +------------------------+
```

Unreviewed documents do not mean resubmit. Ready is not confirmed. No external Enrolled label; reopening replaces current completion without deleting history.

## Optional program-plan update — one interaction

```text
+--------------------------------------------------+
| Your program plans — optional                    |
| Recorded program: [program]                      |
| Updating us helps staff keep your record accurate.|
| [Still my plan] [Something changed]               |
+--------------------------------------------------+
                         |
                         v
+--------------------------------------------------+
| What changed?                                    |
| o I'm considering another program                |
| o I chose another program                        |
| o I already enrolled in another program          |
| o I need help deciding                           |
| [Continue]                           [Not now]    |
+--------------------------------------------------+
```

Continue resolves to the existing permitted official program-change action or an explicit editable support update according to the selected meaning and current scope. Never silently submit an update or treat it as verified enrollment. A new report write path remains gated on recipient/retention/privacy contract if existing support cannot carry it.

## Xiam — automatic on first exploration, remembered afterward

```text
+--------------------------------------------------------------+
| Actual authorized page content and controls                   |
|                                                              |
|    +----------------------------------------------------+    |
|    | XIAM — [this page's introduction]          1 of N   |    |
|    |                                                    |    |
|    | What this page means and how to use the current    |    |
|    | visible controls. No invented action or outcome.   |    |
|    |                                                    |    |
|    | [Skip tour]                       [Back] [Next]     |    |
|    +----------------------------------------------------+    |
+--------------------------------------------------------------+
```

Reuse the actual existing NPC dialog presentation, not this schematic as new styling. Remember completion/skip; resume interruption safely; replay stays reachable. One tour at a time, wait behind protected tasks. Cover all authorized workspace page families, with explicit inventory and safe security/task handling. A walkthrough never performs a domain action merely to advance.
