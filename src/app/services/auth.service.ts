import { Injectable } from '@angular/core';
import { Router } from '@angular/router';
import { HttpClient } from '@angular/common/http';
import { throwError } from 'rxjs';
import { environment } from '../../environments/environment';
import { UserService } from './user.service';

@Injectable({
    providedIn: 'root'
})
export class AuthService {
    // The storage key(s) your app might use. Adjust as needed.
    // Keep 'user' last because it's often an object rather than a token.
    private tokenKeys = ['authToken', 'token', 'jwt'];
    private userKey = 'user';

    constructor(private router: Router, private http: HttpClient, private userService: UserService) {
        for (const key of [...this.tokenKeys, 'refresh_token', this.userKey]) localStorage.removeItem(key);
    }

    requiresPasswordChange(): boolean {
        try {
            const part = this.getToken()?.split('.')[1];
            if (!part) return false;
            const raw = part.replace(/-/g, '+').replace(/_/g, '/');
            return JSON.parse(atob(raw.padEnd(Math.ceil(raw.length / 4)*4,'='))).data?.first_login === true;
        } catch { return false; }
    }

    changeTemporaryPassword(oldPassword: string, newPassword: string) {
        return this.http.post(`${environment.baseURL}/api/users/changepassword`, {oldPassword,newPassword});
    }

    getToken(): string | null {
        for (const k of this.tokenKeys) {
            const v = sessionStorage.getItem(k);
            if (v) return v;
        }

        return null;
    }

    setToken(token: string, key: string = 'token') {
        sessionStorage.setItem(key, token);
    }

    setUser(user: object | string) {
        // delegate to UserService so subscribers are notified immediately
        try {
            this.userService.setUser(user as any);
        } catch (e) {
            const v = typeof user === 'string' ? user : JSON.stringify(user);
            sessionStorage.setItem(this.userKey, v);
        }
    }

    logout(redirect: string = '/auth/login') {
        const refresh = this.getRefreshToken();
        if (refresh) this.http.post(`${environment.baseURL}/api/auth/logout`, {refresh_token: refresh}).subscribe({error: () => {}});
        // Remove known token keys
        for (const k of this.tokenKeys) {
            sessionStorage.removeItem(k);
        }
        sessionStorage.removeItem('refresh_token');
        // Clear user via UserService (notifies subscribers in same window)
        try {
            this.userService.clearUser();
        } catch (e) {
            sessionStorage.removeItem(this.userKey);
        }

        // Navigate to login
        try {
            this.router.navigateByUrl(redirect);
        } catch (e) {
            // ignore navigation errors in contexts where Router may not be ready
        }
    }

    isLoggedIn(): boolean {
        const token = this.getToken();
        if (!token) return false;

        try {
            const parts = token.split('.');
            if (parts.length !== 3) return false;
            const raw = parts[1].replace(/-/g, '+').replace(/_/g, '/');
            const payload = JSON.parse(atob(raw.padEnd(Math.ceil(raw.length / 4) * 4, '=')));
            return payload.iss === 'SchoolLive' && payload.type === 'access' &&
                typeof payload.exp === 'number' &&
                (payload.exp > Math.floor(Date.now() / 1000) || !!this.getRefreshToken());
        } catch {
            return false;
        }
    }

    /**
     * Process API login response and persist tokens/user.
     * Expected shape matches the sample you provided.
     */
    processLoginResponse(resp: any) {
        if (!resp) return false;

        // Some APIs wrap tokens in `data`, others return tokens at root.
        const data = resp.data || resp;
        if (!data) return false;

        const access = data.access_token || data.token || data.authToken || data.accessToken;
        const refresh = data.refresh_token || data.refreshToken;

        if (typeof access !== 'string' || !access) return false;
        if (access) {
            this.setToken(access, 'token');
            this.setToken(access, 'authToken');
        }

        if (refresh) {
            this.setToken(refresh, 'refresh_token');
        }

        if (data.user) {
            // Ensure UserService is updated so subscribers (same window) react immediately
            try {
                this.userService.setUser(data.user as any);
            } catch (e) {
                this.setUser(data.user);
            }
        }

        return true;
    }

    login(payload: { username?: string; email?: string; password?: string }) {
        const url = `${environment.baseURL}/api/auth/login`;
        const previous = this.getRefreshToken();
        if (previous) this.http.post(`${environment.baseURL}/api/auth/logout`,{refresh_token:previous}).subscribe({error:()=>{}});
        // clear known tokens and user before attempting login; use UserService to notify subscribers
        for (const k of this.tokenKeys) {
            sessionStorage.removeItem(k);
        }
        sessionStorage.removeItem('refresh_token');
        try { this.userService.clearUser(); } catch (e) { sessionStorage.removeItem(this.userKey); }
        return this.http.post(url, payload);
    }

    /**
     * Return the stored refresh token (if any).
     */
    getRefreshToken(): string | null {
        return sessionStorage.getItem('refresh_token');
    }

    /**
     * Call the refresh endpoint and update stored tokens on success.
     * Returns the observable so callers can subscribe and react to errors.
     */
    refreshToken() {
        const refresh = this.getRefreshToken();
        if (!refresh) {
            // No refresh token available — return an observable that errors.
            return throwError(() => new Error('No refresh token available'));
        }

        // Send the refresh token in the request body as { refresh_token: string }
        return this.http.post(`${environment.baseURL}/api/auth/refresh`, { refresh_token: refresh });
    }
    
}
