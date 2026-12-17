// @vitest-environment jsdom

import { cleanup, fireEvent, render, screen } from "@testing-library/svelte";
import { afterEach, describe, expect, it, vi } from "vitest";
import ManualProfileEditor from "../../resources/js/Components/admission-support/ManualProfileEditor.svelte";

afterEach(() => {
  cleanup();
  vi.restoreAllMocks();
});

const values = {
  gwa: 0,
  LOGIC: 1.25,
  PROFILE_VERBAL: 2,
  PROFILE_QUANT: 3,
  SPATIAL: 4,
  MEMORY: 5,
  LANGUAGE: 6,
};
const fields = [
  "GWA",
  "General",
  "Verbal",
  "Numerical",
  "Spatial",
  "Perceptual",
  "Manual",
];
const labels = [
  "gwa",
  "LOGIC",
  "PROFILE_VERBAL",
  "PROFILE_QUANT",
  "SPATIAL",
  "MEMORY",
  "LANGUAGE",
];

async function fillRequired() {
  for (let index = 0; index < fields.length; index += 1) {
    await fireEvent.input(screen.getByLabelText(fields[index]), {
      target: { value: String(values[labels[index] as keyof typeof values]) },
    });
  }
}

describe("ManualProfileEditor", () => {
  it("adds a complete profile with zero and optional null target while preserving all other content", async () => {
    vi.spyOn(crypto, "randomUUID").mockReturnValue(
      "A1234567-89AB-CDEF-0123-456789ABCDEF",
    );
    const content = {
      unrelated: { retained: true },
      categories: { highly: { gwa: { from: 1, to: 2 } } },
    };
    const onChange = vi.fn();
    render(ManualProfileEditor, { props: { content, onChange } });
    await fireEvent.click(screen.getByRole("button", { name: "Add profile" }));
    await fireEvent.input(screen.getByLabelText("Optional name"), {
      target: { value: "  Manual sample  " },
    });
    await fillRequired();
    await fireEvent.click(
      screen.getByRole("button", { name: "Apply to course draft" }),
    );
    expect(onChange).toHaveBeenCalledWith({
      ...content,
      profiles: {
        "a1234567-89ab-cdef-0123-456789abcdef": {
          name: "Manual sample",
          values,
        },
      },
    });
    vi.restoreAllMocks();
  });

  it("rejects missing cells, accepts target zero, preserves ID on edit, and cancels without emitting", async () => {
    vi.spyOn(crypto, "randomUUID").mockReturnValue(
      "11111111-1111-4111-8111-111111111111",
    );
    let content = { profiles: {} as Record<string, unknown> };
    const onChange = vi.fn((next: typeof content) => {
      content = next;
      view.rerender({ content, onChange });
    });
    const view = render(ManualProfileEditor, { props: { content, onChange } });
    await fireEvent.click(screen.getByRole("button", { name: "Add profile" }));
    await fireEvent.click(
      screen.getByRole("button", { name: "Apply to course draft" }),
    );
    expect(screen.getByRole("alert").textContent).toContain("GWA is required.");
    expect(onChange).not.toHaveBeenCalled();
    await fillRequired();
    await fireEvent.input(screen.getByLabelText("Optional draft target"), {
      target: { value: "0" },
    });
    await fireEvent.click(
      screen.getByRole("button", { name: "Apply to course draft" }),
    );
    expect(content.profiles["11111111-1111-4111-8111-111111111111"]).toEqual({
      values,
      target_y: 0,
    });
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await fireEvent.input(screen.getByLabelText("GWA"), {
      target: { value: "9" },
    });
    await fireEvent.click(
      screen.getByRole("button", { name: "Apply to course draft" }),
    );
    expect(Object.keys(content.profiles)).toEqual([
      "11111111-1111-4111-8111-111111111111",
    ]);
    expect(content.profiles["11111111-1111-4111-8111-111111111111"]).toEqual({
      values: { ...values, gwa: 9 },
      target_y: 0,
    });
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await fireEvent.input(screen.getByLabelText("GWA"), {
      target: { value: "99" },
    });
    const beforeCancel = onChange.mock.calls.length;
    await fireEvent.click(
      screen.getByRole("button", { name: "Cancel local form" }),
    );
    expect(onChange).toHaveBeenCalledTimes(beforeCancel);
    expect(screen.getByText("9")).toBeTruthy();
    vi.restoreAllMocks();
  });

  it("uses in-page remove confirmation, preserves saved records until confirm, and keeps read-only profiles visible", async () => {
    const id = "11111111-1111-4111-8111-111111111111";
    const content = {
      metadata: "keep",
      profiles: { [id]: { name: "Real profile", values } },
    };
    const onChange = vi.fn();
    const view = render(ManualProfileEditor, { props: { content, onChange } });
    await fireEvent.click(
      screen.getByRole("button", { name: "Remove Real profile" }),
    );
    expect(
      screen.getByRole("group", { name: "Confirm profile removal" }),
    ).toBeTruthy();
    await fireEvent.click(screen.getByRole("button", { name: "Keep profile" }));
    expect(onChange).not.toHaveBeenCalled();
    await fireEvent.click(
      screen.getByRole("button", { name: "Remove Real profile" }),
    );
    await fireEvent.click(
      screen.getByRole("button", { name: "Confirm remove" }),
    );
    expect(onChange).toHaveBeenCalledWith({ metadata: "keep", profiles: {} });
    view.unmount();
    render(ManualProfileEditor, {
      props: { content, readOnly: true, onChange },
    });
    expect(screen.getByText("Real profile")).toBeTruthy();
    expect(screen.queryByRole("button", { name: "Add profile" })).toBeNull();
    expect(
      screen.queryByRole("button", { name: "Remove Real profile" }),
    ).toBeNull();
    expect(screen.queryByRole("button", { name: "Edit profile" })).toBeNull();
  });

  it("preserves a dirty local form through external content refresh and signals state; reports same-profile conflict", async () => {
    const id = "11111111-1111-4111-8111-111111111111";
    const saved = { name: "Before", values };
    let content = { profiles: { [id]: saved } };
    const onstatechange = vi.fn();
    const onChange = vi.fn();
    const view = render(ManualProfileEditor, {
      props: { content, onChange, onstatechange },
    });
    await fireEvent.click(
      screen.getByRole("button", { name: /Open profile Before/ }),
    );
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await fireEvent.input(screen.getByLabelText("Optional name"), {
      target: { value: "My local edit" },
    });
    expect(onstatechange).toHaveBeenLastCalledWith(
      expect.objectContaining({
        dirty: true,
        state: expect.objectContaining({
          form: expect.objectContaining({ name: "My local edit" }),
          formOpen: true,
        }),
      }),
    );
    content = { profiles: { [id]: { name: "External edit", values } } };
    await view.rerender({ content, onChange, onstatechange });
    expect(screen.getByLabelText("Optional name")).toHaveProperty(
      "value",
      "My local edit",
    );
    expect(screen.getByRole("alert").textContent).toContain(
      "changed elsewhere",
    );
    expect(
      screen.getByRole("button", { name: "Apply to course draft" }),
    ).toHaveProperty("disabled", true);
  });

  it("blocks a pristine edit from overwriting a newer saved profile", async () => {
    const id = "11111111-1111-4111-8111-111111111111";
    const onChange = vi.fn();
    const view = render(ManualProfileEditor, {
      props: {
        content: {
          profiles: { [id]: { name: "Before", values, target_y: 0.25 } },
        },
        onChange,
      },
    });
    await fireEvent.click(
      screen.getByRole("button", { name: /Open profile Before/ }),
    );
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await view.rerender({
      content: {
        profiles: { [id]: { name: "After", values, target_y: 0.75 } },
      },
      onChange,
    });
    expect(screen.getByLabelText("Optional draft target")).toHaveProperty(
      "value",
      "0.25",
    );
    expect(
      screen.getByRole("button", { name: "Apply to course draft" }),
    ).toHaveProperty("disabled", true);
    expect(onChange).not.toHaveBeenCalled();
    await fireEvent.click(
      screen.getByRole("button", { name: "Cancel local form" }),
    );
    expect(screen.getByText("Draft target: 0.75")).toBeTruthy();
  });
  it("prevents replacing dirty add and edit forms through add, selection, and removal controls", async () => {
    const firstId = "11111111-1111-4111-8111-111111111111";
    const secondId = "22222222-2222-4222-8222-222222222222";
    const content = {
      profiles: {
        [firstId]: { name: "First", values },
        [secondId]: { name: "Second", values },
      },
    };
    render(ManualProfileEditor, { props: { content } });
    await fireEvent.click(
      screen.getByRole("button", { name: /Open profile First/ }),
    );
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await fireEvent.input(screen.getByLabelText("Optional name"), {
      target: { value: "Unsaved local edit" },
    });
    expect(screen.getByRole("button", { name: "Add profile" })).toHaveProperty(
      "disabled",
      true,
    );
    expect(
      screen.getByRole("button", { name: /Open profile Second/ }),
    ).toHaveProperty("disabled", true);
    expect(screen.getByRole("button", { name: "Remove First" })).toHaveProperty(
      "disabled",
      true,
    );
    expect(screen.getByLabelText("Optional name")).toHaveProperty(
      "value",
      "Unsaved local edit",
    );
    await fireEvent.click(
      screen.getByRole("button", { name: "Cancel local form" }),
    );
    await fireEvent.click(screen.getByRole("button", { name: "Add profile" }));
    await fireEvent.input(screen.getByLabelText("GWA"), {
      target: { value: "unfinished" },
    });
    expect(screen.getByRole("button", { name: "Add profile" })).toHaveProperty(
      "disabled",
      true,
    );
    expect(
      screen.getByRole("button", { name: /Open profile Second/ }),
    ).toHaveProperty("disabled", true);
  });

  it("compares saved profile fields independent of key order and detects conflict on restored dirty state", async () => {
    const id = "11111111-1111-4111-8111-111111111111";
    const generation = { generator_identity: "synthetic-quarter-v1", pattern: { gwa: "good", LOGIC: "less" } };
    const saved = { name: "Before", target_y: 0, values, generation };
    const initialState = {
      selectedId: id,
      formProfileId: id,
      baseline: saved,
      form: {
        name: "Local edit",
        target_y: "0",
        ...Object.fromEntries(
          labels.map((key) => [
            key,
            String(values[key as keyof typeof values]),
          ]),
        ),
      },
      dirty: true,
      formOpen: true,
    };
    const reordered = {
      profiles: {
        [id]: {
          values: {
            LANGUAGE: 6,
            MEMORY: 5,
            SPATIAL: 4,
            PROFILE_QUANT: 3,
            PROFILE_VERBAL: 2,
            LOGIC: 1.25,
            gwa: 0,
          },
          target_y: 0,
          name: "Before",
          generation: { pattern: { LOGIC: "less", gwa: "good" }, generator_identity: "synthetic-quarter-v1" },
        },
      },
    };
    const view = render(ManualProfileEditor, {
      props: { content: reordered, initialState },
    });
    expect(screen.queryByText(/changed elsewhere/)).toBeNull();
    expect(screen.getByLabelText("Optional name")).toHaveProperty(
      "value",
      "Local edit",
    );

    const changed = {
      profiles: { [id]: { name: "Changed", target_y: 0, values } },
    };
    await view.rerender({ content: changed, initialState });
    expect(screen.getByRole("alert").textContent).toContain(
      "changed elsewhere",
    );
  });
  it("preserves generated provenance on edits and exposes it as read-only", async () => {
    const generation = {
      generator_identity: "synthetic-quarter-v1",
      candidate_id: "a".repeat(64),
      source_revision_identity: "revision-4",
      source_content_sha256: "b".repeat(64),
      pattern: Object.fromEntries(labels.map((key) => [key, "good"])),
      anchor: "midpoint",
      education_scenario: { kind: "unknown", pathway: "unknown", category: null },
      original_name: "Generated sample",
      original_values: values,
      proposed_y: null,
      issues: ["missing_band:gwa"],
    };
    let content = { profiles: { generated: { name: "Generated sample", values, target_y: null, generation } } };
    let rerender: ((props: {
      content: typeof content;
      onChange: (next: typeof content) => void;
    }) => void) | null = null;
    const onChange = vi.fn<(next: typeof content) => void>();
    onChange.mockImplementation((next) => {
      content = next;
      if (rerender === null) {
        throw new Error('Manual profile render callback is not ready.');
      }
      rerender({ content, onChange });
    });
    const view = render(ManualProfileEditor, { props: { content, onChange } });
    rerender = view.rerender;
    await fireEvent.click(screen.getByRole("button", { name: /Open profile Generated sample/ }));
    await fireEvent.click(screen.getByText("Read-only generation provenance"));
    expect(screen.getByText("revision-4")).toBeTruthy();
    expect(screen.getByText("Rule identity").nextElementSibling?.textContent).toBe("synthetic-quarter-v1");
    expect(screen.getByText("Unknown · no numeric education equivalent")).toBeTruthy();
    expect(screen.getByText("Source band is missing · GWA")).toBeTruthy();
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await fireEvent.input(screen.getByLabelText("Optional name"), { target: { value: "Customized sample" } });
    await fireEvent.input(screen.getByLabelText("Optional draft target"), { target: { value: "0" } });
    await fireEvent.click(screen.getByRole("button", { name: "Apply to course draft" }));
    expect(content.profiles.generated.generation).toEqual(generation);
    expect(content.profiles.generated.target_y).toBe(0);
  });

  it("filters origins from actual generated customization, including zero versus null targets", async () => {
    const generation = {
      generator_identity: "synthetic-quarter-v1",
      original_name: "Generated",
      original_values: values,
      proposed_y: null,
    };
    const content = {
      profiles: {
        manual: { name: "Manual entry", values },
        generated: { name: "Generated", values, target_y: null, generation },
        customized: {
          name: "Generated",
          values,
          target_y: 0,
          generation,
        },
      },
    };
    render(ManualProfileEditor, { props: { content } });

    await fireEvent.change(screen.getByLabelText("Origin"), {
      target: { value: "manual" },
    });
    expect(screen.getByRole("button", { name: /Open profile Manual entry/ })).toBeTruthy();
    expect(screen.queryByRole("button", { name: /Open profile Generated/ })).toBeNull();

    await fireEvent.change(screen.getByLabelText("Origin"), {
      target: { value: "generated" },
    });
    expect(screen.getByRole("button", { name: "Open profile Generated (generated)" })).toBeTruthy();
    expect(screen.queryByRole("button", { name: "Open profile Generated (customized)" })).toBeNull();

    await fireEvent.change(screen.getByLabelText("Origin"), {
      target: { value: "customized" },
    });
    expect(screen.getByRole("button", { name: "Open profile Generated (customized)" })).toBeTruthy();
    expect(screen.queryByRole("button", { name: "Open profile Generated (generated)" })).toBeNull();
  });

  it("sorts colliding names by stable ID and restores presentation state without losing dirty input", async () => {
    const lowerId = "11111111-1111-4111-8111-111111111111";
    const higherId = "22222222-2222-4222-8222-222222222222";
    const content = {
      profiles: {
        [higherId]: { name: "Same name", values },
        zebra: { name: "Zebra", values },
        [lowerId]: { name: "Same name", values },
      },
    };
    const onstatechange = vi.fn();
    const onChange = vi.fn();
    const view = render(ManualProfileEditor, {
      props: { content, onstatechange, onChange },
    });

    const getOpenButtons = () =>
      screen.getAllByRole("button", { name: /Open profile/ });
    expect(getOpenButtons().map((button) => button.getAttribute("aria-label"))).toEqual([
      `Open profile Same name (${lowerId})`,
      `Open profile Same name (${higherId})`,
      "Open profile Zebra (zebra)",
    ]);
    await fireEvent.change(screen.getByLabelText("Order"), {
      target: { value: "name-desc" },
    });
    expect(getOpenButtons().map((button) => button.getAttribute("aria-label"))).toEqual([
      "Open profile Zebra (zebra)",
      `Open profile Same name (${lowerId})`,
      `Open profile Same name (${higherId})`,
    ]);

    await fireEvent.click(getOpenButtons()[0]);
    await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
    await fireEvent.input(screen.getByLabelText("Optional name"), {
      target: { value: "Unsaved profile edit" },
    });
    await fireEvent.input(screen.getByLabelText("Search profiles"), {
      target: { value: "Same name" },
    });
    await fireEvent.change(screen.getByLabelText("Order"), {
      target: { value: "name-asc" },
    });
    await fireEvent.change(screen.getByLabelText("Origin"), {
      target: { value: "manual" },
    });
    expect(screen.getByLabelText("Optional name")).toHaveProperty(
      "value",
      "Unsaved profile edit",
    );
    expect(getOpenButtons()).toHaveLength(2);

    const state = onstatechange.mock.lastCall?.[0].state;
    expect(state).toEqual(
      expect.objectContaining({
        search: "Same name",
        originFilter: "manual",
        order: "name-asc",
        dirty: true,
      }),
    );
    expect(onChange).not.toHaveBeenCalled();
    expect(content.profiles.zebra.name).toBe("Zebra");
    view.unmount();
    render(ManualProfileEditor, { props: { content, initialState: state } });
    expect(screen.getByLabelText("Search profiles")).toHaveProperty(
      "value",
      "Same name",
    );
    expect(screen.getByLabelText("Order")).toHaveProperty(
      "value",
      "name-asc",
    );
    expect(screen.getByLabelText("Origin")).toHaveProperty(
      "value",
      "manual",
    );
    expect(screen.getByLabelText("Optional name")).toHaveProperty(
      "value",
      "Unsaved profile edit",
    );
    expect(screen.getAllByRole("button", { name: /Open profile/ })).toHaveLength(2);
  });
});

it("explicitly selects a fictional context without changing profile values and permits flag-off removal", async () => {
  const id = "11111111-1111-4111-8111-111111111111";
  let content = { profiles: { [id]: { name: "Synthetic sample", values, target_y: 0 } } };
  const onChange = vi.fn((next) => { content = next; view.rerender({ content, onChange }); });
  const view = render(ManualProfileEditor, { content, onChange, syntheticCmiEnabled: true });
  await fireEvent.click(screen.getByRole("button", { name: `Open profile Synthetic sample (${id})` }));
  await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
  const include = screen.getByLabelText("Include in synthetic model context");
  expect((include as HTMLInputElement).checked).toBe(false);
  await fireEvent.click(include);
  await fireEvent.change(screen.getByLabelText("Fictional education pathway"), { target: { value: "transferee" } });
  await fireEvent.change(screen.getByLabelText("Fictional education alignment"), { target: { value: "good" } });
  await fireEvent.click(screen.getByRole("button", { name: "Apply to course draft" }));
  expect(onChange.mock.lastCall?.[0].synthetic_context).toEqual({
    definition: "synthetic-cmi-onehot-v1", profiles: { [id]: { pathway: "transferee", category: "good" } },
  });
  expect(content.profiles[id]).toEqual({ name: "Synthetic sample", values, target_y: 0 });
  await view.rerender({ content, onChange, syntheticCmiEnabled: false });
  await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
  expect((screen.getByLabelText("Fictional education pathway") as HTMLSelectElement).disabled).toBe(true);
  await fireEvent.click(screen.getByLabelText("Include in synthetic model context"));
  await fireEvent.click(screen.getByRole("button", { name: "Apply to course draft" }));
  expect(onChange.mock.lastCall?.[0].synthetic_context.profiles).toEqual({});
});

it("treats education-only remote edits as conflicts and clears dangling selections on confirmed profile removal", async () => {
  const id = "11111111-1111-4111-8111-111111111111";
  const content = {
    profiles: { [id]: { name: "Synthetic sample", values, target_y: 0 } },
    synthetic_context: { definition: "synthetic-cmi-onehot-v1", profiles: { [id]: { pathway: "new", category: "good" } } },
  };
  const onChange = vi.fn();
  const view = render(ManualProfileEditor, { content, onChange, syntheticCmiEnabled: true });
  await fireEvent.click(screen.getByRole("button", { name: `Open profile Synthetic sample (${id})` }));
  await fireEvent.click(screen.getByRole("button", { name: "Edit profile" }));
  await fireEvent.input(screen.getByLabelText("Optional name"), { target: { value: "Local edit" } });
  const remote = { ...content, synthetic_context: { ...content.synthetic_context, profiles: { [id]: { pathway: "als", category: null } } } };
  await view.rerender({ content: remote, onChange, syntheticCmiEnabled: true });
  expect(screen.getByRole("alert").textContent).toContain("changed elsewhere");
  expect((screen.getByRole("button", { name: "Apply to course draft" }) as HTMLButtonElement).disabled).toBe(true);
  await fireEvent.click(screen.getByRole("button", { name: "Cancel local form" }));
  await fireEvent.click(screen.getByRole("button", { name: "Remove Synthetic sample" }));
  await fireEvent.click(screen.getByRole("button", { name: "Confirm remove" }));
  expect(onChange.mock.lastCall?.[0].profiles).toEqual({});
  expect(onChange.mock.lastCall?.[0].synthetic_context.profiles).toEqual({});
});
