import { Controller } from "@hotwired/stimulus";

/**
 * Scrollspy controller — highlights the navigation link of the section that is
 * currently in view.
 *
 * The active link gets `data-active="true"` and `aria-current="location"`;
 * all others lose them. Style via `data-[active=true]:...` in the template.
 *
 * Usage:
 *   <nav data-controller="scrollspy" data-scrollspy-offset-value="140">
 *     <a href="#a" data-scrollspy-target="link" data-action="scrollspy#select">A</a>
 *     <a href="#b" data-scrollspy-target="link" data-action="scrollspy#select">B</a>
 *   </nav>
 *
 * `offset` is the distance from the viewport top (sticky header height) at
 * which a section counts as "reached".
 */
export default class extends Controller {
  static targets = ["link"];
  static values = { offset: { type: Number, default: 140 } };

  declare readonly linkTargets: HTMLAnchorElement[];
  declare offsetValue: number;

  private frame: number | null = null;
  private onScroll = (): void => {
    if (this.frame !== null) return;
    this.frame = window.requestAnimationFrame(() => {
      this.frame = null;
      this.update();
    });
  };

  connect(): void {
    window.addEventListener("scroll", this.onScroll, { passive: true });
    window.addEventListener("resize", this.onScroll, { passive: true });
    this.update();
  }

  disconnect(): void {
    window.removeEventListener("scroll", this.onScroll);
    window.removeEventListener("resize", this.onScroll);
    if (this.frame !== null) {
      window.cancelAnimationFrame(this.frame);
      this.frame = null;
    }
  }

  /** Mark a link active right away on click, before the smooth scroll ends. */
  select(event: Event): void {
    this.activate(event.currentTarget as HTMLAnchorElement);
  }

  private update(): void {
    const sections = this.linkTargets
      .map((link) => ({ link, section: this.sectionFor(link) }))
      .filter(
        (entry): entry is { link: HTMLAnchorElement; section: HTMLElement } =>
          entry.section !== null,
      );

    if (sections.length === 0) return;

    // Last section whose top has passed the offset line.
    let index = 0;
    sections.forEach((entry, i) => {
      if (entry.section.getBoundingClientRect().top <= this.offsetValue) {
        index = i;
      }
    });

    // Sections near the page end may never reach the offset line because the
    // page stops scrolling. Spread them over the last stretch of scrolling so
    // the highlight advances step by step instead of jumping to the last one.
    const maxScroll = document.documentElement.scrollHeight - window.innerHeight;
    const reachable = sections.filter(
      (entry) =>
        entry.section.getBoundingClientRect().top + window.scrollY - this.offsetValue <=
        maxScroll,
    );
    const lastReachable = reachable.length - 1;
    const unreachable = sections.length - reachable.length;

    if (unreachable > 0 && index >= lastReachable) {
      const lastTop =
        reachable[lastReachable].section.getBoundingClientRect().top +
        window.scrollY -
        this.offsetValue;
      const span = maxScroll - lastTop;
      if (span > 0) {
        const progress = Math.min(1, Math.max(0, (window.scrollY - lastTop) / span));
        index = lastReachable + Math.min(unreachable, Math.floor(progress * (unreachable + 1)));
      }
    }

    const current = sections[Math.min(index, sections.length - 1)];
    this.activate(current.link);
  }

  private sectionFor(link: HTMLAnchorElement): HTMLElement | null {
    const hash = link.getAttribute("href");
    if (!hash || !hash.startsWith("#") || hash.length < 2) return null;
    return document.getElementById(decodeURIComponent(hash.slice(1)));
  }

  private activate(active: HTMLAnchorElement): void {
    for (const link of this.linkTargets) {
      if (link === active) {
        link.dataset.active = "true";
        link.setAttribute("aria-current", "location");
      } else {
        link.dataset.active = "false";
        link.removeAttribute("aria-current");
      }
    }
  }
}
