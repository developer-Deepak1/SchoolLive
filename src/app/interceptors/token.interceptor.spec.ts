import { HttpErrorResponse, HttpHandler, HttpRequest, HttpResponse } from '@angular/common/http';
import { of, Subject, throwError } from 'rxjs';
import { TokenInterceptor } from './token.interceptor';
import { AuthService } from '../services/auth.service';
import { environment } from '../../environments/environment';

describe('TokenInterceptor security', () => {
    const api = environment.baseURL.replace(/\/$/, '') + '/api/';
    let auth: jasmine.SpyObj<AuthService>;
    let handler: jasmine.SpyObj<HttpHandler>;
    let interceptor: TokenInterceptor;

    beforeEach(() => {
        auth = jasmine.createSpyObj<AuthService>('AuthService', ['getToken', 'refreshToken', 'processLoginResponse', 'logout']);
        auth.getToken.and.returnValue('fixture-access');
        handler = jasmine.createSpyObj<HttpHandler>('HttpHandler', ['handle']);
        interceptor = new TokenInterceptor(auth);
    });

    it('never attaches a token to an unrelated origin', () => {
        handler.handle.and.returnValue(of(new HttpResponse({ status: 200 })));
        interceptor.intercept(new HttpRequest('GET', 'https://example.invalid/api/test'), handler).subscribe();
        expect(handler.handle.calls.mostRecent().args[0].headers.has('Authorization')).toBeFalse();
    });

    it('does not try to refresh a failed login or refresh request', () => {
        handler.handle.and.returnValue(throwError(() => new HttpErrorResponse({ status: 401 })));
        for (const route of ['auth/login', 'auth/refresh']) {
            interceptor.intercept(new HttpRequest('GET', api + route), handler).subscribe({ error: () => {} });
        }
        expect(auth.refreshToken).not.toHaveBeenCalled();
    });

    it('shares one refresh across concurrent expired requests', () => {
        const refresh = new Subject<any>();
        auth.refreshToken.and.returnValue(refresh);
        auth.processLoginResponse.and.callFake(() => { auth.getToken.and.returnValue('fixture-fresh'); return true; });
        handler.handle.and.callFake(req => req.headers.get('Authorization') === 'Bearer fixture-fresh'
            ? of(new HttpResponse({ status: 200 })) : throwError(() => new HttpErrorResponse({ status: 401 })));
        let responses = 0;
        interceptor.intercept(new HttpRequest('GET', api + 'users/1'), handler).subscribe(() => responses++);
        interceptor.intercept(new HttpRequest('GET', api + 'profile'), handler).subscribe(() => responses++);
        expect(auth.refreshToken).toHaveBeenCalledTimes(1);
        refresh.next({ data: { access_token: 'fixture-fresh' } });
        refresh.complete();
        expect(responses).toBe(2);
    });

    it('fails all waiting requests and logs out when refresh fails', () => {
        const refresh = new Subject<any>();
        auth.refreshToken.and.returnValue(refresh);
        handler.handle.and.returnValue(throwError(() => new HttpErrorResponse({ status: 401 })));
        let errors = 0;
        for (const route of ['users/1', 'profile']) {
            interceptor.intercept(new HttpRequest('GET', api + route), handler).subscribe({ error: () => errors++ });
        }
        refresh.error(new Error('refresh rejected'));
        expect(errors).toBe(2);
        expect(auth.logout).toHaveBeenCalledTimes(1);
    });
});
