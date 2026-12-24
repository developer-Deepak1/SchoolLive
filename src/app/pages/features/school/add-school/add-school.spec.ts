import { of } from 'rxjs';
import { provideRouter } from '@angular/router';
import { SchoolsService } from '../../services/schools.service';
import { ComponentFixture, TestBed } from '@angular/core/testing';

import { AddSchool } from './add-school';

describe('AddSchool', () => {
  let component: AddSchool;
  let fixture: ComponentFixture<AddSchool>;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [AddSchool], providers: [provideRouter([]), {provide: SchoolsService, useValue: {listSchools: () => of({data:{items:[],total:0}}),createSchool: () => of({data:{credentials:{username:'test',password:'fixture',expiresIn:86400}}})}}]
    })
    .compileComponents();

    fixture = TestBed.createComponent(AddSchool);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  it('should create', () => {
    expect(component).toBeTruthy();
  });
});
