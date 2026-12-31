import { describe, it, expect, vi, beforeEach, afterEach } from "vitest";
import ScrollspyController from "../../../assets/controllers/scrollspy_controller";
import { startController } from "../helpers/stimulus";

const HTML = `
  <nav data-controller="scrollspy" data-scrollspy-offset-value="100">
    <a id="la" href="#a" data-scrollspy-target="link" data-action="scrollspy#select">A</a>
    <a id="lb" href="#b" data-scrollspy-target="link" data-action="scrollspy#select">B</a>
    <a id="lc" href="#c" data-scrollspy-target="link" data-action="scrollspy#select">C</a>
  </nav>
  <section id="a"></section>
  <section id="b"></section>
  <section id="c"></section>
`;

function placeSections(tops: Record<string, number>): void {
  for (const [id, top] of Object.entries(tops)) {
    const el = document.getElementById(id) as HTMLElement;
    el.getBoundingClientRect = () => ({ top }) as DOMRect;
  }
}

const flush = (): Promise<void> => new Promise((resolve) => setTimeout(resolve, 0));

const active = (): string[] =>
  Array.from(document.querySelectorAll<HTMLElement>("nav a"))
    .filter((a) => a.dataset.active === "true")
    .map((a) => a.id);

describe("ScrollspyController", () => {
  beforeEach(() => {
    // Like a browser: the frame callback runs after the call has returned.
    vi.stubGlobal("requestAnimationFrame", (cb: FrameRequestCallback) => {
      queueMicrotask(() => cb(0));
      return 1;
    });
    vi.stubGlobal("cancelAnimationFrame", vi.fn());
    Object.defineProperty(document.documentElement, "scrollHeight", {
      value: 3000,
      configurable: true,
    });
    Object.defineProperty(window, "innerHeight", { value: 800, configurable: true });
    Object.defineProperty(window, "scrollY", { value: 0, configurable: true });
  });

  afterEach(() => {
    vi.unstubAllGlobals();
  });

  it("activates the first link when the first section is reached", async () => {
    document.body.innerHTML = HTML;
    placeSections({ a: 50, b: 700, c: 1400 });
    await startController(ScrollspyController, HTML, "scrollspy");
    placeSections({ a: 50, b: 700, c: 1400 });
    window.dispatchEvent(new Event("scroll"));
    await flush();

    expect(active()).toEqual(["la"]);
    expect(document.getElementById("la")?.getAttribute("aria-current")).toBe("location");
    expect(document.getElementById("lb")?.hasAttribute("aria-current")).toBe(false);
  });

  it("activates the last section whose top passed the offset", async () => {
    await startController(ScrollspyController, HTML, "scrollspy");
    placeSections({ a: -600, b: 80, c: 700 });
    window.dispatchEvent(new Event("scroll"));
    await flush();

    expect(active()).toEqual(["lb"]);
  });

  it("keeps the reached section while far from the bottom", async () => {
    await startController(ScrollspyController, HTML, "scrollspy");
    // Absolute tops: a=0, b=1000, c=2400 (c can never reach the offset line).
    Object.defineProperty(window, "scrollY", { value: 1500, configurable: true });
    placeSections({ a: -1500, b: -500, c: 900 });
    window.dispatchEvent(new Event("scroll"));
    await flush();

    expect(active()).toEqual(["lb"]);
  });

  it("advances to the unreachable last section only at the very bottom", async () => {
    await startController(ScrollspyController, HTML, "scrollspy");
    Object.defineProperty(window, "scrollY", { value: 2200, configurable: true });
    placeSections({ a: -2200, b: -1200, c: 200 });
    window.dispatchEvent(new Event("scroll"));
    await flush();

    expect(active()).toEqual(["lc"]);
  });

  it("steps through several unreachable sections while scrolling the last stretch", async () => {
    const html = HTML.replace(
      '<section id="c"></section>',
      '<section id="c"></section><section id="d"></section>',
    ).replace(
      '<a id="lc" href="#c" data-scrollspy-target="link" data-action="scrollspy#select">C</a>',
      '<a id="lc" href="#c" data-scrollspy-target="link" data-action="scrollspy#select">C</a>' +
        '<a id="ld" href="#d" data-scrollspy-target="link" data-action="scrollspy#select">D</a>',
    );
    document.body.innerHTML = html;
    await startController(ScrollspyController, html, "scrollspy");

    // Absolute tops: a=0, b=1000, c=2350, d=2450; maxScroll=2200, so c and d
    // can never reach the offset line. lastTop = 900, span = 1300.
    const at = async (scrollY: number): Promise<string[]> => {
      Object.defineProperty(window, "scrollY", { value: scrollY, configurable: true });
      placeSections({ a: -scrollY, b: 1000 - scrollY, c: 2350 - scrollY, d: 2450 - scrollY });
      window.dispatchEvent(new Event("scroll"));
    await flush();
      return active();
    };

    expect(await at(1200)).toEqual(["lb"]);
    expect(await at(1700)).toEqual(["lc"]);
    expect(await at(2200)).toEqual(["ld"]);
  });

  it("activates a link immediately on click", async () => {
    await startController(ScrollspyController, HTML, "scrollspy");
    document.getElementById("lc")?.click();

    expect(active()).toEqual(["lc"]);
  });

  it("stops listening after disconnect", async () => {
    const { application, element } = await startController(
      ScrollspyController,
      HTML,
      "scrollspy",
    );
    const spy = vi.spyOn(window, "removeEventListener");
    element.removeAttribute("data-controller");
    await new Promise<void>((resolve) => queueMicrotask(resolve));

    expect(spy).toHaveBeenCalledWith("scroll", expect.any(Function));
    application.stop();
  });
});
