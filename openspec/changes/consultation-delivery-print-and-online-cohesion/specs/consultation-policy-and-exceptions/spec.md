# consultation-policy-and-exceptions Specification

## ADDED Requirements

### Requirement: Cycle-Scoped Consultation Mode and F2F Exceptions

The cycle-scoped `ConsultationPolicy` SHALL store versioned `normal_method` (`online` or `f2f`) and boolean `allow_online_exceptions`. Online SHALL be the default for a cycle without a saved policy and for new policy rows; its effective unsaved policy version is zero, with no GET mutation. In F2F mode the optional exception checkbox SHALL permit explicit individual online starts without a target, date, or reason form. Effective online permission SHALL be true in Online mode or in F2F mode with `allow_online_exceptions=true`. Setup SHALL expose these two fields, `version`, `media_ready`, and a safe actionable `media_unavailable_reason`; writes SHALL use `guidance.consultation.plan`, cycle ID, and expected version. Historical exception rows SHALL NOT authorize new calls. The obsolete `online_enabled` field SHALL be removed after all callers migrate; existing true values map to Online and existing false values map to F2F without exceptions, preserving intentional prior denial.

#### Scenario: Online is the default without a saved policy
- **WHEN** a cycle has no saved consultation policy
- **THEN** Setup reports Online, no F2F exception permission, and version zero without persisting a policy; explicit eligible online Start remains subject to real media readiness and scoped authority.

#### Scenario: F2F without exceptions denies online calls
- **WHEN** authorized staff selects F2F and leaves Allow online exceptions unchecked
- **THEN** new online starts, token issuance, and admission are denied; existing online access is fenced and disconnect remains pending until actual room termination is acknowledged.

#### Scenario: F2F permits optional individual online exceptions
- **WHEN** authorized staff selects F2F and checks Allow online exceptions
- **THEN** an eligible applicant may explicitly be started online without an exception target or required reason, and ordinary F2F counseling remains available.

#### Scenario: Online mode hides the exception checkbox
- **WHEN** staff selects Online
- **THEN** the F2F-only checkbox is hidden and the saved exception flag is false; selecting Online creates no encounter, changes no existing booking, and sends no invitation or result notice.

#### Scenario: Stale or foreign-scope policy update is rejected
- **WHEN** a policy update supplies a stale version or an unauthorized cycle
- **THEN** it changes no policy or encounter and returns the corresponding conflict or authorization error.

### Requirement: Preserve Existing F2F Scheduling and Counseling
Ordinary F2F forms and scheduling layout SHALL remain unchanged. Online Start/Open SHALL appear only as a subtle secondary action on the applicant detail workspace, never as a primary CTA or on consultation dashboard/session rosters. This applies in Online mode and especially F2F exception mode. The existing subtle policy settings link remains independent. Mode changes SHALL NOT mass-convert bookings, change notices, or publish results.

#### Scenario: Existing booking remains unchanged until an explicit online start
- **WHEN** an eligible applicant has a booking and no online Start command has been accepted
- **THEN** its existing scheduling, notice, print, and counseling behavior remains unchanged.

#### Scenario: Online action requires an explicit click
- **WHEN** the effective mode permits online consultation, real media readiness is true, and the applicant is eligible
- **THEN** the applicant detail offers a subtle explicit online action using an insecure-context-safe UUID helper; list pages offer no online call action. Viewing or refreshing creates no encounter or invitation.

#### Scenario: Mode change cannot issue results
- **WHEN** staff changes Online/F2F mode or F2F exception permission
- **THEN** no result is published or delivered and no booking-change, invitation, or result notice is emitted merely by that setting change.

#### Scenario: F2F exception is secondary and optional
- **WHEN** F2F permits online exceptions and authorized staff opens an eligible applicant detail
- **THEN** a subtle exception action is available without displacing Record Consultation or introducing a reason form; the main dashboard and session roster stay free of online CTAs.

#### Scenario: Browser does not expose randomUUID
- **WHEN** an authorized staff member starts online from applicant detail on a non-secure LAN origin
- **THEN** the existing UUID fallback supplies a valid stable idempotency key and the command does not throw on missing crypto.randomUUID.

### Requirement: Deployment-Level Deferral of Online Consultation

`ONLINE_CONSULTATION_ENABLED` SHALL default to false and be read through Laravel configuration. It SHALL override, not modify, the saved cycle policy. When false, the system SHALL hide online consultation configuration and call entry points, deny online starts including idempotent replays, deny encounter access, token issuance, new admission and online-bound decision writes, and suppress pending online invitations. F2F scheduling and decisions, online result publication, result access, historical records, health and room termination SHALL remain independent. Existing cycle policy behavior applies when the switch is true.

#### Scenario: Deferred call controls are unavailable
- **WHEN** online consultation is disabled in deployment configuration
- **THEN** staff and applicant pages expose no online call or online policy controls, and direct start, replay, encounter, token and admission requests cannot obtain call access or credentials.

#### Scenario: Other release workflows continue
- **WHEN** online consultation is disabled
- **THEN** normal F2F scheduling and decisions and independent online result publication and access continue without rewriting cycle policies or historical consultation records.

#### Scenario: Online consultation is enabled again
- **WHEN** the deployment switch is enabled after the disable procedure completes
- **THEN** saved cycle policies again govern new calls and closed or fenced encounters and old invitations cannot be revived.

