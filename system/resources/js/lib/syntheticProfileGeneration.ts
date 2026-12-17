import { CMI_APTITUDE_LABELS } from './cmiAptitudes';

const metricLabels: Record<string, string> = { gwa: "GWA", ...CMI_APTITUDE_LABELS };

const categoryLabels: Record<string, string> = {
  highly: "Very strong alignment",
  good: "Strong alignment",
  less: "Moderate alignment",
  not: "Low alignment",
};

const issueLabels: Record<string, string> = {
  missing_band: "Source band is missing",
  invalid_band: "Source band is not a valid finite range",
  reversed_band: "Source band endpoints are reversed",
  zero_width_band: "Source band has zero width",
  non_representable_span: "Source band exceeds the supported shared numerical precision",
  rounded_midpoint_outside_band: "Rounded midpoint falls outside the source band",
  overlapping_band: "Source band overlaps another category band",
  category_order_invalid: "Source bands contradict the category order",
  gap_between_bands: "There is a gap between category bands",
  missing_weights: "One or more authored weights are missing",
  invalid_weights: "Authored weights are invalid",
  weight_total_not_one: "Authored weights do not total one",
  unknown_education: "Education scenario is unknown; target is unavailable",
  als_not_applicable: "Education is not applicable to the ALS pathway",
  duplicate_numeric_values: "This candidate repeats a numeric value pattern",
};

function equalJsonValue(left: unknown, right: unknown): boolean {
  if (Object.is(left, right)) return true;
  if (left === null || right === null || typeof left !== "object" || typeof right !== "object") return false;
  if (Array.isArray(left) || Array.isArray(right)) {
    return Array.isArray(left) && Array.isArray(right) && left.length === right.length && left.every((value, index) => equalJsonValue(value, right[index]));
  }
  const leftRecord = left as Record<string, unknown>;
  const rightRecord = right as Record<string, unknown>;
  const leftKeys = Object.keys(leftRecord).sort();
  const rightKeys = Object.keys(rightRecord).sort();
  return leftKeys.length === rightKeys.length && leftKeys.every((key, index) => key === rightKeys[index] && equalJsonValue(leftRecord[key], rightRecord[key]));
}

export function sameReadonlyGeneration(left: unknown, right: unknown): boolean {
  return equalJsonValue(left, right);
}

export function syntheticProfileOrigin(
  profile: { name?: string | null; values?: Record<string, unknown>; target_y?: number | null; generation?: Record<string, unknown> | null },
  metricKeys: string[],
): string {
  const generation = profile.generation as {
    original_name?: string | null;
    original_values?: Record<string, unknown> | null;
    proposed_y?: number | null;
  } | null | undefined;
  if (!generation) return "Manual";
  const customized =
    (profile.name ?? "") !== (generation.original_name ?? "") ||
    (profile.target_y ?? null) !== (generation.proposed_y ?? null) ||
    metricKeys.some((key) => profile.values?.[key] !== generation.original_values?.[key]);
  return customized ? "Generated + customized" : "Generated";
}

export function syntheticIssueLabel(issue: unknown): string {
  const [code, metric, category] = String(issue).split(":");
  const message = issueLabels[code] ?? "Review this synthetic proposal";
  const metricLabel = metricLabels[metric];
  const categoryLabel = categoryLabels[category];
  return [message, metricLabel, categoryLabel].filter(Boolean).join(" · ");
}

export function syntheticEducationScenarioLabel(scenario: unknown): string {
  if (!scenario || typeof scenario !== "object") return "Unknown · no numeric education equivalent";
  const value = scenario as { kind?: string; pathway?: string; category?: string | null };
  if (value.kind === "als" || value.pathway === "als") return "ALS · education not applicable";
  if (value.kind !== "synthetic" || !value.category) return "Unknown · no numeric education equivalent";
  const pathway = value.pathway === "new" ? "New" : value.pathway === "transferee" ? "Transferee" : "Unknown";
  return `${pathway} · fictional ${categoryLabels[value.category] ?? "education category"}`;
}

export function syntheticIssueList(issues: unknown): string[] {
  return Array.isArray(issues) ? issues.map(syntheticIssueLabel) : [];
}
