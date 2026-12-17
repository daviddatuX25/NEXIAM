// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen, waitFor } from "@testing-library/svelte";
import { afterEach, describe, expect, it, vi } from "vitest";
import SyntheticProfilePreview from "../../resources/js/Components/admission-support/SyntheticProfilePreview.svelte";

afterEach(() => cleanup());

const metrics = ["gwa", "LOGIC", "PROFILE_VERBAL", "PROFILE_QUANT", "SPATIAL", "MEMORY", "LANGUAGE"];
function candidate(id: string, { y = null, canAdd = true, issues = [] }: { y?: number | null; canAdd?: boolean; issues?: string[] } = {}) {
  return {
    candidate_id: id.repeat(64),
    name: `Synthetic ${id}`,
    values: Object.fromEntries(metrics.map((key, index) => [key, index === 0 ? 0 : index])),
    target_y: y,
    can_add: canAdd,
    generation: {
      anchor: "lower",
      source_revision_identity: "revision-1",
      source_content_sha256: "a".repeat(64),
      issues,
    },
  };
}

const response = {
  source: { revision_identity: "revision-1", content_sha256: "a".repeat(64) },
  candidates: [candidate("a", { y: 0 }), candidate("b", { y: null, issues: ["missing_band:LOGIC"] })],
};

describe("SyntheticProfilePreview", () => {
  it("starts collapsed, previews without writes, retains null versus zero, selects and locally adds only addable rows", async () => {
    const fetchPreview = vi.fn(async (_request: { source_revision_identity: string; settings: { pathway: string; include_synthetic_education: boolean; mixed_patterns: string[] } }) => response);
    const onAdd = vi.fn(() => true);
    render(SyntheticProfilePreview, { props: { revision: "revision-1", fetchPreview, onAdd } });
    expect(screen.queryByRole("button", { name: "Preview demo profiles" })).toBeNull();
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Preview demo profiles" }));
    await screen.findByRole("list", { name: "Preview candidates" });
    expect(fetchPreview).toHaveBeenCalledTimes(1);
    expect(fetchPreview.mock.calls[0][0]).toEqual({ source_revision_identity: "revision-1", settings: { pathway: "unknown", include_synthetic_education: false, mixed_patterns: [] } });
    expect(onAdd).not.toHaveBeenCalled();
    expect(screen.getByText(/proposed y: 0$/)).toBeTruthy();
    expect(screen.getByText(/proposed y: Unavailable$/)).toBeTruthy();
    await fireEvent.click(screen.getByRole("checkbox", { name: "Select Synthetic a" }));
    await fireEvent.click(screen.getByRole("checkbox", { name: "Select Synthetic b" }));
    expect(screen.getByRole("button", { name: "Add selected to draft (2)" })).toBeTruthy();
    await fireEvent.click(screen.getByRole("button", { name: /Add selected to draft/ }));
    expect(onAdd).toHaveBeenCalledWith({ preview: response, candidateIds: ["a".repeat(64), "b".repeat(64)] });
  });

  it("ignores a late preview after settings change while keeping the chosen pathway", async () => {
    const { promise, resolve } = Promise.withResolvers();
    const fetchPreview = vi.fn(() => promise);
    render(SyntheticProfilePreview, { props: { revision: "revision-1", fetchPreview, onAdd: vi.fn() } });
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Preview demo profiles" }));
    await fireEvent.change(screen.getByLabelText("Fictional education pathway"), { target: { value: "new" } });
    await fireEvent.click(screen.getByLabelText("Include fictional education scenario"));
    resolve(response);
    await waitFor(() => expect(screen.queryByRole("list", { name: "Preview candidates" })).toBeNull());
    expect(screen.getByLabelText("Fictional education pathway")).toHaveProperty("value", "new");
    expect(screen.queryByRole("button", { name: /Add selected/ })).toBeNull();
  });

  it("invalidates an existing preview when its saved source changes", async () => {
    const fetchPreview = vi.fn(async () => response);
    const view = render(SyntheticProfilePreview, { props: { revision: "revision-1", fetchPreview, onAdd: vi.fn() } });
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Preview demo profiles" }));
    await screen.findByRole("list", { name: "Preview candidates" });
    await view.rerender({ revision: "revision-2", fetchPreview, onAdd: vi.fn() });
    expect(screen.getAllByRole("status").some((node) => /stale/i.test(node.textContent))).toBe(true);
    expect(screen.queryByRole("list", { name: "Preview candidates" })).toBeNull();
    expect(fetchPreview).toHaveBeenCalledTimes(1);
  });

  it("blocks source-dirty preview and duplicate or incomplete candidate selection", async () => {
    const fetchPreview = vi.fn(async () => ({ ...response, candidates: [candidate("a", { canAdd: false }), candidate("c")] }));
    const onAdd = vi.fn();
    const { rerender } = render(SyntheticProfilePreview, { props: { revision: "revision-1", sourceDirty: true, fetchPreview, onAdd, existingCandidateIds: ["c".repeat(64)] } });
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    expect(screen.getByRole("button", { name: "Preview demo profiles" })).toHaveProperty("disabled", true);
    expect(fetchPreview).not.toHaveBeenCalled();
    await rerender({ revision: "revision-1", sourceDirty: false, fetchPreview, onAdd, existingCandidateIds: ["c".repeat(64)] });
    await fireEvent.click(screen.getByRole("button", { name: "Preview demo profiles" }));
    await screen.findByRole("list", { name: "Preview candidates" });
    expect(screen.getByRole("checkbox", { name: "Select Synthetic a" })).toHaveProperty("disabled", true);
    expect(screen.getByRole("checkbox", { name: "Select Synthetic c" })).toHaveProperty("disabled", true);
    await fireEvent.click(screen.getByRole("button", { name: /Add selected to draft/ }));
    expect(onAdd).not.toHaveBeenCalled();
  });
  it("keeps preview and settings when returning to profiles, and collapses after successful local add", async () => {
    const fetchPreview = vi.fn(async () => response);
    const onAdd = vi.fn(() => true);
    render(SyntheticProfilePreview, { props: { revision: "revision-1", sourceVersion: 7, fetchPreview, onAdd } });
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Preview demo profiles" }));
    await screen.findByRole("list", { name: "Preview candidates" });
    await fireEvent.click(screen.getByRole("button", { name: "Back to profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    expect(screen.getByRole("list", { name: "Preview candidates" })).toBeTruthy();
    await fireEvent.click(screen.getByRole("checkbox", { name: "Select Synthetic a" }));
    await fireEvent.click(screen.getByRole("button", { name: /Add selected to draft/ }));
    expect(onAdd).toHaveBeenCalledTimes(1);
    expect(screen.getByRole("button", { name: "Generate demo profiles" })).toBeTruthy();
  });

  it("clears protected preview after an authorization denial", async () => {
    const denied = Object.assign(new Error("Forbidden"), { status: 403 });
    const fetchPreview = vi.fn(async () => { throw denied; });
    const onAdd = vi.fn();
    render(SyntheticProfilePreview, { props: { revision: "revision-1", fetchPreview, onAdd } });
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Preview demo profiles" }));
    expect(await screen.findByText(/Access changed or expired/)).toBeTruthy();
    expect(screen.queryByRole("list", { name: "Preview candidates" })).toBeNull();
    expect(screen.getByRole("button", { name: "Preview demo profiles" })).toHaveProperty("disabled", true);
    expect(onAdd).not.toHaveBeenCalled();
  });

  it("requires explicit mixed categories instead of supplying defaults", async () => {
    const fetchPreview = vi.fn(async () => response);
    render(SyntheticProfilePreview, { props: { revision: "revision-1", fetchPreview, onAdd: vi.fn() } });
    await fireEvent.click(screen.getByRole("button", { name: "Generate demo profiles" }));
    await fireEvent.click(screen.getByRole("button", { name: "Add mixed pattern" }));
    expect(screen.getByRole("button", { name: "Preview demo profiles" })).toHaveProperty("disabled", true);
    expect(screen.getByRole("alert").textContent).toMatch(/choose an alignment for all seven/i);
  });
});
