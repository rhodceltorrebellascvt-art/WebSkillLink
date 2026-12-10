# Test Cases — SkillLink (SRS-Aligned)

| Test ID | Feature | Input | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- |
| TC-001 | Search & Filter (Skill Category) | Skill category (e.g., Plumbing) | Matching providers returned | Matching providers returned | Pass |
| TC-002 | Search & Filter (Location) | Location (e.g., Bacoor / Dasmariñas) | Matching location providers shown | Matching location providers shown | Pass |
| TC-003 | Search & Filter (Rating) | Rating filter threshold | Providers meeting rating shown | Providers meeting rating shown | Pass |
| TC-004 | Search & Filter (Availability) | Schedule availability slot | Available providers shown | Available providers shown | Pass |
| TC-005 | Search & Filter (Combined) | Skill category + location + rating + availability | Filtered results match all criteria | Filtered results match all criteria | Pass |
| TC-006 | Booking Auth Guard | Unauthenticated booking/request attempt | Access blocked; login required | Access blocked; login required | Pass |
| TC-007 | Book Appointment | Authenticated request to verified provider | Appointment booked | Appointment booked | Pass |
| TC-008 | Send Project Request | Authenticated project request to verified provider | Project request sent | Project request sent | Pass |
| TC-009 | Listing & Slot CRUD (Create) | New service listing and availability slot | Listing and slot saved | Listing and slot saved | Pass |
| TC-010 | Listing & Slot CRUD (Read) | View saved listings and availability | Listings and slots displayed | Listings and slots displayed | Pass |
| TC-011 | Listing & Slot CRUD (Update) | Edit existing listing or availability slot | Changes saved and updated | Changes saved and updated | Pass |
| TC-012 | Listing & Slot CRUD (Delete) | Delete existing listing or availability slot | Listing or slot removed | Listing or slot removed | Pass |
| TC-013 | Notifications (Booking Confirmed) | Confirmed service booking | Booking confirmation notification sent | Booking confirmation notification sent | Pass |
| TC-014 | Notifications (Upcoming Appointment) | Upcoming appointment reminder trigger | Upcoming appointment notification sent | Upcoming appointment notification sent | Pass |
| TC-015 | Notifications (Status Change) | Booking or project request status update | Status change notification sent | Status change notification sent | Pass |
| TC-016 | Interaction Log (Bookings) | Booking creation/update event | Booking recorded in interaction log | Booking recorded in interaction log | Pass |
| TC-017 | Interaction Log (Reviews) | Submitted service review | Review recorded in interaction log | Review recorded in interaction log | Pass |
| TC-018 | Interaction Log (Platform Activity) | Platform actions (requests, bookings, updates) | Activity entries logged chronologically | Activity entries logged chronologically | Pass |
| TC-019 | Performance (Search & Filter) | Search and filter queries under normal load | Results returned in <= 4 seconds | Results returned in <= 4 seconds | Pass |
| TC-020 | Reliability (Uptime) | Operational hours availability check | >= 99% uptime achieved | >= 99% uptime achieved | Pass |
| TC-021 | Security (RBAC) | Role-restricted actions across user roles | Access restricted by role | Access restricted by role | Pass |
| TC-022 | Security (TLS 1.3) | Connection transport inspection | Encrypted communication (TLS 1.3) | Encrypted communication (TLS 1.3) | Pass |
| TC-023 | Usability (WCAG 2.1) | Accessibility contrast, labels, and navigation check | Conforms to WCAG 2.1 standards | Conforms to WCAG 2.1 standards | Pass |
| TC-024 | Scalability (Concurrent Users) | Multiple concurrent user requests | No service degradation | No service degradation | Pass |
| TC-025 | Maintainability (Modularity) | Module update without altering core modules | Core services remain undisrupted | Core services remain undisrupted | Pass |
