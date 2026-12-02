<?php

namespace App\Http\Controllers;

use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Services\CloudinaryService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    /**
     * GET /api/students?search=&faculty=&sort=&page=&per_page=
     * STEP 1: Validate the query string, filter, sort, then paginate.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'faculty' => ['nullable', Rule::in(Student::FACULTIES)],
            // WHITELIST: only these sort names are allowed. Never put a
            // value from the URL straight into orderBy().
            'sort' => ['nullable', Rule::in(['featured', 'name'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $query = Student::query()->filter($filters);

        // The second orderBy('id') is a tie-breaker. Without it, students with
        // the same name (or the same featured flag) can swap places between
        // pages, so one student appears twice and another never appears.
        $query = ($filters['sort'] ?? 'featured') === 'name'
            ? $query->orderBy('name')->orderBy('id')
            : $query->orderByDesc('featured')->orderBy('id');

        // paginate() reads ?page= by itself and adds links + meta to the JSON.
        // withQueryString() keeps ?search= and ?faculty= inside those links.
        return StudentResource::collection(
            $query->paginate($filters['per_page'] ?? 6)->withQueryString()
        );
    }

    /** POST /api/students  -> 201 Created */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate($this->rules('required'));

        $student = Student::create($this->toColumns($data));

        return (new StudentResource($student))->response()->setStatusCode(201);
    }

    /**
     * GET /api/students/{student}
     * `Student $student` is ROUTE MODEL BINDING: Laravel finds the row by the
     * id in the URL and answers 404 by itself when there is none.
     */
    public function show(Student $student): StudentResource
    {
        return new StudentResource($student);
    }

    /**
     * PUT   /api/students/{student}  -> replace: every field is required
     * PATCH /api/students/{student}  -> change some: fields are optional
     * apiResource sends both verbs to this one method.
     */
    public function update(Request $request, Student $student): StudentResource
    {
        $presence = $request->isMethod('put') ? 'required' : 'sometimes';
        $data = $request->validate($this->rules($presence));

        $student->update($this->toColumns($data));

        return new StudentResource($student);
    }

    /** DELETE /api/students/{student}  -> 204 No Content (success, nothing to send back) */
    public function destroy(Student $student, CloudinaryService $cloudinary): Response
    {
        if ($student->photo_public_id) {
            $cloudinary->delete($student->photo_public_id); // do not leave an orphan image behind
        }

        $student->delete();

        return response()->noContent();
    }

    /** POST /api/students/{student}/photo  (multipart/form-data, field name: photo) */
    public function uploadPhoto(Request $request, Student $student, CloudinaryService $cloudinary): JsonResponse|StudentResource
    {
        $request->validate([
            // `image` + `mimes` check the real file type. max is in KILOBYTES: 2048 = 2 MB.
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        try {
            $result = $cloudinary->upload($request->file('photo'));
        } catch (RequestException|ConnectionException $e) {
            // Cloudinary refused us (bad key?) or could not be reached (no internet, SSL).
            report($e);

            return response()->json(['message' => 'The image service failed. Check your CLOUDINARY_* values.'], 502);
        }

        // Order matters: upload first, save second, delete the OLD image last.
        // If anything fails on the way, the student never ends up without a photo.
        $oldPublicId = $student->photo_public_id;

        $student->update([
            'photo' => $result['secure_url'],
            'photo_public_id' => $result['public_id'],
        ]);

        if ($oldPublicId) {
            $cloudinary->delete($oldPublicId);
        }

        return new StudentResource($student);
    }

    /** The validation rules, shared by store (POST) and update (PUT/PATCH). */
    private function rules(string $presence): array
    {
        return [
            'name' => [$presence, 'string', 'max:100'],
            'faculty' => [$presence, Rule::in(Student::FACULTIES)],
            'classYear' => [$presence, 'integer', 'between:2020,2040'],
            'quote' => [$presence, 'string', 'max:160'],
            'featured' => ['sometimes', 'boolean'],
        ];
    }

    /** The API speaks classYear (like Angular), the table says class_year. */
    private function toColumns(array $data): array
    {
        if (array_key_exists('classYear', $data)) {
            $data['class_year'] = $data['classYear'];
            unset($data['classYear']);
        }

        return $data;
    }
}
