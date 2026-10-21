<?php

namespace Tests\Unit;

use Kreait\Firebase\Contract\Firestore;
use Tests\TestCase;

class FirestoreRestTransportTest extends TestCase
{
    public function test_firestore_binding_is_registered_by_the_app_provider(): void
    {
        $resolver = (new \ReflectionClass($this->app))->getMethod('getConcrete');
        $concrete = $resolver->invoke($this->app, Firestore::class);

        $this->assertInstanceOf(\Closure::class, $concrete);
        $this->assertSame(
            \App\Providers\AppServiceProvider::class,
            (new \ReflectionFunction($concrete))->getClosureScopeClass()->getName()
        );
    }
}
