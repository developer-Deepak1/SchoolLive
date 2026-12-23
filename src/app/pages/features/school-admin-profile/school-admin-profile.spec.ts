import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting } from '@angular/common/http/testing';
import { provideRouter } from '@angular/router';
import { provideNoopAnimations } from '@angular/platform-browser/animations';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { SchoolAdminProfile } from './school-admin-profile';

describe('SchoolAdminProfile', () => {
  let component: SchoolAdminProfile;
  let fixture: ComponentFixture<SchoolAdminProfile>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [SchoolAdminProfile],
      providers: [provideHttpClient(), provideHttpClientTesting(), provideRouter([]), provideNoopAnimations()]
    })
    .compileComponents();

    fixture = TestBed.createComponent(SchoolAdminProfile);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
