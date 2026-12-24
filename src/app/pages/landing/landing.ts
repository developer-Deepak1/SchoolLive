import { Component } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule, NgForm } from '@angular/forms';
import { RouterModule } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { environment } from '../../../environments/environment';

@Component({
    selector: 'app-landing', standalone: true,
    imports: [CommonModule, FormsModule, RouterModule],
    templateUrl: './landing.html', styleUrl: './landing.scss'
})
export class Landing {
    features = [
        {icon:'pi-users', title:'Student records', description:'Organize student details and admissions in one place.'},
        {icon:'pi-calendar', title:'Attendance', description:'Manage daily attendance and keep records organized.'},
        {icon:'pi-wallet', title:'Fee management', description:'Manage fee collections, balances and payment records.'},
        {icon:'pi-id-card', title:'Staff management', description:'Keep employee details and school staff records together.'},
        {icon:'pi-book', title:'Academic setup', description:'Organize classes, sections and academic years.'},
        {icon:'pi-shield', title:'Role-based access', description:'Give school staff access to the tools they need.'}
    ];
    request = {schoolName:'', contactName:'', email:'', phone:'', city:'', consent:false};
    busy = false; success = false; error = '';
    constructor(private http: HttpClient) {}
    submit(form: NgForm) {
        if (form.invalid || this.busy || this.success) return;
        this.busy = true; this.error = '';
        this.http.post(`${environment.baseURL}/api/public/school-registrations`, this.request).subscribe({
            next: () => { this.busy = false; this.success = true; form.resetForm(); },
            error: e => { this.busy = false; this.error = e.status === 429 ? 'Too many requests. Please try again later.' : 'Unable to submit your request. Please try again.'; }
        });
    }
}
