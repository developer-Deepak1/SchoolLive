import { Component, OnInit } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterModule } from '@angular/router';
import { SchoolsService } from '../../services/schools.service';

@Component({selector:'app-all-school',imports:[CommonModule,FormsModule,RouterModule],templateUrl:'./all-school.html',styleUrl:'./all-school.scss'})
export class AllSchool implements OnInit {
  rows:any[]=[]; page=1; total=0; search=''; active=''; busy=false; error=''; editing:any=null;
  requests:any[]=[]; requestsOpen=false; requestsBusy=false; requestsError='';
  loadRequests(){
    this.requestsOpen=true; this.requestsBusy=true; this.requestsError='';
    this.schools.registrationRequests().subscribe({next:r=>{this.requests=r.data;this.requestsBusy=false;},error:()=>{this.requestsError='Unable to load registration requests';this.requestsBusy=false;}});
  }
  reviewRequest(id:number){
    if(this.requestsBusy)return;
    this.requestsBusy=true;this.requestsError='';
    this.schools.reviewRegistration(id).subscribe({next:()=>this.loadRequests(),error:()=>{this.requestsBusy=false;this.requestsError='Unable to review request';}});
  }
  constructor(private schools:SchoolsService){}
  ngOnInit(){this.load();}
  load(){if(this.busy)return; this.busy=true; this.error='';
    this.schools.listSchools(this.page,this.search,this.active).subscribe({next:r=>{this.rows=r.data.items;this.total=r.data.total;this.busy=false;},error:e=>{this.error=e?.error?.message||'Unable to load schools';this.busy=false;}});
  }
  filter(){this.page=1;this.load();}
  previous(){if(this.page>1){this.page--;this.load();}}
  next(){if(this.page*20<this.total){this.page++;this.load();}}
  edit(row:any){this.editing={...row,IsActive:!!Number(row.IsActive)};this.error='';}
  save(){if(!this.editing || this.busy)return;this.busy=true;this.error='';
    this.schools.updateSchool(this.editing.SchoolID,this.editing).subscribe({next:()=>{this.editing=null;this.busy=false;this.load();},error:e=>{this.error=e?.error?.message||'Unable to save school';this.busy=false;}});
  }
}
