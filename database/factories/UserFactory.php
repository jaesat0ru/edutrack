<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Builds Firestore-backed users in tests and seeders (same calls as an Eloquent factory). */
class UserFactory
{
    protected static ?string $password = null;

    private int $count = 1;

    /** @var list<array|\Closure> */
    private array $states = [];

    public static function new(): static
    {
        return new static;
    }

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'role' => 'team_member',
        ];
    }

    public function count(int $count): static
    {
        $clone = clone $this;
        $clone->count = $count;

        return $clone;
    }

    public function state(array|\Closure $state): static
    {
        $clone = clone $this;
        $clone->states[] = $state;

        return $clone;
    }

    public function unverified(): static
    {
        return $this->state(['email_verified_at' => null]);
    }

    public function make(array $attributes = []): User|Collection
    {
        $build = function () use ($attributes): User {
            $data = $this->definition();
            foreach ($this->states as $state) {
                $data = array_merge($data, $state instanceof \Closure ? $state($data) : $state);
            }

            return new User(array_merge($data, $attributes));
        };

        return $this->count === 1 ? $build() : collect(range(1, $this->count))->map($build);
    }

    public function create(array $attributes = []): User|Collection
    {
        $made = $this->make($attributes);

        if ($made instanceof User) {
            $made->save();

            return $made;
        }

        return $made->each(fn (User $user) => $user->save());
    }
}
