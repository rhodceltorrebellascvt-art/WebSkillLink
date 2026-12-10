# Software Test Plan: SkillLink

**Document ID:** STP-SKILLLINK-001  
**Project Name:** SkillLink: A Web-Based Community Skill-Sharing Marketplace  
**Target System URL:** `https://skilllink.great-site.net`  
**Evaluation Standard:** ISO/IEC 25010:2023 & ISO/IEC/IEEE 29119-3  
**Date of Execution:** December 10, 2026  

---

## 1. Purpose & Scope
This Test Plan outlines the testing objectives, scope, environment, and acceptance criteria for **SkillLink**. Testing verifies that all core user workflows—authentication, listing discovery, workspace management, post creation, request tracking, and profile security—operate accurately and securely prior to deployment.

### In-Scope Modules
1. **User Authentication (`/login`):** Sign-in validation, password masking, recovery/registration routing, and email verification triggers.
2. **Marketplace Discovery (`/explore`):** Keyword search, post-type filtering, skill category filtering, filter reset, and listing inspection.
3. **User Workspace Dashboard (`/dashboard`):** Activity counters (*My Posts*, *My Requests*, *My Bookings*) and quick-action creation shortcuts.
4. **My Posts Management (`/my-posts`):** Listing creation routing, tabular display, status badges, and applicant request management.
5. **My Requests Tracking (`/my-requests`):** Submitted request tracking, status indicators, and next-step workflow guidance.
6. **Account Settings & Profile (`/profile`):** Personal information updates, read-only verified email protection, and password policy enforcement.

### Out-of-Scope
* Third-party free hosting server uptime and DNS propagation (`great-site.net`).
* External email provider inbox delivery delays beyond confirming SMTP request triggers.

## 2. Test Strategy & Levels
* **Black-Box Functional Testing:** Validating inputs, expected outputs, form validations, and UI feedback across all modules.
* **End-to-End Integration Testing:** Confirming data consistency across connected pages (e.g., dashboard metric counters matching active records in `/my-posts` and `/my-requests`).
* **Security & Access Control Testing:** Verifying password complexity enforcement (12–128 characters, at least 3 character types), read-only email protection, and session termination on logout.

## 3. Test Environment
* **Target URL:** `https://skilllink.great-site.net`
* **Browsers:** Google Chrome (Latest), Microsoft Edge (Latest), Mozilla Firefox (Latest)
* **Operating Systems:** Windows 11 (Desktop), Android / iOS (Responsive Mobile View)

## 4. Entry & Exit Criteria
* **Entry Criteria:** All six modules are deployed on the staging/live URL and seeded with test user accounts and sample listings.
* **Exit Criteria:** 100% of planned test cases (`TC-001` to `TC-040`) are executed, critical/high-severity defects are resolved, and final results are documented.
