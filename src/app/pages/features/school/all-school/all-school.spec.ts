import { of } from 'rxjs';
import { provideRouter } from '@angular/router';
import { SchoolsService } from '../../services/schools.service';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AllSchool } from './all-school';

describe('AllSchool', () => {
  let component: AllSchool;
  let fixture: ComponentFixture<AllSchool>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [AllSchool], providers: [provideRouter([]), {provide: SchoolsService, useValue: {listSchools: () => of({data:{items:[],total:0}}),createSchool: () => of({data:{credentials:{username:'test',password:'fixture',expiresIn:86400}}})}}]
    })
    .compileComponents();

    fixture = TestBed.createComponent(AllSchool);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
