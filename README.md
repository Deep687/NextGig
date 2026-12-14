# NextGig

**A real-time hiring platform with explainable AI matching.** Job seekers see *why* they match a
job and what's missing. Employers get a ranked, explainable shortlist and live application
timelines. A person makes every hiring decision.

Built with Laravel 12, Inertia.js + Vue 3, Tailwind CSS, PostgreSQL or MySQL, Pusher (Laravel Echo), Groq and Google Gemini.

## Job search

Sign-in is required to browse listings. Job seekers can filter and save jobs, choose a saved
resume or upload one when applying, withdraw applications and respond to interview invitations.
Employers can set expiry dates, close or reopen jobs and schedule interviews. Both roles have
an activity inbox.

![Desktop job search with sample listings](docs/jobs-1280.png)

<details>
<summary>Mobile job search</summary>

![Mobile job search with sample listings](docs/jobs-375.png)

</details>

## Architecture

```mermaid
flowchart LR
    Vue[Vue and Inertia] --> Laravel[Laravel routes and authorization]
    Laravel --> Services[Hiring and matching services]
    Services --> DB[(Relational database)]
    Services --> Files[Private resume storage]
    Services --> AI[Groq or Gemini]
    Services --> Events[Events and queued work]
    Events --> Pusher[Broadcasts and email]
```

Run `php artisan migrate` when upgrading. The Render startup script runs migrations automatically.

## Features

**For job seekers**
- **Resume → profile.** Upload a PDF; skills, years of experience and roles are extracted and shown
  to you to review and edit before they're used anywhere.
- **Match score on every job** (0–100) with the skills you have, the ones you're missing, and an
  on-demand AI explanation with 2–3 concrete tips. "Best matches for you" sorts the job list.
- **Live application timeline.** Applied → Viewed → Shortlisted → Interview → Offer. Updates arrive
  in real time (toast + badge), and important stages also send an email.
- **Career assistant** that knows your skills, applications (stage, match, missing skills) and best
  matches. "Ask the assistant" links on jobs and applications open it focused on that job.
- **"I have this"** on a missing skill adds it to your profile and updates the score straight away.

**For employers**
- **Job-description writer.** Turn a title and a few notes into a structured draft with suggested
  tags. It only fills the form; you edit and publish it yourself.
- **Ranked applicants** with a "why?" panel (matched / missing skills, status history). Ranking can
  be switched off.
- **Audit trail** of every status change: who, what, when.
- **Assistant** that knows your postings and applicant counts per stage (never applicants' names or
  resumes); pick a posting to focus on.
- Tags, job posting, direct messages with applicants.

**Messages**
- Conversations need a reason: seekers can message employers who've posted a job, employers can
  message people who applied to them, and existing conversations continue (`app/Messaging`).
- Each thread shows the applications that link the two people; messages can be tagged with the job
  they're about.
- Block and report from any conversation. Unread messages are emailed after 15 minutes (at most once
  every 6 hours per person).

## How matching works

The score is computed by plain code, not by the AI (`app/Matching/MatchScorer.php`):

```
skills     = |job's skills the seeker has| / |job's skills|
experience = min(1, seeker's years / job's minimum years)

score = round(100 × skills)                              if the job sets no minimum years
score = round(100 × (0.8 × skills + 0.2 × experience))   otherwise
```

- A job's skills are its tags. Skills are compared exactly after normalisation (lower-case plus an
  alias table, e.g. `VueJS` → `vue.js`, in `config/skills.php`).
- If the job lists no skills or the seeker has none, there's no score (not a misleading 0%).
- Scores are cached in `job_matches` and recomputed by queued jobs when a profile or job changes.
  Listing jobs never calls the AI.
- A golden set of resume/job pairs (`tests/Unit/Matching/MatchScorerTest.php`) pins the formula.

The AI only **explains** a score that already exists. It receives skills, years, the job title and
the score — never names, emails or resume text — and its answer is **grounded**: if it mentions a
skill that isn't in your profile or the job, the explanation is replaced by a plain template.

## Human in the loop

Hiring is a high-risk use of AI (EU AI Act; New York City Local Law 144 requires bias audits for
automated hiring tools). NextGig is designed around that:

- **AI never makes a decision.** There is no auto-reject. Every status change is an explicit action
  by a person and is recorded with the actor and time (`application_status_history`, append-only).
- **Ranking uses skills and experience only.** Name, email, photo, gender, age and location are not
  inputs to the score, and contact details are redacted from resumes before any AI call.
- **Transparency.** Applicants are told on the apply form that employers may sort by match score.
  Every AI output is labelled "AI suggestion, not a hiring decision."
- Employers can turn ranking off and see the plain list.

## Security

This started as my first Laravel project. Before adding AI, I audited it and found broken access
control — then fixed each issue test-first (`tests/Feature/Security`):

| Issue | Fix |
| --- | --- |
| Any employer could change the status of **any** application | Only the employer who owns the job (policy) |
| The inbox listed **every user's name and email** | Only people you've talked to; no emails |
| Anyone could self-register as **Admin** | Only Employer / Job Seeker selectable |
| Employers could post jobs under **another employer's** account | Ownership checked on create and update |
| Job pages leaked the employer's login email | Relation no longer sent to the browser |
| Any employer could delete tags other employers use | Tags owned per employer |
| "Delete conversation" wiped it for both people | Hides it only for you |
| No rate limits | Login, registration, password reset, writes and AI calls are throttled; AI also has a daily cap |

## Demo accounts

After seeding demo data (`php artisan demo:reset`):

| Role | Email | Password |
| --- | --- | --- |
| Job seeker | `seeker@nextgig.test` | `password` |
| Employer | `employer@nextgig.test` | `password` |

The seeker has applications at different stages; the employer has a role with ranked applicants.

## Running locally

Requirements: PHP 8.2+ (8.3 recommended), Composer, Node 20+, MySQL.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate
php artisan demo:reset        # optional: demo data + demo accounts
npm run dev
php artisan serve             # or Laravel Herd
php artisan queue:work        # match recompute + emails
docker compose up -d minio minio-setup   # local S3 for uploads
```

**AI:** set `AI_PROVIDER=groq` and `GROQ_API_KEY`. The default `GROQ_MODEL=openai/gpt-oss-120b`
supports strict structured outputs. You can also use `openai/gpt-oss-20b`.
For Gemini, set `AI_PROVIDER=gemini` and `GEMINI_API_KEY`. Requests only go to the selected provider.
Without a key, AI features show a friendly "not configured" message; everything else works.
`AI_PER_MINUTE` and `AI_DAILY_CAP` set the per-user limits.

**Uploads (S3 / MinIO):** resumes, the PDF sent with each application and profile photos go
to the private `uploads` disk. `UPLOADS_DISK=s3` stores them in `AWS_BUCKET`; locally that's MinIO
(`docker compose up -d minio minio-setup`, or `brew install minio` and run it with the same
credentials). `UPLOADS_DISK=local` keeps them in `storage/app/private`. Files are never public; they
are streamed through authorised routes. Moving from local to S3: `php artisan uploads:copy-local`.

**Real time:** set `BROADCAST_CONNECTION=pusher` and the `PUSHER_*` / `VITE_PUSHER_*` keys (or
point Echo at Laravel Reverb). With the default `log` driver everything works; updates just appear
on refresh instead of live.

## Tests

```bash
php artisan test
```

Local tests default to in-memory SQLite and use simulated AI responses. CI
(`.github/workflows/tests.yml`) runs the suite on SQLite and a disposable PostgreSQL 16 database,
checks the Docker runtime with a HEIC image and builds the frontend. Only use an isolated test
database for PHPUnit because the suite recreates tables.

### Browser checks

With Composer dependencies and PHP SQLite installed, run the following from the project root.
On Windows the tests use Edge and you can skip the Chromium installation.

```sh
npm ci
npm run build
npx playwright install chromium
npm run test:browser
```

Playwright starts a local server with a temporary SQLite database and sample listings.
The tests cover sign-in requirements, mobile search, pagination, saved jobs and employer tag controls.

## Project layout

| Path | What's there |
| --- | --- |
| `app/AI` | `AiProvider` interface, Groq, Gemini and fake providers, output validation |
| `app/Resume` | PDF text extraction, PII redaction, skill normalisation, profile parser |
| `app/Matching` | Scorer, cached match service, grounded explainer |
| `app/Employer` | Job-description writer |
| `docs/milestones` | What was built, milestone by milestone, with decisions |
| `docs/architecture` | AI matching and messaging design notes |
