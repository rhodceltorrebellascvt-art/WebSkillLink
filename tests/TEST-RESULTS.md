# SkillLink Automated Test Cases Matrix

**System URL:** `https://skilllink.great-site.net`  
**Evaluation Standard:** ISO/IEC 25010:2023 Functional Suitability & Security Guidelines  

## Module 1: Authentication (`/login`)

| Test ID | Feature / Component | Scenario / Test Intent | Input Data | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| TC-001 | Sign In Execution | Successful authentication with valid credentials | **Email:** `johnalbert.bonzo.cvt@eac.edu.ph`<br>**Password:** `[ValidPassword]` | User authentication succeeds; session token generated; system redirects to `/dashboard`. | Dashboard opens | Pass |
| TC-002 | Sign In Execution | Authentication rejection on invalid password | **Email:** `johnalbert.bonzo.cvt@eac.edu.ph`<br>**Password:** `IncorrectPass123!` | System blocks access; outputs "Invalid credentials" error prompt; clears password field. | Error displayed | Pass |
| TC-003 | Sign In Execution | Authentication rejection on non-existent account | **Email:** `unregistered_user@eac.edu.ph`<br>**Password:** `SomePassword123` | System denies access; outputs user-not-found / authentication error message. | Error displayed | Pass |
| TC-004 | Input Validation | Form submission prevention with blank fields | **Email:** ` ` (empty)<br>**Password:** ` ` (empty) | Client/server validation triggers; highlights required fields; prevents network request submission. | Validation/error shown | Pass |
| TC-005 | Password Visibility Toggle | Masking toggle functionality | **Password Input:** `UserPassword123`<br>**Action:** Click "Show" / "Hide" | Input field attribute toggles between `type="password"` and `type="text"`. | Password toggled | Pass |
| TC-006 | Navigation Routing | Forgot password recovery redirection | **Action:** Click "Forgot password?" hyperlink | System navigates to `/forgot-password` route without throwing 404/500 errors. | Redirected to recovery | Pass |
| TC-007 | Navigation Routing | Registration workflow redirection | **Action:** Click "Create an account" hyperlink | System redirects user to `/register` endpoint. | Redirected to registration | Pass |
| TC-008 | Account Verification | Requesting email verification resend | **Action:** Click "Resend verification email" link | Triggers backend mailer dispatch; displays confirmation modal/toast notification. | Prompt/page displayed | Pass |
| TC-009 | Top Bar Navigation | Header link routing | **Action:** Click "Explore", "Log In", or "Get started" buttons | Routing engine navigates correctly to target views (`/explore`, `/login`, `/register`). | Navigation works | Pass |

## Module 2: Explore Open Listings (`/explore`)

| Test ID | Feature / Component | Scenario / Test Intent | Input Data | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| TC-010 | Top Navigation Bar | Authenticated user header links routing | **Action:** Click "Explore", "Dashboard", "My Posts", "My Requests", or "My Bookings" | System routes to the selected module while retaining user session. | Navigation works | Pass |
| TC-011 | User Session Menu | Profile & logout action | **Action:** Click user profile name / "Log out" | Destroys active session token and redirects user to `/login`. | User logged out | Pass |
| TC-012 | Quick Call-to-Action | Hero banner button navigation | **Action:** Click "Find skilled help" or "Offer your skills" | Navigates to listing creation or filtered search view. | Action triggered | Pass |
| TC-013 | Keyword Search | Filtering listings by search phrase | **Search:** Enter keyword (e.g., "painter", "tubero") and click **Search listings** | Displayed grid dynamically updates to show matching service titles/descriptions. | Listings filtered | Pass |
| TC-014 | Post Type Filter | Categorizing listings by post type | **Post type:** Select "Looking for worker" or "Worker available" from dropdown | Grid updates to show only posts matching the selected type badge. | Filter applied | Pass |
| TC-015 | Skill Category Filter | Categorizing listings by skill trade | **Category:** Select specific trade (e.g., "Painting", "Plumbing") | Grid filters and renders listings categorized under the chosen trade. | Listings updated | Pass |
| TC-016 | Search Filter Reset | Clearing active search parameters | **Action:** Click **Reset** button | Clears search input and dropdown filters, resetting grid to all open listings. | View reset | Pass |
| TC-017 | Listing Detail View | Viewing detailed post information | **Action:** Click **View details** on any listing card | Opens modal or navigates to individual listing page showing full details, date, and user details. | Details page/modal opens | Pass |

## Module 3: User Workspace Dashboard (`/dashboard`)

| Test ID | Feature / Component | Scenario / Test Intent | Input Data | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| TC-018 | Profile Management | Access user profile settings | **Action:** Click **Manage my profile** button | System navigates user to `/profile` editing page. | Profile page opens | Pass |
| TC-019 | Activity Metric Counter | Direct navigation via "My Posts" stat card | **Action:** Click "1 My Posts" card arrow | System loads and filters user's created listings page (`/my-posts.php`). | Redirected to My Posts | Pass |
| TC-020 | Activity Metric Counter | Direct navigation via "My Requests" stat card | **Action:** Click "1 My Requests" card arrow | System loads and filters user's active requests page (`/my-requests.php`). | Redirected to My Requests | Pass |
| TC-021 | Activity Metric Counter | Direct navigation via "My Bookings" stat card | **Action:** Click "0 My Bookings" card arrow | System loads user's confirmed bookings page (`/my-bookings.php`). | Redirected to My Bookings | Pass |
| TC-022 | Workspace Action | Job creation workflow initiation | **Action:** Click **Post a job →** button | Navigates user to job request creation form. | Job creation form loaded | Pass |
| TC-023 | Workspace Action | Service availability post initiation | **Action:** Click **Post availability →** button | Navigates user to skill/service offering form. | Availability form loaded | Pass |
| TC-024 | Marketplace Shortcut | Quick navigation to explore listings | **Action:** Click **Explore marketplace ↗** link | Redirects user to the open listings marketplace page (`/explore`). | Redirected to marketplace | Pass |
| TC-025 | Footer Navigation | Quick access link routing in page footer | **Action:** Click "Explore", "Join the community", or "A community market place" | System processes request without navigation errors. | Link action processed | Pass |

## Module 4: My Posts Management (`/my-posts`)

| Test ID | Feature / Component | Scenario / Test Intent | Input Data | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| TC-026 | Listing Creation | Initiate new post flow | **Action:** Click **Create post** button | Navigates user to the post creation form view. | Post form loaded | Pass |
| TC-027 | Listing Data Table | Display created posts grid | **Data:** Authenticated user's active listings | Correctly renders Title/Type, Schedule, Status badge, Requests count, and Action links. | Posts rendered accurately | Pass |
| TC-028 | Status Indicator | Badge rendering for post status | **Data Post:** "tubero" (SLOT • Plumbing) | Displays correct color-coded status badge (e.g., "Open"). | Status badge displayed | Pass |
| TC-029 | Listing Action | View post specification details | **Action:** Click **Details** link on listing row | Opens detailed view modal or page for the selected post. | Listing details displayed | Pass |
| TC-030 | Request Management | View incoming applicant requests | **Action:** Click **Requests** link on listing row | Navigates to or displays requests/applications panel for that specific post. | Requests panel loaded | Pass |

## Module 5: My Requests Tracking (`/my-requests`)

| Test ID | Feature / Component | Scenario / Test Intent | Input Data | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| TC-031 | Marketplace Discovery | Quick access to browse listings | **Action:** Click **Browse listings** button | System navigates user to the open listings marketplace page (`/explore`). | Redirected to explore | Pass |
| TC-032 | Requests Data Table | Display submitted service requests | **Data:** Submitted requests sent to other members | Renders POST title/type, SCHEDULE, REQUEST STATUS, and NEXT STEP correctly. | Table loaded accurately | Pass |
| TC-033 | Post Link Navigation | Interactive listing reference link | **Action:** Click linked post title (e.g., "painter") | Navigates directly to the original job/service post details page. | Listing page loaded | Pass |
| TC-034 | Request Status Badge | Visual status representation | **Data Request:** "painter" (JOB) | Displays appropriate status badge (e.g., "Pending" in yellow). | Status badge rendered | Pass |
| TC-035 | Workflow Status Step | Next step guidance text | **Status Context:** Pending request state | Correctly displays action context (e.g., "Waiting for owner"). | Next step text displayed | Pass |

## Module 6: Account Settings & Profile (`/profile`)

| Test ID | Feature / Component | Scenario / Test Intent | Input Data | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| TC-036 | Header Shortcut | Quick return to dashboard | **Action:** Click **← Dashboard** button | System navigates user back to `/dashboard`. | Redirected to dashboard | Pass |
| TC-037 | Personal Information | Profile details update (Name, Locality, Contact, Bio) | **Full name:** `Lebron James`<br>**Locality:** `Bacoor, Cavite`<br>**Contact:** `09171234567`<br>**About you:** `Experienced local plumber.` | Form inputs accept text; clicking **Save profile** saves updates to database and displays confirmation. | Profile updated successfully | Pass |
| TC-038 | Security Safeguard | Email field read-only restriction | **Input Field:** Verified email address field | Field remains disabled/read-only with takeover prevention note; direct editing blocked. | Email input locked | Pass |
| TC-039 | Password Update | Successful password modification | **Current password:** `[OldPass]`<br>**New password:** `[NewStrongPass123!]`<br>**Confirm new password:** `[NewStrongPass123!]` | Verification succeeds; hashes new password; updates database and invalidates other sessions. | Password changed | Pass |
| TC-040 | Password Policy Enforcement | Validation on weak / mismatched password input | **Current password:** `[OldPass]`<br>**New password:** `12345`<br>**Confirm new password:** `54321` | Form rejects submission; displays complexity requirement errors (12–128 characters, 3 character types, match check). | Validation error displayed | Pass |
