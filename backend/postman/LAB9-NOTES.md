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

## Reflection questions

### 1. Which verb creates, reads, replaces, changes and deletes? Which are safe and which are idempotent? Why is DELETE idempotent although its second answer is 404?

| Action | Verb | Safe | Idempotent |
|---|---|---|---|
| Create | POST | no | no |
| Read | GET | yes | yes |
| Replace | PUT | no | yes |
| Change some fields | PATCH | no | depends |
| Delete | DELETE | no | yes |

**Safe** means the request changes nothing on the server, so only GET is safe. **Idempotent** means sending a request twice leaves
the server in the same state as sending it once. Experiment A showed this: two identical POSTs created two students (total 8 → 10),
two identical PUTs gave identical answers, and three GETs changed nothing.

PATCH "depends": `{ "featured": true }` is idempotent (it sets a value), but a PATCH like "add 1 to the counter" would not be.

DELETE is idempotent because idempotence is about the **state of the server**, not the response. After the first DELETE the
student is gone. A second DELETE finds nothing to delete and answers 404, but the server is in exactly the same state: the
student is still gone.

### 2. Why does a bad request get 422 and not 500? Who is at fault in each case?

A **4xx** code means the client asked wrongly and a **5xx** code means the server failed.

- **422 Unprocessable Content:** the server understood the request, but the data breaks the rules, like a missing name,
  `"faculty": "Medicine"` or `"classYear": "abc"`. The **client** is at fault, and the `errors` object tells it exactly what to fix.
- **500 Internal Server Error:** our code crashed. The **server (we, the developers)** is at fault, and the client can do nothing about it.

`$request->validate()` runs before any database code and stops a bad request with a 422. Without it, an empty body would reach
`Student::create()`, MySQL would reject the NULL `name`, and the client would get a 500 for what was really its own mistake.
A 500 must only ever mean a bug in our code. (Similarly, **502** means a service we called, Cloudinary, failed, not us and not the client.)

### 3. Why do we check `sort` against a list, and why add `orderBy('id')` after `orderBy('name')`?

**The whitelist:** `?sort=` comes from the URL, so anyone can type anything there. Passing it straight to `orderBy()` would let a
client sort by any column, including hidden ones like `password` (to learn about them from the order), or send a value that
breaks the SQL and causes a 500. `Rule::in(['featured', 'name'])` accepts only the two sorts we designed. Anything else gets a
422, as request 14 (`?sort=password`) showed.

**The tie-breaker:** when two students have the same name (or, with the default sort, the same `featured` flag), SQL does not promise
any order between them, so they can come back in a different order on each query. Since every page is a separate query, a student
can appear on page 1 and again on page 2 while another student never appears. `orderBy('id')` makes the order unique and stable,
so pages never overlap and never skip anyone. Request 13 checks exactly that: no id on page 2 is also on page 1.

### 4. Why filter and paginate on the server? What would 8,000 students do to the old page?

The old Angular page loaded the whole JSON file and filtered it in the browser. That works for 8 students. With 8,000:

- the browser downloads all 8,000 records (megabytes, slow on mobile data) just to show 6 cards;
- it keeps them all in memory and filters and sorts them in JavaScript, so the page becomes slow, especially on weak phones;
- every visitor repeats all of this on every visit.

On the server, MySQL does the filtering and sorting (fast, and it can use indexes). The API sends back **one page plus the total**
(`meta.total`, `meta.last_page`), so the response stays small however many students there are.

### 5. Why is a Postman test an integration test? What do Lab 8's unit tests check that it does not?

A Postman test sends a **real HTTP request** through every layer together: the route, route model binding, validation, the
controller, the Resource, Eloquent and the real MySQL database. It then checks the real answer. It proves the pieces work
**together**, the definition of an integration test. It does not know or care how the code inside is written.

The Lab 8 unit tests (Vitest + TestBed) test **one Angular piece alone**, with its dependencies replaced by fakes: a component's
logic and template, a service's methods, the saved-students count in the header, the login form's validation. They run in
milliseconds without a server or database, and they check things Postman never sees: what the **user interface** shows and does.
Postman only sees the JSON that goes over the network.

### 6. Why do we upload at the backend and not from the browser? Why is the old image deleted last?

**Upload at the backend:**
- **The secret stays secret.** A signed upload needs the API secret. In Angular code, anyone could read it in the browser's DevTools
  and use our Cloudinary account. In Laravel, it stays in `.env` on the server.
- **Laravel can refuse bad files** before they go anywhere: only real images (jpg, png, webp), at most 2 MB. Request 17 showed a
  `.txt` file being refused with 422.
- **Nothing is left half-done:** the server uploads, saves the URL in MySQL, and cleans up in one place. If the browser uploaded
  directly and then the save failed, an orphan image would stay on Cloudinary.

(Uploading from the browser would need a public "unsigned preset", which anyone could abuse, or a signing endpoint on the server anyway.)

**Delete the old image last:** the order is upload → save → delete the old one. If the upload fails (Cloudinary down: 502),
nothing has changed and the student keeps the old photo. If the save fails, the old photo is still there too. Only once the new
photo is safely uploaded and saved do we delete the old one. If we deleted first and the upload then failed, the student would be
left with a broken link and no photo.

## Note on Cloudinary

The upload returns 502 with the values printed in the manual: Cloudinary answers `Invalid cloud_name GIU_YEARBOOK`, and the API key
belongs to a different cloud name. Put the real cloud name from the instructor in `backend/.env` (`CLOUDINARY_CLOUD_NAME`),
restart `php artisan serve`, and request 16 should then return 200 with a `https://res.cloudinary.com/...` URL.
