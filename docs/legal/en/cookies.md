# Cookie and browser storage policy

**Draft, v0.1. Do not publish until the deployment environment has been checked.**

Controller: [CONTROLLER]. Contact: [CONTACT]. Effective date: [DATE].

Aurora uses browser storage for sign-in, security and requested interface features. Cookies are small records stored by the browser; localStorage is another browser storage mechanism.

| Name | Purpose | Duration / condition |
|---|---|---|
| [SESSION_COOKIE] | Session, temporary onboarding answers and sign-in state | Configuration default: 120 minutes of inactivity; confirm production duration |
| `XSRF-TOKEN` | Protection against forged requests | Based on session settings; confirm actual expiry |
| `remember_web_*` | Remember sign-in when the user selects this option | [ACTUAL EXPIRY]; test sign-in and sign-out |
| `aurora.sidebar` (localStorage) | Remember the user's chosen sidebar state | Until changed or browser data is cleared; confirm actual behavior |

The first two cookies support session and request security. Remember-me and interface preferences serve requested functions; their necessity and consent requirements must be assessed separately. Non-essential storage or tracking technologies must remain disabled until appropriate consent is obtained, with a way to withdraw it.

An isolated local audit of 24 pages detected only session and CSRF cookies and no external requests. It did not cover all interactions, HTTPS or hosting infrastructure. Personal interaction statistics are a separately optional server-side feature, not advertising cookies.

Browser settings allow you to manage cookies and local storage. Removing essential cookies may require signing in again or repeating onboarding. Use profile privacy settings to disable personal interaction statistics or aggregate statistics.
