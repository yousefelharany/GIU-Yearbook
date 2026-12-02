<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

// Talks to Cloudinary, so the controller does not have to
// (the same idea as StudentService in Angular).
class CloudinaryService
{
    private array $config;

    public function __construct()
    {
        $this->config = config('services.cloudinary');
    }

    /** Upload one image. The answer includes secure_url and public_id. */
    public function upload(UploadedFile $file): array
    {
        $params = ['folder' => $this->config['folder'], 'timestamp' => time()];

        return Http::attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
            ->post($this->endpoint('image/upload'), $this->sign($params))
            ->throw() // turn a 4xx/5xx answer from Cloudinary into an exception
            ->json();
    }

    /** Delete an image by its public_id. */
    public function delete(string $publicId): bool
    {
        $params = ['public_id' => $publicId, 'timestamp' => time()];

        return Http::asForm()
            ->post($this->endpoint('image/destroy'), $this->sign($params))
            ->successful();
    }

    private function endpoint(string $action): string
    {
        return "https://api.cloudinary.com/v1_1/{$this->config['cloud_name']}/{$action}";
    }

    // STEP 1: sort the parameters, join them as name=value&name=value and add the
    // secret at the end. STEP 2: send the SHA-1 of that text. The secret never travels.
    private function sign(array $params): array
    {
        ksort($params);
        $toSign = urldecode(http_build_query($params));

        return $params + [
            'api_key' => $this->config['api_key'],
            'signature' => sha1($toSign . $this->config['api_secret']),
        ];
    }
}
