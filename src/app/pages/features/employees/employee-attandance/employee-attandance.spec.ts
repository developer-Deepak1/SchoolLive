import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { EmployeeAttandance } from './employee-attandance';

describe('EmployeeAttandance', () => {
  let component: EmployeeAttandance;
  let fixture: ComponentFixture<EmployeeAttandance>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [EmployeeAttandance],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(EmployeeAttandance);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
