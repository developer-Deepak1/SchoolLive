import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { ClasswiseAttandance } from './classwise-attandance';

describe('ClasswiseAttandance', () => {
  let component: ClasswiseAttandance;
  let fixture: ComponentFixture<ClasswiseAttandance>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [ClasswiseAttandance],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(ClasswiseAttandance);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
