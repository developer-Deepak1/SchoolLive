import { Injectable } from '@angular/core';
import { HttpEvent, HttpHandler, HttpInterceptor, HttpRequest, HttpErrorResponse } from '@angular/common/http';
import { Observable, throwError } from 'rxjs';
import { catchError, finalize, map, shareReplay, switchMap } from 'rxjs/operators';
import { AuthService } from '../services/auth.service';
import { environment } from '../../environments/environment';

@Injectable()
export class TokenInterceptor implements HttpInterceptor {
    private refreshInFlight$: Observable<string> | null = null;

    constructor(private auth: AuthService) {}

    intercept(req: HttpRequest<any>, next: HttpHandler): Observable<HttpEvent<any>> {
        // Never send credentials to unrelated origins or recurse on login/refresh failures.
        const base = environment.baseURL.replace(/\/$/, '');
        if (!req.url.startsWith(base + '/api/') ||
            req.url === base + '/api/public/school-registrations' || req.url === base + '/api/auth/login' || req.url === base + '/api/auth/refresh' || req.url === base + '/api/auth/logout') {
            return next.handle(req);
        }
        const token = this.auth.getToken();
        const authReq = token ? req.clone({ setHeaders: { Authorization: `Bearer ${token}` } }) : req;
        return next.handle(authReq).pipe(catchError(err => {
            if (!(err instanceof HttpErrorResponse) || err.status !== 401 || !token) return throwError(() => err);
            const latest = this.auth.getToken();
            if (latest && latest !== token) {
                return next.handle(req.clone({ setHeaders: { Authorization: `Bearer ${latest}` } }));
            }
            if (!latest) return throwError(() => err);
            if (!this.refreshInFlight$) {
                this.refreshInFlight$ = this.auth.refreshToken().pipe(
                    map(res => {
                        if (this.auth.getToken() !== token) throw new Error('Session changed');
                        if (!this.auth.processLoginResponse(res)) throw new Error('Missing access token');
                        const fresh = this.auth.getToken();
                        if (!fresh) throw new Error('Missing access token');
                        return fresh;
                    }),
                    catchError(error => { if (this.auth.getToken() === token) this.auth.logout(); return throwError(() => error); }),
                    finalize(() => { this.refreshInFlight$ = null; }),
                    shareReplay({ bufferSize: 1, refCount: false })
                );
            }
            return this.refreshInFlight$.pipe(switchMap(fresh =>
                next.handle(req.clone({ setHeaders: { Authorization: `Bearer ${fresh}` } }))
            ));
        }));
    }
}
