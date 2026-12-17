# Xiam NPC Walkthrough & AI Assistant Reconciliation Architecture

**Date:** 2026-10-02  
**Status:** ACTIVE CONTRACT & PEDAGOGICAL SPECIFICATION  
**Authority:** OpenSpec `consultation-lifecycle-and-navigation-cohesion`, GF-22, GF-10

---

## 1. Core Architectural Shift: Pedagogical Teaching vs. Status Monitoring

Following the comprehensive domain audit, the Xiam Walkthrough system was systematically decoupled from live status monitoring:

```
+----------------------------------------------------------------------------------------------------+
|                               THE WALKTHROUGH PARADIGM SHIFT                                       |
+----------------------------------------------------------------------------------------------------+
|  ❌ PREVIOUS ANTI-PATTERN: Status / Error Reporter                                                 |
|  - Aggressive warning banners in modal headers (e.g. "[!] 0 session(s) published · 5 of 0 filled") |
|  - Steps reciting raw database metrics and error counts ("Readiness at 65%, 7 checks failing")     |
|  - Alarming or confusing numbers shown to users out of operational context                         |
+----------------------------------------------------------------------------------------------------+
|  ✅ TARGET PATTERN: Domain Teacher & Pedagogical Guide                                             |
|  - Explains the foundational mental model and rules of that university domain                      |
|  - Clearly demonstrates how to navigate and operate the screen's controls and tools                |
|  - Warm, encouraging, empathetic student tone for applicants ("applicant-mentor")                  |
|  - Sharp, empowering, governance-oriented tone for staff & proctors ("staff-copilot")              |
|  - Zero alarmist warning banners, zero robotic status metric spam                                  |
+----------------------------------------------------------------------------------------------------+
```

---

## 2. Standard 4-Phase Pedagogical Curriculum

Every walkthrough tour adheres to a clean, 4-step instructional curriculum:

1. **`OVERVIEW` (Welcome & Screen Purpose):**  
   Greets the user warmly with Xiam's `hi` or `celebrating` emotion. Explains what this workspace or page is designed to accomplish.
2. **`CONCEPT` (Foundational Mental Model & Domain Invariants):**  
   Demystifies the underlying university concepts (e.g. room shifts, master answer sheets, four-pillar readiness, or 4-milestone enrollment clearance).
3. **`WORKFLOW` (Operational Procedures & Key Controls):**  
   Highlights the primary buttons, filters, tables, and forms on the screen, showing the user exactly how to proceed.
4. **`GUIDANCE` (Best Practices, Institutional Rules, & Reassurance):**  
   Provides actionable pro-tips, policy insights, or student encouragement, concluding with an inviting finish.

---

## 3. Persona-Tailored Tone of Voice

| Persona | Badge | Avatar Accent | Audience & Tone of Voice |
|---|---|---|---|
| **`applicant-mentor`** | `🌱 Xiam • Student Guide` | Amber Warm | **Warm, empathetic, encouraging, older-sibling guide.** Reassures students, demystifies admissions steps, eliminates stressful bureaucratic jargon, and provides clear instructions on what to expect. |
| **`staff-copilot`** | `🤖 Xiam • Staff Co-pilot` | Emerald Institutional | **Sharp, professional, empowering institutional co-pilot.** Explains workflow lifecycles (`Draft ➔ Published`), governance invariants, batch controls, and departmental authorities clearly and concisely. |
| **`proctor-guide`** | `📋 Xiam • Proctor Guide` | Blue Procedure | **Calm, checklist-oriented, procedure-focused guide.** Explains physical answer sheet handling, camera alignment, optical density thresholds, and room irregularity logging. |

---

## 4. Division of Responsibilities: Walkthrough vs. Chatbot

To ensure complete clarity and zero duplication:
* **Xiam Walkthrough (`XiamNpcDialog`):** Purely **spatial, conceptual, and procedural** interface guide. Teaches how the page works, what its controls do, and what the domain concepts are.
* **Xiam Chatbot (`XiamAssistPanel`):** Purely **knowledge, policy, and RAG retrieval** assistant. Directly queries the 11 seeded official knowledge sources (bearing cryptographic provenance) to answer detailed applicant or staff inquiries.

---

## 5. Tour Manifest & Discovery (`system/resources/js/lib/walkthrough/manifest.ts`)

All 21 tour definitions are cataloged in `TOUR_MANIFEST`. Each entry records:
- `key`: Unique walkthrough identifier.
- `title`: Human-readable guide title.
- `persona`: Assigned persona (`applicant-mentor`, `staff-copilot`, `proctor-guide`).
- `domain`: Functional domain (`applicant`, `setup`, `examinations`, `consultation`).
- `route`: Target canonical URL path.
- `description`: Architectural summary of what the guide teaches.
- `samplePrompts`: User inquiries that match this tour for AI routing.
