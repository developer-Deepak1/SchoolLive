import { Component } from '@angular/core';
import { FormsModule } from '@angular/forms';
import { CommonModule } from '@angular/common';
import { RouterModule } from '@angular/router';
import { ButtonModule } from 'primeng/button';
import { CheckboxModule } from 'primeng/checkbox';
import { InputTextModule } from 'primeng/inputtext';
import { PasswordModule } from 'primeng/password';
import { RippleModule } from 'primeng/ripple';
import { AppFloatingConfigurator } from '../../layout/component/app.floatingconfigurator';
import { AuthService } from '../../services/auth.service';
import { Router } from '@angular/router';

@Component({
    selector: 'app-login',
    standalone: true,
    imports: [CommonModule, ButtonModule, CheckboxModule, InputTextModule, PasswordModule, FormsModule, RouterModule, RippleModule],
    templateUrl: './login.html'
})
//AppFloatingConfigurator
export class Login {
    username: string = '';

    email: string = '';

    password: string = '';

    checked: boolean = false;

    error: string | null = null;
    newPassword = '';
    confirmation = '';
    mustChange = false;
    busy = false;
    message = '';

    constructor(private auth: AuthService, private router: Router) { this.mustChange = auth.requiresPasswordChange(); }

    signIn() {
        if (this.busy) return;
        this.error = null;
        this.busy = true;
        const payload: any = { password: this.password };

        // Determine which identifier the user entered. The template exposes a
        // single "Username / Email" input bound to `username`. If that input
        // contains an @ we treat it as an email and send `email` to the API.
        // If a separate `email` field was used, prefer that.
        const identifier = (this.email && this.email.trim()) ? this.email.trim() : (this.username && this.username.trim()) ? this.username.trim() : '';

        if (identifier) {
            const isEmail = identifier.includes('@');
            if (isEmail) {
                payload.email = identifier;
            } else {
                payload.username = identifier;
            }
        }

        this.auth.login(payload).subscribe({
            next: (resp: any) => {
                this.busy = false;
                if (!this.auth.processLoginResponse(resp)) { this.error = 'Login failed'; return; }
                if (this.auth.requiresPasswordChange()) { this.mustChange = true; return; }
                this.password = '';
                const params = new URLSearchParams(window.location.search);
                const requested = params.get('returnUrl') || '/dashboard';
                const returnUrl = requested.startsWith('/') && !requested.startsWith('//') ? requested : '/dashboard';
                this.router.navigateByUrl(returnUrl);
            },
            error: (err: any) => {
                this.busy = false;
                this.error = err?.error?.message || 'Login failed. Please check your credentials.';
            }
        });
    }
    changePassword() {
        if (this.busy || this.newPassword !== this.confirmation || this.newPassword.length < 12) return;
        this.busy = true; this.error = null;
        this.auth.changeTemporaryPassword(this.password,this.newPassword).subscribe({
            next: () => { this.busy = false; this.password = this.newPassword = this.confirmation = ''; this.mustChange = false; this.message = 'Password updated. Sign in with your new password.'; this.auth.logout(); },
            error: e => { this.busy = false; this.error = e?.error?.message || 'Password change failed'; }
        });
    }
    cancelChange() { this.auth.logout(); this.mustChange = false; this.password = this.newPassword = this.confirmation = ''; }
}
