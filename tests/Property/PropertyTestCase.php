<?php

namespace Tests\Property;

use Tests\TestCase;
use Eris\TestTrait;
use Illuminate\Foundation\Testing\RefreshDatabase;

abstract class PropertyTestCase extends TestCase
{
    use TestTrait, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Configure Eris for property-based testing
        $this->minimumEvaluationRatio(0.5);
        $this->shrinkingTimeLimit(60);
    }

    /**
     * Set the number of iterations for the test
     */
    protected function setIterations(int $count): void
    {
        // Ensure minimum 100 iterations as per design requirements
        $iterations = max($count, 100);
        $this->limitTo($iterations);
    }

    /**
     * Helper method to create a property test with proper iteration count
     */
    protected function forAllWithIterations(int $iterations, ...$generators)
    {
        $this->setIterations($iterations);
        return $this->forAll(...$generators);
    }
}