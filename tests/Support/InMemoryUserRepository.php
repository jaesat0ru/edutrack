<?php

namespace Tests\Support;

use App\Repositories\UserRepository;

class InMemoryUserRepository extends InMemoryNumericDocumentRepository implements UserRepository
{
    public function create(array $attributes): array
    {
        return $this->createRecord($attributes);
    }

    public function find(int|string $id): ?array
    {
        return $this->findRecord($id);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->recordsWhere('email', mb_strtolower(trim($email)))[0] ?? null;
    }

    public function findMany(array $ids): array
    {
        return array_values(array_filter(array_map(fn (int|string $id): ?array => $this->find($id), $ids)));
    }

    public function update(int|string $id, array $attributes): ?array
    {
        return $this->updateRecord($id, $attributes);
    }

    public function delete(int|string $id): void
    {
        $this->deleteRecord($id);
    }

    public function all(): array
    {
        return $this->allRecords();
    }

    public function byRole(string $role): array
    {
        return $this->recordsWhere('role', $role);
    }

    protected function normalise(array $attributes): array
    {
        if (array_key_exists('email', $attributes) && $attributes['email'] !== null) {
            $attributes['email'] = mb_strtolower(trim((string) $attributes['email']));
        }

        foreach (['notify_deadlines', 'notify_plagiarism', 'notify_contribution', 'notify_academic_risk', 'notify_email', 'email_alerts'] as $key) {
            if (array_key_exists($key, $attributes) && $attributes[$key] !== null) {
                $attributes[$key] = (bool) $attributes[$key];
            }
        }

        if (array_key_exists('cgpa_goal', $attributes) && $attributes['cgpa_goal'] !== null) {
            $attributes['cgpa_goal'] = (float) $attributes['cgpa_goal'];
        }

        return $attributes;
    }
}
