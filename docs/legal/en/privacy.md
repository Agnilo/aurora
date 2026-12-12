# Privacy policy

**Draft, v0.3. Do not publish until the controller details, legal bases and deployment conditions are confirmed.**

## 1. Who is responsible
Aurora is a personal goal, task and habit management system. Controller: [CONTROLLER]. Privacy contact: [CONTACT]. Address, where applicable: [ADDRESS]. Data protection officer contact, where applicable: [DPO]. Effective date: [DATE].

## 2. Data and purposes

| Data | Purpose | Proposed GDPR basis |
|---|---|---|
| Name (a chosen display name may be used), email, password hash | Account, authentication and recovery | Art. 6(1)(b) |
| Onboarding answers, selected life areas and preferences | Requested personalization | Art. 6(1)(b) |
| Goals, milestones, tasks, habits, descriptions, dates, focus sessions | Planning, completion and personal progress | Art. 6(1)(b) |
| XP, levels, coins, badges, avatar selections, virtual purchases, notification preferences | Gamification and notifications | Art. 6(1)(b) |
| Additional motivational questionnaire answers and six type scores, weekly reflection selections | Personal insights and recommendations | Art. 6(1)(b), when the user requests the feature |
| Optional handle, description, profile and cover images | Profile display and community features | Art. 6(1)(b); basis for additional disclosure to be confirmed |
| IP address, browser information, session and security records | Security, abuse prevention and troubleshooting | Art. 6(1)(f), interests in system and account security; (b) for necessary sessions |
| Personal interaction statistics | Insights into use of selected system areas | Art. 6(1)(a), separate consent |
| Terms acceptance and privacy notice acknowledgement records, document versions, language and confirmation time | Account creation and confirmation records | Proposed Art. 6(1)(b) for account creation and (f) for evidence of confirmations; (c) where a legal obligation applies |
| Consent records and, when consent is given, aggregate reflection and interaction metrics | Evaluating and improving the system | Art. 6(1)(a); (c) for consent records where legally required |
| Aggregate account, activity, questionnaire, preference and gamification administration metrics | Evaluating system operation | Proposed Art. 6(1)(f); necessity, proportionality and small-group identification risk must be assessed before release |

Data are supplied by you or arise through the features you use. Before registration, onboarding answers are held temporarily in the session and associated with the account when it is created. Name, email, password and onboarding answers are required by the current registration flow. Optional statistics consents are not required. Acceptance of the terms and acknowledgement of the privacy notice are separate actions. Acknowledgement does not constitute blanket consent to personal data processing. While the documents remain drafts, registration confirmations are used only in preview mode.

Date of birth and gender are no longer collected through the profile form. Aurora is not intended for storage of health information, diagnoses, political opinions, other special-category data or highly sensitive information. Do not enter such information into free-text fields or images. If such data are nevertheless processed, Article 9 must be assessed separately; this notice does not itself establish a basis for processing them.

## 3. Personalization and statistics
The motivational questionnaire calculates HEXAD type scores to help adapt system features. Preferences can be changed manually. The scores are not a medical or psychological diagnosis. No decisions based solely on automated processing with legal or similarly significant effects are intended.

Personal interaction statistics are optional. The system records an area, date and distinct 15-minute window, rather than individual clicks or full visited URLs. Disabling this option removes previous windows. Weekly reflection selections can be changed or deleted.

Separate consent enables inclusion of reflection and interaction data in administrative summaries. Only reflection records created after consent and complete interaction windows beginning after consent are eligible. Reflection summaries cover four calendar weeks; interaction summaries cover 30 calendar days. A metric is shown only when at least five distinct users contribute. This threshold does not guarantee anonymity. Withdrawal excludes your contribution from subsequent summaries without affecting the lawfulness of processing before withdrawal.

Other administrative metrics (account counts, activity completion, HEXAD distribution, modes and virtual rewards) are computed independently of that additional consent. The main administration dashboard applies small-group disclosure controls to activity, questionnaire and personalization metrics: a value or an entire distribution may be withheld when the relevant group or its complement is too small. A five-user threshold is used; some distributions require at least ten users. Total account counts and some general metrics remain visible. These controls reduce identification risk, but do not anonymize the data or replace access controls. You may object to processing based on legitimate interests.

## 4. Who can access the data
Authorized personnel of the controller process account data within their assigned duties. Leaderboard participation is optional. Signed-in community members can view another user's community profile only while both accounts participate in the community. Displayed information may include name, handle, avatar, description, aggregate activity counts and gamification achievements (including level, XP and coin balance). Leaving the community revokes access to the profile for other members; the owner can still preview it. Profile and cover images are stored in non-public file storage. Avatars are accessible to their owners and to other signed-in users while both accounts participate in the community. Cover images are accessible only to their owners. File access is checked on each request. The system cannot remove copies previously saved by other people.

Processors and recipient categories: [HOSTING, EMAIL SERVICE, BACKUPS AND OTHER RECIPIENTS]. Processing locations, transfers outside the EEA where applicable, and safeguards: [TRANSFERS]. Data may be disclosed to competent authorities where required by law. The local browser audit detected no advertising or external analytics requests; the deployment infrastructure must be checked separately.

### Google Calendar integration (optional)

When Google Calendar is connected, Aurora requests the `calendar.app.created` OAuth scope for application-created calendars and their events. Access to other personal calendars is not requested. Selected activity titles, dates and technical event-linking identifiers are sent to Google Calendar. Aurora reads its calendar information and marked event data to reconcile changes and prevent duplicates; personal Google events are not imported into Aurora. Activity descriptions, XP, coins and questionnaire answers are not sent. The proposed GDPR basis is Art. 6(1)(b), when the user requests this feature; this basis must be confirmed before publication. Google authorization is not blanket GDPR consent.

Aurora stores the calendar identifier, encrypted refresh token, synchronization preferences, status and timestamps. An access token is obtained as needed and is not used for advertising, profiling or unrelated purposes. Use of Google API data must comply with the [Google API Services User Data Policy](https://developers.google.com/terms/api-services-user-data-policy), including its Limited Use requirements. Google also processes data under its [privacy policy](https://policies.google.com/privacy). Google's role, transfer destinations and applicable safeguards must be confirmed before public release.

You can disable automatic synchronization, select activity types or disconnect the integration. Disconnecting removes the local token; the calendar identifier and remaining settings may be retained for reconnection. Deleting your Aurora account removes the entire local connection record. In both cases Aurora attempts to revoke Google access. If revocation cannot be completed, you can revoke access in your [Google Account third-party connections settings](https://myaccount.google.com/connections). Previously transferred events and the created calendar are not automatically deleted upon disconnection or account deletion; you can remove them in Google Calendar. The personal data export includes integration settings and metadata, but not authentication tokens.

## 5. Retention and deletion
Account content and settings are kept as needed for requested features until the relevant record or account is deleted, subject to lawful exceptions. Personal interaction history covers 90 calendar days; older records are removed daily when scheduled tasks are running. Disabling interaction statistics removes those records without waiting for this period. Database sessions expire after 120 minutes of inactivity by default and password reset tokens after 60 minutes. Expired database records are removed by an hourly scheduled cleanup; actual expiry depends on configuration. Inactive accounts are not currently deleted automatically. Log and backup retention and deletion arrangements: [CONFIRMED RETENTION PERIODS].

You may delete your account in profile privacy settings by confirming your password. Linked account records, database sessions, reset records for the current email and profile images are removed. Account-linked legal confirmation records are also removed; shared document versions may remain without a link to the deleted account. Failed file deletions are retried by an hourly scheduled task. Data remaining in logs and backups are subject to separately confirmed retention rules. Erasure is subject to applicable Article 17 exceptions.

## 6. Your rights
You may request access, rectification, erasure, restriction, portability where applicable, and object to processing based on legitimate interests. Consent can be withdrawn in privacy settings or by contacting the controller. In privacy settings, you can download a JSON copy of the account data held by the application after confirming your current password. This includes account and activity data, questionnaire answers, preferences, gamification history, notifications, statistics and legal confirmation records, and available profile images (Base64 encoded). Password hashes, authentication tokens and other accounts’ records are excluded. No additional export file is retained on the server. This feature does not include server logs or backups and does not replace your right to submit a broader personal data request. Keep the downloaded copy secure. Submit requests to [CONTACT]. A response is normally provided within one month, with an extension and notification where permitted by law. You may complain to the Lithuanian State Data Protection Inspectorate (https://vdai.lrv.lt/) or another competent supervisory authority.

## 7. Changes
Significant changes are communicated before implementation. Separate consent will be sought if required for a new purpose. See the cookie policy for browser storage information.
