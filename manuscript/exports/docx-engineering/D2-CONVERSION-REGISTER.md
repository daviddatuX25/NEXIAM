# D2 Conversion Register

## Converted published ASCII diagrams

| Source block | Figure link | Editable source | Rendered exports | Notes / notation limits |
|---|---|---|---|---|
| `sections/04_appendices/04_appendix_c_use_case_diagram.md`, Package 1 (Applicant) | `appendix_c_applicant_use_cases.png` (Figure C.2) | `V2_RESOURCES/figures/appendix_c_applicant_use_cases.d2` | matching `.svg`, `.png` | Actor associations retain the five listed use cases; no include/extend or other relationships inferred. |
| Same, Package 2 (Registrar) | `appendix_c_registrar_use_cases.png` (Figure C.3) | matching `.d2` | matching `.svg`, `.png` | Actor associations retain the five listed use cases; no include/extend or other relationships inferred. |
| Same, Package 3 (Guidance) | `appendix_c_guidance_use_cases.png` (Figure C.4) | matching `.d2` | matching `.svg`, `.png` | Actor associations retain the eight listed use cases; no include/extend or other relationships inferred. |
| Same, Package 4 (Academic Leadership) | `appendix_c_academic_use_cases.png` (Figure C.5) | matching `.d2` | matching `.svg`, `.png` | Actor associations retain the four listed use cases; no include/extend or other relationships inferred. |
| Same, Package 5 (Institutional Administration & Security) | `appendix_c_admin_use_cases.png` (Figure C.6) | matching `.d2` | matching `.svg`, `.png` | Actor associations retain the six listed use cases; no include/extend or other relationships inferred. |
| `sections/04_appendices/04_appendix_d_dfd_level_0.md`, context block | `appendix_d_level_0_context.png` (Figure D.1) | `V2_RESOURCES/figures/appendix_d_level_0_context.d2` | matching `.svg`, `.png` | Process 0.0 and source-bounded input/output entity flows; no decomposition added. |
| `sections/04_appendices/04_appendix_e_dfd_level_1.md`, decomposition block | `appendix_e_processes_1_to_4.png` / `appendix_e_processes_5_to_7.png` (Figures E.1a/E.1b) | matching `.d2` files | matching `.svg`, `.png` | Seven numbered processes and five stores split by operational stage for export readability; flow labels reflect the source diagram and narrative. Dimensions: 1772×2102 and 1662×1354. |
| `sections/04_appendices/04_appendix_f_entity_relationship_diagram.md`, Domains 1–6 | `appendix_f_domain_1_identity.png`–`appendix_f_domain_6_clearance_audit.png` (Figures F.2–F.7) | `V2_RESOURCES/figures/appendix_f_domain_*.d2` | corresponding `.svg`, `.png` | PostgreSQL table/entity nodes and fields retained by domain; unmatched out-of-domain IDs are not linked. The ambiguous assignment/decision connector in the source sketch is omitted (F.6); F.7 shows no relation edges because none are provided. Other relationship/cardinality labels carry the source-sketch limitation. |
| `sections/04_appendices/04_appendix_n_ai_architecture_and_privacy_specification.md`, three blocks | Three N figures (N.1–N.3) | corresponding `V2_RESOURCES/figures/appendix_n_*.d2` | matching `.svg`, `.png` | As-stated privacy pipeline, TabFM compatibility, and audit event-chain structures; not independent verification or test evidence. |
| `sections/04_appendices/04_appendix_o_use_case_activity_validation.md`, seven step blocks | `appendixo_step_1.png`–`appendixo_step_7.png` (Figures O.2–O.8) | corresponding `V2_RESOURCES/figures/appendixo_step_*.d2` | matching `.svg`, `.png` | Actor-handoff activity diagrams, not strict UML swimlanes. Source step/action wording retained; no unsupported workflow, authorization, audit, or branch semantics added. Dense Step 6/7 renders inspected alongside ordinary Step 2. |


**Slice08 disposition:** Appendix C/D/E D2 exports remain source assets but are withheld from the Word cut. Their placeholders await researcher-provided versions.

Historical C/D exports remain distinct D2 source assets, but Appendix C’s prior image and the C/D/E diagrams are withheld from the slice08 Word cut pending researcher-provided versions. Their source-bounded associations and flows remain documented here only; the five C exports measure 1372×1600, 1608×1600, 1602×2452, 1680×1316, and 1596×1884, and D measures 2614×1400. The tall Guidance export needs page-fit review if reintroduced.

## Remaining published ASCII diagram blocks

**None found in current published section sources.** The conversion covers **23 source diagram blocks and 24 rendered figures**: Appendix C (5), D (1), E (1 split into two render panels), F (6), N (3), and O (7). Non-diagram front-matter layout is outside the reader's section list and is not counted. Mermaid diagrams and ordinary tables/text were not converted.


## Additional DOCX-source Mermaid figures

These figures are faithful D2 renderings of current Mermaid source diagrams, retained as editable `.d2` plus SVG/PNG for DOCX placement. They are separate from the 23-block/24-image ASCII conversion count above.

| Source block | Figure | Editable source | Rendered exports | Notes |
|---|---|---|---|---|
| `sections/02_chapter_2_methodology/02_2_software_model.md`, RAD flow | Figure 2.1 | `V2_RESOURCES/figures/figure_2_1_rad_model.d2` | `figure_2_1_rad_model.svg`, `figure_2_1_rad_model.png` | Four source phases and the dashed Rapid Construction → User Design refinement link retained. |
| `sections/03_chapter_3_results_and_discussion/03_1_so1_process_analysis.md`, FM1–FM5 traceability flow | Figure 3.3 | `V2_RESOURCES/figures/figure_3_3_traceability_mapping.d2` | `figure_3_3_traceability_mapping.svg`, `figure_3_3_traceability_mapping.png` | Five source bottleneck-to-requirement links retained; no additional edges inferred. |
| `sections/04_appendices/04_appendix_o_use_case_activity_validation.md`, seven-stage overview | Figure O.1 | `V2_RESOURCES/figures/figure_activity_diagram_lifecycle.d2` | matching `.svg`, `.png` (PNG 2756×4238) | Regenerated from the editable D2 source with larger labels and the unconnected title node removed. Labels are legible in the source and published reader; DOCX placement is centered and aspect-preserved at 7.5 in high. Final print-scale verification remains open because no PDF could be rendered. |
