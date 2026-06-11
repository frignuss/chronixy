# Chronixy

AI-supported journaling platform with mood tracking, multilingual UI, journal analytics, photo-to-text workflows, and contextual AI conversations powered through OpenRouter.

## Status

Work in progress. The core PHP application, database schema, AI service layer, security helpers, and multilingual pages are implemented, but the project still needs final QA, production configuration, and a cleaner deployment pipeline.

## Highlights

- Journal entry management with mood, tags, statistics, shared journals, and activity logging.
- AI chat and analysis services that can reason over recent journal context.
- Multilingual interface support with English, Turkish, and Spanish language files.
- Security helpers for CSRF, session handling, input sanitation, rate limiting, and file-upload constraints.
- MySQL schema covering users, entries, photos, AI conversations, settings, statistics, and notifications.
- Responsive landing, dashboard, journal, analytics, contact, login, and register pages.

## Tech Stack

PHP, MySQL, JavaScript, CSS, OpenRouter API, Apache/XAMPP.

## Running Locally

1. Import chronixy.sql into MySQL.
2. Copy .env.example to .env.
3. Add your own OpenRouter, SMTP, and OAuth values as needed.
4. Serve the folder with Apache and open http://localhost/chronixy.

## Roadmap

- Move all production secrets fully behind environment variables.
- Separate debug tooling from the deployable application.
- Add automated tests for authentication, journal CRUD, and AI request handling.
- Improve onboarding for OAuth, SMTP, and upload-directory permissions.
