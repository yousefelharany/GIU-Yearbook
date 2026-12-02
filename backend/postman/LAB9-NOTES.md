# Lab 9 notes: experiments and reflection

## How to run

1. Start MySQL (XAMPP), then from `backend/`: `php artisan migrate` and `php artisan serve`.
2. In Postman: Import `giu-yearbook.postman_collection.json`.
   - Requests 16 and 17 upload `postman/test-photo.jpg` and `postman/not-an-image.txt`. If Postman cannot find them,
     re-select the files in the request's Body → form-data, or set Settings → Working directory to `backend/`.
3. Send **2 Create** once per student from the lab's table (8 students), then right-click the collection → **Run collection**.
   Each run creates one student (request 2) and deletes it again at the end (requests 7 and 8), so the total stays at 8.

## Collection run (Newman, Postman's command-line runner)

`npx newman run postman/giu-yearbook.postman_collection.json --working-dir .` (from `backend/`):
17 requests, 31 assertions, **29 passed**. The only failures are the two assertions of **16 Upload photo** (502),
caused by the Cloudinary cloud name (see the note at the bottom). Every other request is green.

## Experiment A: safe and idempotent

| Send this | Prediction | What I saw |
|---|---|---|
| POST the same body twice. What does `meta.total` do? | Goes up by 2 (POST is not idempotent) | 8 → 10, two new ids |
| PUT the same body twice. Is the second answer different? | No (PUT is idempotent) | Both answers identical |
| GET the same student three times. Does anything change? | No (GET is safe) | All three identical |

## Experiment B: break it on purpose

| Request | Predicted | Got |
|---|---|---|
| `GET /students/99999` | 404 | 404 |
| POST with `"faculty": "Medicine"` | 422 | 422 |
| POST with `"classYear": "abc"` | 422 | 422 |
| PUT without `quote` | 422 (PUT requires every field) | 422 |
| PATCH with only `{ "quote": "New" }` | 200 (PATCH fields are optional) | 200 |

Without the `Accept: application/json` header, request 6 answers **302** (a redirect to the HTML home page) instead of a 422 JSON error.

## Reflection

1. **Verbs.** POST creates, GET reads, PUT replaces, PATCH changes some fields, DELETE removes. Only GET is safe. GET, PUT and DELETE
   are idempotent; POST is not. DELETE is idempotent because idempotence is about the *server state*: after the first DELETE the
   student is gone, and a second DELETE leaves it just as gone. Only the answer (404) differs.
2. **422 vs 500.** 422 means the client sent data that is understood but invalid, so the client is at fault and can fix the request.
   500 means our code crashed. A bad request must never cause a 500, so validation runs first and stops the request with 422.
3. **Sort whitelist and tie-breaker.** A value from the URL put straight into `orderBy()` could name any column (for example
   `password`) or break the query, so only `name` and `featured` are allowed. `orderBy('id')` after it gives rows with equal names a fixed
   order, so pages never overlap or skip a student.
4. **Server-side filtering and paging.** The browser downloads only one page plus the total. With 8,000 students the old page would
   download and render all of them to show 6 cards: slow to load, heavy on memory, and wasteful on mobile data.
5. **Integration vs unit.** A Postman test sends a real HTTP request through routing, validation, the controller, Eloquent and MySQL,
   and checks the real answer. The Lab 8 unit tests check one Angular piece alone with fakes (component logic, service behaviour, the
   template) quickly and without a server. Postman never looks at that.
6. **Backend upload, old image last.** Uploading from Laravel keeps the API secret on the server, lets Laravel reject bad files
   (type, 2 MB limit), and stores the URL only if saving succeeds. The old image is deleted last so that if the upload or the save
   fails, the student still has their previous photo.

## Note on Cloudinary

The upload returns 502 with the values printed in the manual: Cloudinary answers `Invalid cloud_name GIU_YEARBOOK`, and the API key
belongs to a different cloud name. Put the real cloud name from the instructor in `backend/.env` (`CLOUDINARY_CLOUD_NAME`),
restart `php artisan serve`, and request 16 should then return 200 with a `https://res.cloudinary.com/...` URL.
