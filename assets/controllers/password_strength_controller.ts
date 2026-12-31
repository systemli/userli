import { Controller } from "@hotwired/stimulus";
import type { ZxcvbnResult } from "@zxcvbn-ts/core";

/* stimulusFetch: 'lazy' */

/**
 * Password strength meter controller.
 *
 * Uses zxcvbn-ts to evaluate password strength in real-time.
 * Dictionaries are lazy-loaded on first focus to keep the initial
 * bundle small. The page locale (from <html lang>) selects the
 * zxcvbn translation language.
 *
 * Usage:
 *   <div data-controller="password-strength"
 *        data-password-strength-strong-label-value="Great password!"
 *        data-password-strength-min-length-value="12"
 *        data-password-strength-min-length-label-value="At least 12 characters">
 *     <input type="password" data-password-strength-target="input" />
 *     <div>
 *       <div data-password-strength-target="segment"></div> (x4)
 *     </div>
 *     <p data-password-strength-target="feedback"></p>
 *   </div>
 */

type ZxcvbnFunction = (password: string, userInputs?: (string | number)[]) => ZxcvbnResult;

export default class extends Controller<HTMLElement> {
  declare inputTarget: HTMLInputElement;
  declare segmentTargets: HTMLElement[];
  declare hasFeedbackTarget: boolean;
  declare feedbackTarget: HTMLElement;
  declare strongLabelValue: string;
  declare minLengthValue: number;
  declare minLengthLabelValue: string;

  static targets = ["input", "segment", "feedback"];

  static values = {
    strongLabel: { type: String, default: "" },
    minLength: { type: Number, default: 0 },
    minLengthLabel: { type: String, default: "" },
  };

  private _zxcvbn: ZxcvbnFunction | null = null;
  private _debounceTimer: ReturnType<typeof setTimeout> | null = null;

  connect(): void {
    this._zxcvbn = null;
    this._debounceTimer = null;

    this._resetMeter();
  }

  disconnect(): void {
    if (this._debounceTimer) {
      clearTimeout(this._debounceTimer);
      this._debounceTimer = null;
    }
  }

  /**
   * Lazy-load zxcvbn-ts on first focus, then evaluate.
   * Bound via data-action="focus->password-strength#loadAndEvaluate:once"
   */
  loadAndEvaluate(): void {
    if (!this._zxcvbn) {
      this._loadZxcvbn().catch((err: unknown) => {
        console.error("Failed to load password strength library:", err);
      });
    }
  }

  /**
   * Evaluate password strength on input (debounced).
   * Bound via data-action="input->password-strength#evaluate"
   */
  evaluate(): void {
    if (this._debounceTimer) {
      clearTimeout(this._debounceTimer);
    }
    this._debounceTimer = setTimeout(() => this._doEvaluate(), 150);
  }

  // -- Private --

  private _loadZxcvbn(): Promise<void> {
    const locale = (document.documentElement.lang || "en")
      .split("-")[0]
      .toLowerCase();

    return Promise.all([
      import("@zxcvbn-ts/core"),
      import("@zxcvbn-ts/language-common"),
      import("@zxcvbn-ts/language-en"),
      import("@zxcvbn-ts/language-de"),
    ]).then(([core, common, en, de]) => {
      // Use German translations for de and gsw (Swiss German), English for everything else
      const translations =
        locale === "de" || locale === "gsw" ? de.translations : en.translations;

      const factory = new core.ZxcvbnFactory({
        dictionary: { ...common.dictionary, ...en.dictionary, ...de.dictionary },
        graphs: common.adjacencyGraphs,
        translations,
        useLevenshteinDistance: true,
      });

      this._zxcvbn = factory.check.bind(factory);
    });
  }

  private _doEvaluate(): void {
    const password = this.inputTarget.value;

    if (!password) {
      this._resetMeter();
      return;
    }

    // Show minimum length hint if password is too short
    if (this.minLengthValue > 0 && password.length < this.minLengthValue) {
      this._updateMeter(0);
      if (this.hasFeedbackTarget && this.minLengthLabelValue) {
        this._showFeedback(this.minLengthLabelValue, false);
      }
      return;
    }

    if (!this._zxcvbn) return;

    const result = this._zxcvbn(password);
    this._updateMeter(result.score);

    if (this.hasFeedbackTarget) {
      if (result.score >= 3 && this.strongLabelValue) {
        this._showFeedback(this.strongLabelValue, true);
      } else {
        const text =
          result.feedback.warning || result.feedback.suggestions.join(" ");
        this._showFeedback(text || "", false);
      }
    }
  }

  /**
   * Publishes the score on the controller root (`data-score`) and marks the
   * leading segments active (`data-active`). Colors live in app.css.
   */
  private _updateMeter(score: number): void {
    // Score 0 lights one segment, 3 and 4 both light all four.
    const active = Math.min(score + 1, 4);

    this.element.dataset.score = String(score);
    this.segmentTargets.forEach((segment, index) => {
      segment.dataset.active = index < active ? "true" : "false";
    });
  }

  private _resetMeter(): void {
    this.element.dataset.score = "0";
    this.segmentTargets.forEach((segment) => {
      segment.dataset.active = "false";
    });

    if (this.hasFeedbackTarget) {
      this.feedbackTarget.textContent = "";
      this.feedbackTarget.classList.add("hidden");
      this.feedbackTarget.classList.remove("text-success");
      this.feedbackTarget.classList.add("text-muted-foreground");
    }
  }

  private _showFeedback(text: string, isStrong: boolean): void {
    const el = this.feedbackTarget;
    el.textContent = text;

    if (isStrong) {
      el.classList.remove("text-muted-foreground");
      el.classList.add("text-success");
    } else {
      el.classList.remove("text-success");
      el.classList.add("text-muted-foreground");
    }

    if (text) {
      el.classList.remove("hidden");
    } else {
      el.classList.add("hidden");
    }
  }
}
