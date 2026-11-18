import { ComponentFixture, TestBed } from '@angular/core/testing';
import { provideRouter } from '@angular/router';
import { of } from 'rxjs';
import { StudentService } from '../../services/student.service';
import { StudentsPage } from './students-page';

describe('StudentsPage', () => {
  let component: StudentsPage;
  let fixture: ComponentFixture<StudentsPage>;

  // Fake StudentService: no HTTP, an empty list right away.
  const fakeStudents = { getStudents: vi.fn(() => of([])) };

  beforeEach(async () => {
    TestBed.configureTestingModule({
      imports: [StudentsPage],
      providers: [provideRouter([]), { provide: StudentService, useValue: fakeStudents }],
    });

    fixture = TestBed.createComponent(StudentsPage);
    component = fixture.componentInstance;
    await fixture.whenStable();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
