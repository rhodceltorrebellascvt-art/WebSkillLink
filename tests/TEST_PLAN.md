# Test Plan — SkillLink

**Target System:** `https://skilllink.great-site.net`  
**Reference:** SRS (`FR1`–`FR5` and Non-Functional Requirements)  

## 1. Scope
Verification of SkillLink's functional and non-functional requirements:
* **FR1:** Search and filter service providers by skill category, location, rating, and availability.
* **FR2:** Authenticated booking of appointments and sending project requests to verified service providers.
* **FR3:** CRUD (Create, Read, Update, Delete) operations for service listings and schedule availability.
* **FR4:** Automated notifications for booking confirmations, upcoming appointments, and status changes.
* **FR5:** Transaction and interaction log for bookings, reviews, and platform activity.
* **Non-Functional Requirements:** Performance ($\le 4\text{s}$ search/filter response), Reliability ($\ge 99\%$ uptime), Security (RBAC and TLS 1.3), Usability (WCAG 2.1 accessibility), Scalability, and Maintainability.

## 2. Test Environment & Approach
* **Environment:** Web browser (Desktop & Mobile viewports) accessing `https://skilllink.great-site.net` with test accounts for service requesters, verified service providers, and role-based access checks.
* **Approach:** Functional testing for `FR1`–`FR5` and quality/non-functional verification for performance, reliability, security, usability, scalability, and maintainability.

## 3. Entry & Exit Criteria
* **Entry Criteria:** Target build deployed with test accounts and sample listings/schedules available.
* **Exit Criteria:** All 25 test cases (`TC-001` to `TC-025`) executed with results logged and critical/high issues addressed.
