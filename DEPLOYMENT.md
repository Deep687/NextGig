# Deployment guide (free tier)

NextGig deploys to **Render** as a Docker web service, using `render.yaml` in the repo root.

| Part | Service | Free limits |
|---|---|---|
| App | Render free web service | Sleeps after ~15 min idle; the first request takes 30–60 s to wake it |
| Database | Neon Postgres | ~0.5 GB |
| Uploads | Cloudflare R2 | 10 GB |
| AI | Groq API or Gemini API | Rate-limited |

## 1. Database: Neon

Create a project and copy its connection string:

```
postgresql://user:pass@host/db?sslmode=require
```

## 2. Uploads: Cloudflare R2

Create a bucket and an R2 API token. Note these four values:

- access key ID
- secret access key
- bucket name
- endpoint: `https://<account-id>.r2.cloudflarestorage.com`

## 3. App: Render

1. **New → Blueprint**, then pick this repo and the `main` branch.
2. Fill in the secret values:

   | Variable | Value |
   |---|---|
   | `APP_KEY` | Output of `php artisan key:generate --show` |
   | `APP_URL` | `https://<service>.onrender.com` |
   | `DB_URL` | Neon connection string |
   | `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_BUCKET`, `AWS_ENDPOINT` | R2 values |
   | `GROQ_API_KEY` | Server-side key from [Groq Console](https://console.groq.com/keys) |

3. Click **Apply**.

For an existing Render service, set `AI_PROVIDER=groq` and `GROQ_API_KEY` under **Environment**
and redeploy to refresh cached configuration. The default model is `openai/gpt-oss-120b`.
To switch back, set `AI_PROVIDER=gemini` and supply `GEMINI_API_KEY`. Keep keys out of Git and frontend variables.

On every start, `.docker/render-start.sh` runs the migrations, runs `php artisan db:seed --class=RenderSeeder --force` to add missing registration roles and initialize the demo, caches the config and starts the queue worker and scheduler. Render checks `/up` to confirm the app is healthy. Each push to `main` redeploys.

## 4. After the first deploy

- If Render's URL differs from `APP_URL`, update the variable and redeploy.
- Render defaults to `SEED_DEMO=true`. A fresh database receives the full demo. If users already exist and the job board is empty, startup creates 20 sample jobs under four demo employers with randomly generated passwords. Existing listings skip both paths.
- For a private installation set `SEED_DEMO=false`. To keep an empty board after removing sample listings, disable this setting before deleting the last listing. Disabling seeding leaves existing data in place.
- Keep `DEMO_MODE=false` for persistent accounts. A nightly wipe requires both `DEMO_MODE=true` and `DEMO_NIGHTLY_RESET=true`.

- **Google sign-in and mail:** add the same variables as your local `.env` in Render's **Environment** tab. Add `https://<service>.onrender.com/auth/google/callback` as an authorized redirect URI in Google Cloud Console.
