<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\CatechesisClass;
use App\Models\Catechumen;
use App\Models\User;
use App\Support\NameNormalizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CatechumenRegistrationService
{
    public function __construct(
        private DuplicateCatechumenDetector $duplicateDetector,
        private TemporaryPasswordGenerator $passwordGenerator,
        private EnrollmentService $enrollmentService,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{catechumen: Catechumen, username: string, temporary_password: string}
     */
    public function register(User $actor, array $data, ?UploadedFile $photo = null): array
    {
        $duplicates = $this->duplicateDetector->find($data['last_name'], $data['birth_date']);

        if ($duplicates->isNotEmpty() && ! ($data['acknowledge_duplicates'] ?? false)) {
            throw ValidationException::withMessages([
                'last_name' => ['Un catéchumène avec le même nom et la même date de naissance existe déjà.'],
            ]);
        }

        $class = CatechesisClass::query()->with('year')->findOrFail($data['catechesis_class_id']);

        return DB::transaction(function () use ($actor, $data, $photo, $class) {
            $temporaryPassword = $this->passwordGenerator->generate();
            $username = $this->uniqueUsername($data['first_names'], $data['last_name']);

            $user = User::query()->create([
                'name' => trim($data['first_names'].' '.$data['last_name']),
                'username' => $username,
                'email' => $data['email'] ?? null,
                'password' => $temporaryPassword,
                'role' => UserRole::Catechumene,
                'is_active' => true,
                'must_change_password' => true,
            ]);

            $photoPath = $photo?->store('catechumens', 'public');

            $catechumen = Catechumen::query()->create([
                'user_id' => $user->id,
                'last_name' => $data['last_name'],
                'first_names' => $data['first_names'],
                'normalized_last_name' => NameNormalizer::normalize($data['last_name']),
                'birth_date' => $data['birth_date'],
                'birth_place' => $data['birth_place'],
                'sex' => $data['sex'],
                'guardian_contact' => $data['guardian_contact'],
                'email' => $data['email'] ?? null,
                'is_baptized' => (bool) ($data['is_baptized'] ?? false),
                'baptism_date' => $data['baptism_date'] ?? null,
                'baptism_parish' => $data['baptism_parish'] ?? null,
                'photo_path' => $photoPath,
            ]);

            $this->enrollmentService->enroll($actor, $catechumen, $class, $data['reason'] ?? null);

            $this->auditLogger->log('catechumen.created', $actor, $catechumen, $data['reason'] ?? null, [
                'username' => $username,
                'class_id' => $class->id,
            ]);

            return [
                'catechumen' => $catechumen->load(['user', 'enrollments.catechesisClass.site', 'enrollments.catechesisClass.level']),
                'username' => $username,
                'temporary_password' => $temporaryPassword,
            ];
        });
    }

    private function uniqueUsername(string $firstNames, string $lastName): string
    {
        $base = Str::of(NameNormalizer::normalize($firstNames.' '.$lastName))
            ->replace(' ', '.')
            ->substr(0, 40)
            ->toString();

        $base = $base !== '' ? $base : 'catechumene';
        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.'.'.$suffix;
            $suffix++;
        }

        return $username;
    }
}
