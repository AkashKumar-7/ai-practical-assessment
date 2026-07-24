# Candidate Information

**Name:** Akash Kumar  
**Role:** Senior Drupal Developer  
**Primary Technology Stack:** Drupal 11, PHP 8.3, DDEV

**Primary AI Tool Used:** Cursor  
**Project Option Selected:** Backend-heavy (custom Drupal module)

**Assessment Start Date:** July 2026  
**Submission Date:** July 13, 2026

## Project Summary

Support Ticket Management System built as a custom Drupal 11 module (`support_tickets`) with content entities, enforced status state machine, role-based portal UI, comments with AJAX load-more, search/filter/pagination, workflow and display settings, custom user listing, and 41 automated PHPUnit tests.

**Repository:** `ai-practical-assessment/`  
**Module path:** `supportdesk/web/modules/custom/support_tickets/`  
**DDEV project:** `supportdesk` (start from repository root)

## Features Delivered

- Core CRUD, comments, state machine, backend validation
- Role-based login redirects and route firewall
- Agent My Board (`/ticket/board`), customer board (`/ticket/my-requests`), admin dashboard
- Ticket listing with date range filters, pagination, Changed column
- Inline AJAX forms (status, assignment, story points) on ticket detail
- Workflow and display settings at `/support/workflow` (date formats, delete warning)
- Custom All Users listing at `/support/users`
- Configurable workflow via YAML; Drupal 11 PHPDoc standards across module

## Tools Used

- DDEV (local Drupal 11 environment)
- Drush 13
- Cursor AI with persistent `.cursor/rules/developer-guidlines.mdc` and `.cursor/rules/drupal-code-comment-rules.mdc`
- PHPUnit 11 via `drupal/core-dev` (unit, kernel, functional, functional-javascript)

## Setup Summary

1. Clone repository and `cd ai-practical-assessment`
2. `ddev start` — Drupal 11 via DDEV (project name `supportdesk`)
3. `ddev composer install` — dependencies in `supportdesk/`
4. Custom module at `supportdesk/web/modules/custom/support_tickets`
5. Enable via `ddev drush en support_tickets -y`
6. Demo users and 10 sample tickets seeded on install
7. Run tests via commands in [README.md](README.md)

## Structure Mapping

Per submission template, application `src/` and `tests/` live inside the Drupal module rather than at repository root. See README Repository Structure section.
