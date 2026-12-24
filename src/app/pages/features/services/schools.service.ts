import { HttpClient } from '@angular/common/http';
import { Injectable } from '@angular/core';
import { Observable } from 'rxjs';
import { environment } from '../../../../environments/environment';

@Injectable({
  providedIn: 'root'
})
export class SchoolsService {
  private base = environment.baseURL;

  constructor(private http: HttpClient) {}

  // GET /api/schools/{id}
  getSchoolById(id: number): Observable<any> {
    return this.http.get<any>(`${this.base}/api/schools/${id}`);
  }

  // GET /api/schools/by-user/{userId}
  getSchoolByUser(userId: number): Observable<any> {
    return this.http.get<any>(`${this.base}/api/schools/by-user/${userId}`);
  }
  createSchool(payload: any): Observable<any> { return this.http.post(`${this.base}/api/schools`, payload); }
  listSchools(page: number, search: string, active: string): Observable<any> {
    return this.http.get(`${this.base}/api/schools`, {params: {page, pageSize: 20, search, active}});
  }
  registrationRequests(): Observable<any> { return this.http.get(`${this.base}/api/schools/registration-requests`); }
  reviewRegistration(id: number): Observable<any> { return this.http.patch(`${this.base}/api/schools/registration-requests/${id}`, {}); }
  updateSchool(id: number, payload: any): Observable<any> { return this.http.put(`${this.base}/api/schools/${id}`, payload); }
}
