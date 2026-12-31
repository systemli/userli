import { describe, it, expect } from "vitest";
import DropdownController from "../../../assets/controllers/dropdown_controller";
import { startController } from "../helpers/stimulus";

const ANIMATED_HTML = `
  <div data-controller="dropdown">
    <button data-dropdown-target="button"
            data-action="dropdown#toggle">Menu</button>
    <div data-dropdown-target="menu" data-state="closed">
      <a href="/a">Item A</a>
      <a href="/b">Item B</a>
    </div>
    <svg data-dropdown-target="arrow" data-state="closed"></svg>
  </div>`;

const SIMPLE_HTML = `
  <div data-controller="dropdown" data-dropdown-mode-value="simple">
    <button data-dropdown-target="button"
            data-action="dropdown#toggle">Menu</button>
    <div data-dropdown-target="menu" data-state="closed">
      <a href="/a">Item A</a>
    </div>
    <svg data-dropdown-target="iconOpen"></svg>
    <svg data-dropdown-target="iconClose" class="hidden"></svg>
  </div>`;

describe("DropdownController", () => {
  describe("animated mode (default)", () => {
    it("sets data-state to open on the element and menu", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const menu = element.querySelector("[data-dropdown-target='menu']")!;
      const button = element.querySelector("button")!;

      button.click();

      expect((menu as HTMLElement).dataset.state).toBe("open");
      expect((element as HTMLElement).dataset.state).toBe("open");
    });

    it("sets data-state back to closed", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const menu = element.querySelector("[data-dropdown-target='menu']")!;
      const button = element.querySelector("button")!;

      // Open then close
      button.click();
      button.click();

      expect((menu as HTMLElement).dataset.state).toBe("closed");
      expect((element as HTMLElement).dataset.state).toBe("closed");
    });

    it("sets data-state on the arrow target", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const arrow = element.querySelector("[data-dropdown-target='arrow']")!;
      const button = element.querySelector("button")!;

      button.click();
      expect((arrow as unknown as HTMLElement).dataset.state).toBe("open");

      button.click();
      expect((arrow as unknown as HTMLElement).dataset.state).toBe("closed");
    });

    it("sets aria-expanded on the button target", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const button = element.querySelector("button")!;

      button.click();
      expect(button.getAttribute("aria-expanded")).toBe("true");

      button.click();
      expect(button.getAttribute("aria-expanded")).toBe("false");
    });
  });

  describe("simple mode", () => {
    it("flips data-state on the menu", async () => {
      const { element } = await startController(
        DropdownController,
        SIMPLE_HTML,
        "dropdown",
      );

      const menu = element.querySelector("[data-dropdown-target='menu']")!;
      const button = element.querySelector("button")!;

      button.click();
      expect((menu as HTMLElement).dataset.state).toBe("open");

      button.click();
      expect((menu as HTMLElement).dataset.state).toBe("closed");
    });

    it("swaps iconOpen and iconClose targets", async () => {
      const { element } = await startController(
        DropdownController,
        SIMPLE_HTML,
        "dropdown",
      );

      const iconOpen = element.querySelector(
        "[data-dropdown-target='iconOpen']",
      )!;
      const iconClose = element.querySelector(
        "[data-dropdown-target='iconClose']",
      )!;
      const button = element.querySelector("button")!;

      // Open: iconOpen hidden, iconClose visible
      button.click();
      expect(iconOpen.classList.contains("hidden")).toBe(true);
      expect(iconClose.classList.contains("hidden")).toBe(false);

      // Close: iconOpen visible, iconClose hidden
      button.click();
      expect(iconOpen.classList.contains("hidden")).toBe(false);
      expect(iconClose.classList.contains("hidden")).toBe(true);
    });
  });

  describe("keyboard and outside click", () => {
    it("closes on Escape and focuses the button", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const menu = element.querySelector("[data-dropdown-target='menu']")!;
      const button = element.querySelector("button")!;

      button.click();
      expect((menu as HTMLElement).dataset.state).toBe("open");

      document.dispatchEvent(
        new KeyboardEvent("keydown", { key: "Escape", bubbles: true }),
      );

      expect((menu as HTMLElement).dataset.state).toBe("closed");
      expect(document.activeElement).toBe(button);
    });

    it("closes on outside click", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const menu = element.querySelector("[data-dropdown-target='menu']")!;
      const button = element.querySelector("button")!;

      button.click();
      expect((menu as HTMLElement).dataset.state).toBe("open");

      // Click outside
      document.dispatchEvent(new Event("click", { bubbles: true }));

      expect((menu as HTMLElement).dataset.state).toBe("closed");
    });

    it("does not close on click inside the element", async () => {
      const { element } = await startController(
        DropdownController,
        ANIMATED_HTML,
        "dropdown",
      );

      const menu = element.querySelector("[data-dropdown-target='menu']")!;
      const button = element.querySelector("button")!;

      button.click();
      expect((menu as HTMLElement).dataset.state).toBe("open");

      // Click inside the dropdown element
      const link = element.querySelector("a")!;
      link.dispatchEvent(new Event("click", { bubbles: true }));

      expect((menu as HTMLElement).dataset.state).toBe("open");
    });
  });
});
