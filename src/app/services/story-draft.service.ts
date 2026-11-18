/* =====================================================================
   FILE: src/app/services/story-draft.service.ts
   WHAT: Keeps an unfinished profile in localStorage, one key per student.
   WHY:  localStorage can be full (QuotaExceededError) or hold damaged
         text, so every method catches errors instead of crashing the page.
   ===================================================================== */
import { Injectable } from '@angular/core';
import { SavedStoryDraft, StoryDraft } from '../models/story-draft.model';

@Injectable({ providedIn: 'root' })
export class StoryDraftService {
  private key(studentId: number): string {
    return `giu:story-draft:${studentId}`;
  }

  /** Returns the time it was saved, or null if storage refused it. */
  save(studentId: number, values: StoryDraft): string | null {
    const savedAt = new Date().toISOString();
    const draft: SavedStoryDraft = { savedAt, values };
    try {
      localStorage.setItem(this.key(studentId), JSON.stringify(draft));
      return savedAt;
    } catch {
      return null;
    }
  }

  /** Returns the saved draft, or null if there is none or it is damaged. */
  load(studentId: number): SavedStoryDraft | null {
    try {
      const text = localStorage.getItem(this.key(studentId));
      return text ? (JSON.parse(text) as SavedStoryDraft) : null;
    } catch {
      return null;
    }
  }

  clear(studentId: number): void {
    try {
      localStorage.removeItem(this.key(studentId));
    } catch {
      // Storage is unavailable: nothing to clear.
    }
  }
}
