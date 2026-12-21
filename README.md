# RG Boosting — Landing Page Frontend

A production-ready, mobile-first landing page for **RG Boosting** (*"Cheap & Fast SMM Panel for Pinoys"*), built exclusively with **HTML5**, **CSS3**, and **Vanilla JavaScript**.

## Project Structure

```text
rgboosting/
├── index.html
├── README.md
├── assets/
│   ├── images/
│   │   └── logo-placeholder.png
│   └── icons/
│       └── favicon.svg
├── css/
│   └── style.css
└── js/
    └── script.js
```

## How to Run

No build tools, bundlers, or servers are required.

1. **Direct Browser Open:** Extract the `rgboosting` folder and double-click `index.html` to open it in any modern browser.
2. **Local Development Server (Optional):**
   - With VS Code: Right-click `index.html` and select **Open with Live Server**.
   - With Python:
     ```bash
     cd rgboosting
     python3 -m http.server 8000
     ```
     Then open `http://localhost:8000` in your browser.

> Note: An active internet connection is used to load Google Fonts (`Sora`, `Inter`, `JetBrains Mono`) and `Lucide Icons` via CDN.

## Future Integration Notes

- **Official Logo Swap:** Replace `assets/images/logo-placeholder.png` with your final logo asset and uncomment the `<img>` markup inside `.brand-logo` in `index.html` (navbar and footer).
- **PHP/MySQL Routes:** All upcoming backend pages (Login, Signup, Services Catalog, Terms, Privacy) are clearly tagged with `data-future-route` attributes in `index.html` (e.g., `/login.php`, `/register.php`, `/services.php?platform=facebook`). Once those backend routes exist, update their `href` attributes and remove `data-future-route`.
