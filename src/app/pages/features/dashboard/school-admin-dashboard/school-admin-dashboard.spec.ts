import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { provideCharts, withDefaultRegisterables } from 'ng2-charts';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SchoolAdminDashboard } from './school-admin-dashboard';

describe('SchoolAdminDashboard', () => {
  let component: SchoolAdminDashboard;
  let fixture: ComponentFixture<SchoolAdminDashboard>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [SchoolAdminDashboard],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations(), provideCharts(withDefaultRegisterables())]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SchoolAdminDashboard);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
