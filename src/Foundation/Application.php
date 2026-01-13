<?php

namespace Ahmed\Foundation;

use Ahmed\Container\Container;
use Ahmed\Http\Request;
use Ahmed\Http\Response;
use Ahmed\Routing\Router;

/**
 * Application - The Core of the Framework
 * 
 * Design Patterns Used:
 * - Facade Pattern: Provides simplified interface to complex subsystems
 * - Service Container Pattern: Central registry and DI container
 * - Bootstrap Pattern: Initializes and configures the application
 * 
 * SOLID Principles:
 * - Single Responsibility: Manages application lifecycle and core services
 * - Dependency Inversion: Depends on Container abstraction
 * - Open/Closed: Extensible via service providers
 */
class Application extends Container
{
    /**
     * Framework version
     */
    const VERSION = '1.0.0';

    /**
     * Base path of the application
     * @var string
     */
    protected string $basePath;

    /**
     * Indicates if the application has been bootstrapped
     * @var bool
     */
    protected bool $hasBeenBootstrapped = false;

    /**
     * All registered service providers
     * @var array
     */
    protected array $serviceProviders = [];

    /**
     * All booted service providers
     * @var array
     */
    protected array $bootedProviders = [];

    /**
     * Create a new Application instance
     * 
     * @param string|null $basePath
     */
    public function __construct(?string $basePath = null)
    {
        if ($basePath) {
            $this->setBasePath($basePath);
        }

        $this->registerBaseBindings();
        $this->registerCoreServices();
    }

    /**
     * Register the base bindings into the container
     * Binds the application instance itself
     * 
     * @return void
     */
    protected function registerBaseBindings(): void
    {
        // Make the application instance available throughout
        static::setInstance($this);

        // Bind 'app' to this instance
        $this->instance('app', $this);

        // Bind Application class to this instance
        $this->instance(Application::class, $this);

        // Bind Container class to this instance (since we extend it)
        $this->instance(Container::class, $this);
    }

    /**
     * Static instance for global access (Singleton Pattern)
     * @var Application|null
     */
    protected static ?Application $instance = null;

    /**
     * Set the globally available instance of the application
     * 
     * @param Application|null $app
     * @return Application|null
     */
    public static function setInstance(?Application $app = null): ?Application
    {
        return static::$instance = $app;
    }

    /**
     * Get the globally available instance of the application
     * 
     * @return Application|null
     */
    public static function getInstance(): ?Application
    {
        return static::$instance;
    }

    /**
     * Register core framework services
     * These are essential services needed by the framework
     * 
     * @return void
     */
    protected function registerCoreServices(): void
    {
        // Register Request as singleton (one request per lifecycle)
        $this->singleton(Request::class, function ($app) {
            return Request::capture();
        });

        // Alias 'request' to Request class for easy access
        $this->singleton('request', function ($app) {
            return $app->make(Request::class);
        });

        // Register Router as singleton
        $this->singleton(Router::class, function ($app) {
            return new Router($app);
        });

        // Alias 'router' to Router class
        $this->singleton('router', function ($app) {
            return $app->make(Router::class);
        });

        // Register Kernel
        $this->singleton(Kernel::class, function ($app) {
            return new Kernel($app);
        });

        // Alias 'kernel' to Kernel class
        $this->singleton('kernel', function ($app) {
            return $app->make(Kernel::class);
        });
    }

    /**
     * Set the base path of the application
     * 
     * @param string $basePath
     * @return $this
     */
    public function setBasePath(string $basePath): static
    {
        $this->basePath = rtrim($basePath, '\/');

        $this->bindPathsInContainer();

        return $this;
    }

    /**
     * Bind important paths into the container
     * 
     * @return void
     */
    protected function bindPathsInContainer(): void
    {
        $this->instance('path.base', $this->basePath());
        $this->instance('path.app', $this->appPath());
        $this->instance('path.config', $this->configPath());
        $this->instance('path.public', $this->publicPath());
        $this->instance('path.storage', $this->storagePath());
    }

    /**
     * Get the base path of the application
     * 
     * @param string $path
     * @return string
     */
    public function basePath(string $path = ''): string
    {
        return $this->basePath . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the app path
     * 
     * @param string $path
     * @return string
     */
    public function appPath(string $path = ''): string
    {
        return $this->basePath('app') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the config path
     * 
     * @param string $path
     * @return string
     */
    public function configPath(string $path = ''): string
    {
        return $this->basePath('config') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the public path
     * 
     * @param string $path
     * @return string
     */
    public function publicPath(string $path = ''): string
    {
        return $this->basePath('public') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Get the storage path
     * 
     * @param string $path
     * @return string
     */
    public function storagePath(string $path = ''): string
    {
        return $this->basePath('storage') . ($path ? DIRECTORY_SEPARATOR . $path : $path);
    }

    /**
     * Bootstrap the application
     * This is where we load configuration, register providers, etc.
     * 
     * @return void
     */
    public function bootstrap(): void
    {
        if ($this->hasBeenBootstrapped) {
            return;
        }

        // Load configuration files
        $this->loadConfiguration();

        // Boot all registered service providers
        $this->bootProviders();

        $this->hasBeenBootstrapped = true;
    }

    /**
     * Load configuration files
     * 
     * @return void
     */
    protected function loadConfiguration(): void
    {
        // TODO: Implement configuration loading
        // This will be implemented later when we build the Config system
    }

    /**
     * Register a service provider
     * 
     * @param string $provider
     * @return void
     */
    public function register(string $provider): void
    {
        // Create instance of provider
        $providerInstance = new $provider($this);

        // Register it
        if (method_exists($providerInstance, 'register')) {
            $providerInstance->register();
        }

        // Store it
        $this->serviceProviders[] = $providerInstance;
    }

    /**
     * Boot all registered service providers
     * 
     * @return void
     */
    protected function bootProviders(): void
    {
        foreach ($this->serviceProviders as $provider) {
            if (method_exists($provider, 'boot')) {
                $provider->boot();
            }

            $this->bootedProviders[] = $provider;
        }
    }

    /**
     * Handle an incoming HTTP request
     * 
     * @param Request|null $request
     * @return Response
     */
    public function handle(?Request $request = null): Response
    {
        // Bootstrap if not already done
        if (!$this->hasBeenBootstrapped) {
            $this->bootstrap();
        }

        // If request provided, bind it to the container
        if ($request) {
            $this->instance(Request::class, $request);
            $this->instance('request', $request);
        }

        // Get the kernel and handle the request
        $kernel = $this->make(Kernel::class);

        // Get the request from container (will use the one we just bound, or create new)
        $request = $this->make(Request::class);

        return $kernel->handle($request);
    }

    /**
     * Get the framework version
     * 
     * @return string
     */
    public function version(): string
    {
        return static::VERSION;
    }

    /**
     * Determine if the application is running in the console
     * 
     * @return bool
     */
    public function runningInConsole(): bool
    {
        return php_sapi_name() === 'cli' || php_sapi_name() === 'phpdbg';
    }

    /**
     * Get the application environment
     * 
     * @return string
     */
    public function environment(): string
    {
        return $_ENV['APP_ENV'] ?? 'production';
    }

    /**
     * Determine if the application is in debug mode
     * 
     * @return bool
     */
    public function isDebug(): bool
    {
        return (bool) ($_ENV['APP_DEBUG'] ?? true);
    }

    /**
     * Terminate the application
     * 
     * @param Request $request
     * @param Response $response
     * @return void
     */
    public function terminate(Request $request, Response $response): void
    {
        // Call terminate on kernel
        $kernel = $this->make(Kernel::class);

        if (method_exists($kernel, 'terminate')) {
            $kernel->terminate($request, $response);
        }
    }

    /**
     * Magic method to get services from container using property access
     * Example: $app->router instead of $app->make('router')
     * 
     * @param string $key
     * @return mixed
     */
    public function __get(string $key): mixed
    {
        return $this->make($key);
    }

    /**
     * Get the current request instance
     * 
     * @return Request
     */
    public function request(): Request
    {
        return $this->make(Request::class);
    }

    /**
     * Get the router instance
     * 
     * @return Router
     */
    public function router(): Router
    {
        return $this->make(Router::class);
    }
}
