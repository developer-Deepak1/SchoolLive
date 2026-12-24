import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { SchoolsService } from '../../services/schools.service';

@Component({selector:'app-add-school', imports:[CommonModule,FormsModule], templateUrl:'./add-school.html', styleUrl:'./add-school.scss'})
export class AddSchool {
  form = {SchoolName:'',SchoolCode:'',Address:'',ContactNumber:'',Email:'',PrincipalName:'',
    AdminFirstName:'',AdminLastName:'',AdminUsername:'',AdminEmail:'',AcademicYearName:'',StartDate:'',EndDate:''};
  busy=false; error=''; credentials: {username:string,password:string,expiresIn:number}|null=null;
  constructor(private schools: SchoolsService) {}
  save() {
    if(this.busy || this.credentials) return;
    this.busy=true; this.error='';
    this.schools.createSchool(this.form).subscribe({
      next:r=>{this.credentials=r.data.credentials; this.busy=false;},
      error:e=>{this.error=e?.error?.message || 'Unable to create school';this.busy=false;}
    });
  }
  done() { this.credentials=null; for(const k of Object.keys(this.form) as (keyof typeof this.form)[]) this.form[k]=''; }
}
