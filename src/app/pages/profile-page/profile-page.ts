/* =====================================================================
   FILE: pages/profile-page/profile-page.ts
   WHAT: The signed-in student edits their yearbook entry.
         The quote starts from the directory, unless a saved draft exists.
   ===================================================================== */
import { Component, DestroyRef, OnInit, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { NonNullableFormBuilder, ReactiveFormsModule } from '@angular/forms';
import { Router } from '@angular/router';
import { Student } from '../../models/student.model';
import { AuthService } from '../../services/auth.service';
import { StoryDraftService } from '../../services/story-draft.service';
import { StudentService } from '../../services/student.service';

@Component({
  selector: 'app-profile-page',
  imports: [ReactiveFormsModule],
  templateUrl: './profile-page.html',
  styleUrl: './profile-page.css',
})
export class ProfilePage implements OnInit {
  private readonly fb = inject(NonNullableFormBuilder);
  private readonly auth = inject(AuthService);
  private readonly students = inject(StudentService);
  private readonly drafts = inject(StoryDraftService);
  private readonly router = inject(Router);
  private readonly destroyRef = inject(DestroyRef);

  protected readonly form = this.fb.group({
    quote: [''],
    story: [''],
    moment: [''],
    next: [''],
    consent: [false],
  });

  protected readonly student = signal<Student | null>(null);
  protected readonly changed = signal(false);
  protected readonly savedAt = signal<string | null>(null);
  protected readonly saveFailed = signal(false);

  // One line of text under the form telling the student where they stand.
  protected readonly status = computed(() => {
    if (this.saveFailed()) return 'Could not save your draft. Storage may be full.';
    if (this.changed()) return 'Unsaved changes';
    const at = this.savedAt();
    if (at) return `Draft saved at ${new Date(at).toLocaleTimeString()}`;
    return 'No changes yet';
  });

  ngOnInit(): void {
    this.form.valueChanges.pipe(takeUntilDestroyed(this.destroyRef)).subscribe(() => {
      this.changed.set(true);
      this.saveFailed.set(false);
    });

    const user = this.auth.currentUser();
    if (!user) return;

    this.students.getStudents().subscribe((list) => {
      const student = list.find((s) => s.id === user.studentId) ?? null;
      this.student.set(student);
      if (!student) return;

      // A saved draft wins over the quote from the directory.
      const draft = this.drafts.load(student.id);
      if (draft) {
        this.form.patchValue(draft.values);
        this.savedAt.set(draft.savedAt);
      } else {
        this.form.patchValue({ quote: student.quote });
      }
      this.changed.set(false);
    });
  }

  protected saveDraft(): void {
    const user = this.auth.currentUser();
    if (!user) return;

    const savedAt = this.drafts.save(user.studentId, this.form.getRawValue());
    if (savedAt) {
      this.savedAt.set(savedAt);
      this.changed.set(false);
      this.saveFailed.set(false);
    } else {
      this.saveFailed.set(true);
    }
  }

  protected discardDraft(): void {
    const user = this.auth.currentUser();
    if (!user) return;

    this.drafts.clear(user.studentId);
    this.form.reset({ quote: this.student()?.quote ?? '' });
    this.savedAt.set(null);
    this.changed.set(false);
    this.saveFailed.set(false);
  }

  protected logout(): void {
    this.auth.logout().subscribe(() => this.router.navigateByUrl('/login'));
  }
}
