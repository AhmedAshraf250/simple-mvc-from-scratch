<?php

namespace Ahmed\Container;

use Closure;
use ReflectionClass;
use ReflectionParameter;
use Exception;

/**
 * IoC Container - Inversion of Control Container
 * 
 * Design Patterns Used:
 * - Service Locator Pattern: Central registry for services
 * - Factory Pattern: Creates instances dynamically
 * - Singleton Pattern: Manages single instances of services
 * 
 * SOLID Principles:
 * - Single Responsibility: Only manages dependency resolution
 * - Open/Closed: Extensible via bindings, closed for modification
 * - Dependency Inversion: Depends on abstractions (interfaces), not concrete classes
 */
class Container
{
    /**
     * Store of bound services (abstract => concrete)
     * @var array
     */
    protected array $bindings = [];

    /**
     * Store of singleton instances (shared instances)
     * @var array
     */
    protected array $instances = [];

    /**
     * Store of resolved dependencies (caching for performance)
     * @var array
     */
    protected array $resolved = [];

    /**
     * Bind a service into the container
     * 
     * @param string $abstract The interface or abstract class name
     * @param Closure|string|null $concrete The implementation (can be closure, class name, or null)
     * @param bool $shared Whether this should be a singleton
     * @return void
     */
    public function bind(string $abstract, Closure|string|null $concrete = null, bool $shared = false): void
    {
        // If no concrete provided, use abstract as concrete (auto-binding)
        if (is_null($concrete)) {
            $concrete = $abstract;
        }

        $this->bindings[$abstract] = [
            'concrete' => $concrete,
            'shared' => $shared,
        ];
    }

    /**
     * Bind a singleton service (shared instance)
     * 
     * @param string $abstract
     * @param Closure|string|null $concrete
     * @return void
     */
    public function singleton(string $abstract, Closure|string|null $concrete = null): void
    {
        $this->bind($abstract, $concrete, true);
    }

    /**
     * Register an existing instance as a singleton
     * 
     * @param string $abstract
     * @param mixed $instance
     * @return void
     */
    public function instance(string $abstract, mixed $instance): void
    {
        $this->instances[$abstract] = $instance;
    }

    /**
     * Resolve a service from the container
     * 
     * @param string $abstract
     * @param array $parameters Additional parameters for construction
     * @return mixed
     * @throws Exception
     */
    public function make(string $abstract, array $parameters = []): mixed
    {
        // Check if we have a singleton instance already
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        // Get the concrete implementation
        $concrete = $this->getConcrete($abstract);

        // Build the instance
        $object = $this->build($concrete, $parameters);

        // If it's a shared binding (singleton), store the instance
        if (isset($this->bindings[$abstract]) && $this->bindings[$abstract]['shared']) {
            $this->instances[$abstract] = $object;
        }

        // Mark as resolved
        $this->resolved[$abstract] = true;

        return $object;
    }

    /**
     * Get the concrete implementation for an abstract
     * 
     * @param string $abstract
     * @return Closure|string
     */
    protected function getConcrete(string $abstract): Closure|string
    {
        // If bound, return the concrete
        if (isset($this->bindings[$abstract])) {
            return $this->bindings[$abstract]['concrete'];
        }

        // Otherwise, assume abstract is the concrete
        return $abstract;
    }

    /**
     * Build an instance of the concrete implementation
     * Uses Reflection API for automatic dependency injection
     * 
     * @param Closure|string $concrete
     * @param array $parameters
     * @return mixed
     * @throws Exception
     */
    protected function build(Closure|string $concrete, array $parameters = []): mixed
    {
        // If it's a Closure, execute it with the container
        if ($concrete instanceof Closure) {
            return $concrete($this, $parameters);
        }

        // Use Reflection to analyze the class
        try {
            $reflector = new ReflectionClass($concrete);
        } catch (\ReflectionException $e) {
            throw new Exception("Target class [{$concrete}] does not exist.");
        }

        // Check if the class is instantiable
        if (!$reflector->isInstantiable()) {
            throw new Exception("Target class [{$concrete}] is not instantiable.");
        }

        // Get the constructor
        $constructor = $reflector->getConstructor();

        // If no constructor, just instantiate
        if (is_null($constructor)) {
            return new $concrete;
        }

        // Get constructor parameters
        $dependencies = $constructor->getParameters();

        // Resolve dependencies (Auto-wiring)
        $instances = $this->resolveDependencies($dependencies, $parameters);

        // Create and return the instance
        return $reflector->newInstanceArgs($instances);
    }

    /**
     * Resolve constructor dependencies automatically
     * This is the magic of Auto-wiring!
     * 
     * @param array $dependencies Array of ReflectionParameter
     * @param array $parameters Manual parameters
     * @return array
     * @throws Exception
     */
    protected function resolveDependencies(array $dependencies, array $parameters = []): array
    {
        $results = [];

        foreach ($dependencies as $dependency) {
            // If parameter provided manually, use it
            if (array_key_exists($dependency->getName(), $parameters)) {
                $results[] = $parameters[$dependency->getName()];
                continue;
            }

            // Get the type hint
            $type = $dependency->getType();

            // If no type hint, check if it has a default value
            if (is_null($type)) {
                if ($dependency->isDefaultValueAvailable()) {
                    $results[] = $dependency->getDefaultValue();
                } else {
                    throw new Exception("Cannot resolve dependency [{$dependency->getName()}]");
                }
                continue;
            }

            // If it's a built-in type (string, int, etc.)
            if ($type->isBuiltin()) {
                if ($dependency->isDefaultValueAvailable()) {
                    $results[] = $dependency->getDefaultValue();
                } else {
                    throw new Exception("Cannot resolve primitive dependency [{$dependency->getName()}]");
                }
                continue;
            }

            // It's a class dependency - resolve it recursively!
            $results[] = $this->make($type->getName());
        }

        return $results;
    }

    /**
     * Check if a service has been bound
     * 
     * @param string $abstract
     * @return bool
     */
    public function has(string $abstract): bool
    {
        return isset($this->bindings[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * Check if a service has been resolved
     * 
     * @param string $abstract
     * @return bool
     */
    public function resolved(string $abstract): bool
    {
        return isset($this->resolved[$abstract]) || isset($this->instances[$abstract]);
    }

    /**
     * Alias for make() - shorter syntax
     * Implements ArrayAccess-like behavior
     * 
     * @param string $abstract
     * @return mixed
     */
    public function get(string $abstract): mixed
    {
        return $this->make($abstract);
    }

    /**
     * Remove a binding or instance
     * 
     * @param string $abstract
     * @return void
     */
    public function forget(string $abstract): void
    {
        unset($this->bindings[$abstract], $this->instances[$abstract], $this->resolved[$abstract]);
    }

    /**
     * Flush all bindings and instances
     * Useful for testing
     * 
     * @return void
     */
    public function flush(): void
    {
        $this->bindings = [];
        $this->instances = [];
        $this->resolved = [];
    }
}
