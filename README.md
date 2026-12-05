# SkillLink – A Community Marketplace

**A Web-Based Marketplace for Clients and Skilled Workers**

**Live Website:** https://skilllink.great-site.net
**Trello:** https://skilllink.atlassian.net/jira/core/projects/WEB/board?filter=&groupBy=none
**Status:** Deployed – Latest working SkillLink system, including OTP verification and subsequent fixes.Testing and Improvements Ongoing

## Project Overview

SkillLink is a web-based community marketplace connecting clients with individuals offering skills and services. Users can post jobs, offer service availability, browse listings, submit requests, manage bookings, and communicate through the platform.

A single account can function as both a client and a skilled worker.

## Key Features

- **Account Management:** Registration, login, profile management, six-digit email OTP verification, and password recovery.
- **Marketplace:** JOB and SLOT postings, listing filters, and service requests.
- **Booking System:** Request acceptance or rejection, booking confirmation, conflict prevention, and completion tracking.
- **Messaging:** Communication between users after booking confirmation.
- **Administration:** Post moderation, hiding/restoring posts, and administrative dashboard.
- **Security:** Password hashing, CSRF protection, session management, prepared SQL statements, and rate limiting.

## Technologies Used

- **Frontend:** HTML, CSS, JavaScript
- **Backend:** PHP
- **Database:** SQLite
- **Email:** PHPMailer and Gmail SMTP
- **Hosting:** InfinityFree
- **Development:** Visual Studio Code, Git, GitHub Desktop, FileZilla

## Project Structure

```text
WebSkillLink/
├── .gitignore
├── README.md
├── CHANGELOG.md
└── htdocs/
    ├── assets/
    ├── database/
    ├── src/
    ├── storage/
    └── *.php
```

Sensitive files, including `.env`, live databases, and private logs, are excluded from GitHub.

## Development Versions

| Branch | Description |
|---|---|
| `Version-1` | Original Minimum Viable Product (MVP) |
| `Version-2` | Updated deployable system with email verification, password recovery, moderation, and interface improvements |
| `main` | Latest working system with OTP verification, password-reset fixes, clean URLs, and security improvements |

**Development Note:** Version 1 and Version 2 were developed before Git tracking began and were imported as historical source snapshots. Future changes will be tracked through Git commits and branches.

## Deployment

SkillLink is hosted on InfinityFree and deployed using FileZilla. GitHub is used for source-code management and collaboration.

**Website:** https://skilllink.great-site.net

## GROUP 1 

**Members:** Jozh Salvino, Rhodcel Torrebellas, John Bonzo, Paul Eguia, Augustine Escober  
**Section:** UCOS 4-1 



