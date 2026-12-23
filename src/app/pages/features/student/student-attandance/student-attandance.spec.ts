import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { StudentAttandance } from './student-attandance';

describe('StudentAttandance', () => {
  let component: StudentAttandance;
  let fixture: ComponentFixture<StudentAttandance>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [StudentAttandance],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(StudentAttandance);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
