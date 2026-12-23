import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { provideCharts, withDefaultRegisterables } from 'ng2-charts';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AcademicCalander } from './academic-calander';

describe('AcademicCalander', () => {
  let component: AcademicCalander;
  let fixture: ComponentFixture<AcademicCalander>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [AcademicCalander],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations(), provideCharts(withDefaultRegisterables())]
    })
    .compileComponents();

    fixture = TestBed.createComponent(AcademicCalander);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
