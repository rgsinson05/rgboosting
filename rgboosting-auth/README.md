# RG Boosting — Authentication System Frontend

A premium, mobile-first combined **Login**, **Sign Up**, and **Forgot Password** interface for **RG Boosting** (*"Cheap & Fast SMM Panel for Pinoys"*), built exclusively with **HTML5**, **CSS3**, and **Vanilla JavaScript**.

## Folder Structure

```text
rgboosting-auth/
├── index.html
├── README.md
├── css/
│   ├── auth.css
│   └── responsive.css
├── js/
│   ├── auth.js
│   ├── validation.js
│   └── notifications.js
└── assets/
    ├── icons/
    │   └── favicon.svg
    └── images/
        └── logo-placeholder.png
```

## How to Run

1. Open `rgboosting-auth/index.html` directly in any modern browser, or serve the parent `rgboosting/` folder locally:
   ```bash
   cd rgboosting
   python3 -m http.server 8000
   ```
2. Visit the supported URL patterns:
   - **Login:** `http://localhost:8000/rgboosting-auth/index.html?view=login`
   - **Sign Up:** `http://localhost:8000/rgboosting-auth/index.html?view=signup`
   - **Forgot Password:** `http://localhost:8000/rgboosting-auth/index.html?view=forgot`

> Google Fonts (`Sora`, `Inter`, `JetBrains Mono`) load via CDN. All UI icons are clean inline SVGs so icons render crisply even offline.

## Validation & Interactive Features

- **Combined View Switcher:** Switch smoothly between Login, Sign Up, and Forgot Password without reloading, with URL query sync and browser Back/Forward (`popstate`) support.
- **Login Form:** Validates email format (when `@` is present) or username format (3–20 characters: letters, numbers, underscores), password length (8+ chars), password visibility toggle, UI-only Remember Me checkbox, loading spinner, and duplicate-submit lock.
- **Sign Up Form:** Live username character counter (`0/20`) and rules check, email validation, live 4-state **Password Strength Meter** (`Weak`, `Fair`, `Good`, `Strong`) with 5-rule checklist, live Confirm Password match check, required Terms & Conditions checkbox, and accessible modal dialog for Terms & Conditions and Privacy Policy.
- **Forgot Password:** Email validation, loading spinner, simulated confirmation screen clearly noting no actual email has been sent, plus `Try Another Email` and `Return to Login` actions.
- **Toast Notifications:** Stacked, dismissible, auto-expiring `success`, `error`, `warning`, and `info` toasts with pause-on-hover progress bars and accessible ARIA live regions.

## Security & Backend Integration Notes

- **Zero Browser Credential Storage:** No passwords, emails, or usernames are ever written to `localStorage` or `sessionStorage`.
- **Simulated Flows Only:** All submissions clearly state that backend authentication/email recovery is not connected yet.
- **Future Backend Hookup:** Replace the mock `AuthService` methods (`login`, `register`, `requestPasswordReset`) at the top of `js/auth.js` with `fetch()` calls to your PHP/MySQL API endpoints.

## Linking from the Existing Landing Page (Optional)

Per project instructions, the existing landing page files (`../index.html`, `../css/style.css`, `../js/script.js`) were **not modified**. When you are ready to connect them, update the placeholder links in `rgboosting/index.html`:

- **Login buttons:** Change `href="#login"` and remove `data-future-route="/login.php"` → `href="rgboosting-auth/index.html?view=login"`
- **Signup / Get Started / Create Your Account buttons:** Change `href="#signup"` and remove `data-future-route="/register.php"` → `href="rgboosting-auth/index.html?view=signup"`
