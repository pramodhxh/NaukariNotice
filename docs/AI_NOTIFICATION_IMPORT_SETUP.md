# AI Notification URL Import Setup

The admin page is available at:

`/admin/jobs/import-notification.php`

## Required server configuration

Define the OpenAI API key outside Git, preferably in the private production configuration file or hosting environment:

```php
define('OPENAI_API_KEY', 'your-project-api-key');
```

Optional model override:

```php
define('OPENAI_JOB_IMPORT_MODEL', 'gpt-5-mini');
```

Environment variables with the same names are also supported.

Never commit the API key to GitHub.

## Workflow

1. Open **Jobs → AI Notification Import**.
2. Paste the final direct official PDF or HTML notification URL.
3. Click **Extract Notification**.
4. The system opens Add Job and fills suggested fields.
5. Verify all dates, eligibility, vacancy totals, fees and links.
6. Save as draft, preview, or publish using the existing workflow.

## Limits and safety

- Only public HTTPS URLs are accepted.
- Redirecting links are rejected; paste the final direct URL.
- Maximum notification size is 20 MB.
- The importer never publishes automatically.
- API or extraction failures do not change the database.
