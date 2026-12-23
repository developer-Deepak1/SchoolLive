import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { StudentAdmission } from './student-admission';

describe('StudentAdmission', () => {
  let component: StudentAdmission;
  let fixture: ComponentFixture<StudentAdmission>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [StudentAdmission],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(StudentAdmission);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
