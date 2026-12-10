# Load tests

**Nothing here has ever been run.** These scripts exist so that a load test
*can* be run; no measurement has been taken against this system, and the
thresholds inside them are targets somebody wrote down rather than numbers
anybody observed. Do not cite them as evidence of performance.

That distinction is the whole reason this directory exists. `docs/LOAD_TESTING.md`
described these scripts for a long time while the directory did not exist at
all, which the academic audit found and recorded; writing the scripts closes
the gap between the document and the repository, and it does not close the gap
between either and a measurement.

## Running one

```bash
# k6 is not a project dependency; install it separately.
winget install k6            # Windows
brew install k6              # macOS

php artisan db:seed --class=LargeScaleSeeder    # against a throwaway database
k6 run tests/load/grade_announcement.js
```

**Never against production.** These scripts write — `registration_burst.js`
enrols students — and the read-only ones will still evict a real cache and
skew real metrics. Point them at an isolated instance with seeded data.

## What each one is for

| Script | Path under load | The question it asks |
| --- | --- | --- |
| `grade_announcement.js` | `GET /students/me/grades/terms/{term}` | The read surge when results are published: every student, one minute. |
| `registration_burst.js` | `POST /registration/enroll` | The write burst when registration opens. Measures the cost of contention; the *correctness* of it is already proven by `tests/Concurrency`. |
| `report_export.js` | `GET /reports/{key}/export.csv` | End-of-term reporting, in **both languages** — A16 put both name columns into the GROUP BY clauses, and this is where the cost of that would show. |
| `document_render.js` | `GET /students/me/transcript/pdf` | The heaviest request this system serves: mPDF with an embedded Arabic face, shaping, a logo and several pages. CPU in the web process, not a query. |

## Every variable is required, none is defaulted

The previous version of these scripts lived inside a markdown document and
defaulted its identifiers to strings like `REPLACE_WITH_REAL_PUBLIC_ID`. Run
that way, it would have produced a wall of 404s and a very impressive
requests-per-second figure measuring nothing.

So each script stops with a named error if something it needs is missing:

| Variable | Used by | How to get one |
| --- | --- | --- |
| `BASE_URL` | all | defaults to `http://localhost:8000` |
| `STUDENT_TOKEN` | grades, documents | sign in as a seeded student, take the Sanctum token |
| `STUDENT_TOKENS` | registration | **two or more**, comma separated — one student racing themselves proves nothing |
| `ADMIN_TOKEN` | reports | an account holding `reports.export` |
| `TERM_ID` | grades, registration, reports | the term's `public_id` |
| `SECTION_ID` | registration | the section's `public_id`, on a section with few seats |

## Reading a result honestly

- **A refusal is not a failure.** `registration_burst.js` counts 422s as
  `refused_by_a_rule`, separately from server errors, because a full section
  refusing an enrolment is the system working.
- **A withheld result is not a fast result.** `grade_announcement.js` tracks
  `withheld_pending_publication` separately: A1 withholds a term that still
  holds an unpublished grade, which is correct and much cheaper, and averaging
  it in would report a latency for work that did not happen.
- **A 200 is not a document.** `document_render.js` checks the PDF is larger
  than 5 KB, because a truncated render answers 200 and is useless.

When a run does happen, record it in `docs/academic-audit/validation.md` with
the date, the hardware, the seeded volume and the numbers — and only then may
anything in `docs/LOAD_TESTING.md` be cited as a measurement.

