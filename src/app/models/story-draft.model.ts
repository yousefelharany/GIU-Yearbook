/* =====================================================================
   FILE: src/app/models/story-draft.model.ts
   WHAT: The fields of the "edit my yearbook profile" form.
   ===================================================================== */
export interface StoryDraft {
  quote: string;
  story: string;
  moment: string;
  next: string;
  consent: boolean;
}

/** What is stored in localStorage: the values plus when they were saved. */
export interface SavedStoryDraft {
  savedAt: string;
  values: StoryDraft;
}
