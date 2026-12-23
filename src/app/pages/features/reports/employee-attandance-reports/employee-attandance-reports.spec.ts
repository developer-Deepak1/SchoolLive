import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { EmployeeAttandanceReports } from './employee-attandance-reports';

describe('EmployeeAttandanceReports', () => {
  let component: EmployeeAttandanceReports;
  let fixture: ComponentFixture<EmployeeAttandanceReports>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [EmployeeAttandanceReports],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(EmployeeAttandanceReports);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
