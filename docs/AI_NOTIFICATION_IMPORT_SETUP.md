# Free Notification URL Import

The admin page is available at:

`/admin/jobs/import-notification.php`

## Cost

This importer does not use OpenAI, Ollama, or any paid API. No API key is required.

## Supported sources

- Normal public HTML recruitment notification pages work directly.
- Text-based PDF files work when the server provides either:
  - Poppler `pdftotext`, or
  - the optional PHP package `smalot/pdfparser`.
- Scanned or image-only PDFs are not OCR-processed and require manual entry.

## Optional PDF setup

On a server where Composer is available:

```bash
composer require smalot/pdfparser
```

Alternatively, install Poppler so the `pdftotext` command is available to PHP.

## Workflow

1. Open **Jobs → Free Notification Import**.
2. Paste the final direct official PDF or HTML notification URL.
3. Click **Extract Notification**.
4. The rule-based parser identifies likely dates, fees, eligibility, age limits, application steps, links, department and vacancy count.
5. The system opens Add Job and fills suggested fields.
6. Verify all details against the official notification.
7. Save as draft, preview, or publish using the existing workflow.

## Limits and safety

- Only public HTTPS URLs are accepted.
- Redirecting links are rejected; paste the final direct URL.
- Maximum notification size is 20 MB.
- The importer never publishes automatically.
- Extraction failures do not change the database.
- A confidence score is displayed, but it is not a guarantee of accuracy.
