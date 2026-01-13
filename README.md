# Ahmed Framework

A lightweight PHP MVC framework built from scratch to understand modern framework architecture and design patterns.

## 🎯 Project Goal

This project was created as a **deep-dive learning experience** to understand:

- How modern PHP frameworks work under the hood
- MVC (Model-View-Controller) architecture implementation
- Design patterns in real-world applications
- Dependency Injection and IoC Containers
- Request/Response lifecycle management
- Routing systems and parameter extraction

**Every single line of code was written and understood thoroughly** - this is not just a copy-paste project, but a journey of understanding framework internals.

---

## 🏗️ Architecture Overview

### Core Components

The framework is built on these foundational components:

```
┌─────────────────────────────────────────────────────┐
│                  HTTP Request                        │
│                       ↓                              │
│              public/index.php (Entry Point)          │
│                       ↓                              │
│              Application (Bootstrap)                 │
│                       ↓                              │
│         Kernel (HTTP Request Handler)                │
│                       ↓                              │
│         Router (Route Matching & Dispatch)           │
│                       ↓                              │
│   Controller (with Auto Dependency Injection)        │
│                       ↓                              │
│              Response (JSON/HTML)                    │
│                       ↓                              │
│                Browser receives response             │
└─────────────────────────────────────────────────────┘
```

---

## 📦 Features Implemented

### ✅ IoC Container
- **Dependency Injection Container** with auto-wiring
- Singleton and transient binding support
- Automatic constructor dependency resolution using Reflection
- Service locator pattern implementation

**Design Patterns:** Service Locator, Factory, Singleton

### ✅ Application Core
- Central application manager extending Container
- Path management (app, config, public, storage)
- Service registration and bootstrapping
- Global application instance (Singleton)

**Design Patterns:** Facade, Container, Bootstrap

### ✅ HTTP Request Handler
- Captures PHP superglobals ($_GET, $_POST, $_SERVER)
- HTTP method detection (GET, POST, PUT, PATCH, DELETE)
- Method override support (_method field)
- Route parameter binding
- Input validation helpers
- File upload support
- JSON request support

**Design Patterns:** Value Object, Factory, Fluent Interface

### ✅ HTTP Response Handler
- Multiple response types (HTML, JSON, Redirect)
- Status code management
- Headers and cookies support
- Cache control
- File downloads
- Fluent interface for building responses

**Design Patterns:** Builder, Factory, Strategy

### ✅ Routing System
- **Route Class:** Single route representation
  - URI pattern matching with regex compilation
  - Route parameters (`/users/{id}`)
  - Parameter constraints (regex patterns)
  - Named routes
  - Middleware support
  
- **Router Class:** Route collection manager
  - HTTP method routing (GET, POST, PUT, PATCH, DELETE, ANY)
  - Route groups with prefix and middleware
  - Nested route groups
  - Global parameter patterns
  - URL generation from named routes
  - Auto dependency injection in controllers and closures

**Design Patterns:** Registry, Chain of Responsibility, Facade

### ✅ HTTP Kernel
- Request lifecycle management
- Exception handling (development vs production)
- JSON and HTML error responses
- Response preparation
- Middleware infrastructure (ready for expansion)

**Design Patterns:** Pipeline, Template Method, Chain of Responsibility

---

## 🎨 Design Patterns Used

This framework implements various design patterns:

| Pattern | Component | Purpose |
|---------|-----------|---------|
| **Service Locator** | Container | Central service registry |
| **Factory** | Request, Response, Router | Object creation |
| **Singleton** | Application, Services | Single instance management |
| **Dependency Injection** | Container | Auto-wiring dependencies |
| **Facade** | Application | Simplified interface |
| **Builder** | Response | Fluent interface |
| **Strategy** | Response, Route | Different implementations |
| **Registry** | Router | Route collection |
| **Chain of Responsibility** | Router, Kernel | Request processing |
| **Value Object** | Request, Route | Immutable representations |
| **Template Method** | Kernel | Request handling skeleton |

---

## 🔧 SOLID Principles Applied

Every component follows SOLID principles:

- **S**ingle Responsibility: Each class has one clear purpose
- **O**pen/Closed: Extensible via inheritance without modification
- **L**iskov Substitution: Derived classes can replace base classes
- **I**nterface Segregation: Focused, specific methods
- **D**ependency Inversion: Depends on abstractions, not concrete classes

---

## 📂 Project Structure

```
ahmed-framework/
├── app/
│   └── Controllers/         # Application controllers
│       └── HomeController.php
├── config/                  # Configuration files (future)
├── docs/                    # Documentation & diagrams
│   ├── README.md
│   ├── request-lifecycle.md
│   ├── dependency-injection.md
│   └── routing-flow.md
├── public/                  # Public web root
│   └── index.php           # Entry point
├── routes/                  # Route definitions
│   └── web.php
├── src/                     # Framework core
│   ├── Container/
│   │   └── Container.php   # IoC Container
│   ├── Foundation/
│   │   ├── Application.php # Application core
│   │   └── Kernel.php      # HTTP kernel
│   ├── Http/
│   │   ├── Request.php     # HTTP request
│   │   ├── Response.php    # HTTP response
│   │   └── Exceptions/     # HTTP exceptions
│   └── Routing/
│       ├── Route.php       # Single route
│       └── Router.php      # Route manager
├── autoload.php            # PSR-4 autoloader
├── router.php              # Built-in server router
└── README.md
```

---

## 🚀 Getting Started

### Prerequisites
- PHP 8.1 or higher
- Composer (optional, not required currently)

### Installation

1. Clone the repository:
```bash
git clone https://github.com/your-username/ahmed-framework.git
cd ahmed-framework
```

2. Start the development server:
```bash
php -S localhost:8000 router.php
```

3. Open your browser:
```
http://localhost:8000/
```

---

## 📖 Usage Examples

### Basic Routes

```php
// routes/web.php

// Simple route
$router->get('/', [HomeController::class, 'index']);

// Route with closure
$router->get('/hello', function () {
    return Response::json(['message' => 'Hello World!']);
});

// Route with parameters
$router->get('/users/{id}', function (Request $request, int $id) {
    return Response::json([
        'user_id' => $id,
        'name' => $request->input('name')
    ]);
})->where('id', '[0-9]+');
```

### Route Groups

```php
// API routes
$router->group(['prefix' => 'api'], function ($router) {
    $router->get('/users', [UserController::class, 'index']);
    $router->post('/users', [UserController::class, 'store']);
});

// Admin routes with middleware (future)
$router->group(['prefix' => 'admin', 'middleware' => 'auth'], function ($router) {
    $router->get('/dashboard', [AdminController::class, 'index']);
});
```

### Dependency Injection

```php
class UserController
{
    // Constructor injection - auto-wired!
    public function __construct(
        protected UserRepository $repository,
        protected Logger $logger
    ) {}
    
    // Method injection - auto-wired!
    public function show(Request $request, int $id)
    {
        $user = $this->repository->find($id);
        return Response::json($user);
    }
}
```

### Responses

```php
// JSON response
return Response::json(['data' => $users]);

// HTML response
return Response::make('<h1>Hello</h1>');

// Redirect
return Response::redirect('/home');

// Error responses
return Response::notFound('User not found');
return Response::error('Something went wrong', 500);

// With headers
return Response::json($data)
    ->header('X-Custom', 'Value')
    ->cache(3600);
```

---

## 🧪 Available Routes

Try these routes in your browser:

| Route | Description |
|-------|-------------|
| `GET /` | Home page |
| `GET /hello` | Hello World |
| `GET /test` | JSON test response |
| `GET /users/{id}` | User detail (e.g., `/users/5`) |
| `GET /api/status` | API status |
| `GET /api/health` | Health check |
| `GET /admin/dashboard` | Admin dashboard |
| `POST /contact` | Contact form |

---

## 📚 Learning Resources

This project demonstrates practical implementation of concepts from:

- Laravel Framework Architecture
- Symfony Components
- PSR Standards (PSR-4 Autoloading, PSR-7 HTTP Messages concepts)
- Design Patterns (Gang of Four)
- SOLID Principles
- Dependency Injection patterns

---

## 🔜 Future Enhancements

Potential features to implement:

- [ ] Middleware system (Pipeline pattern)
- [ ] View engine (Blade-like templating)
- [ ] Database layer (Query Builder, ORM)
- [ ] Configuration system (.env support)
- [ ] Session management
- [ ] Authentication system
- [ ] Validation system
- [ ] Service Providers
- [ ] Event system
- [ ] Logging system
- [ ] Testing suite (PHPUnit)

---

## 🎓 What I Learned

Through building this framework, I gained deep understanding of:

1. **Container & Dependency Injection**
   - How IoC containers work internally
   - Reflection API for auto-wiring
   - Service resolution strategies
   - Singleton vs Transient lifecycles

2. **Request/Response Lifecycle**
   - How frameworks capture HTTP requests
   - Request routing and dispatching
   - Response preparation and sending
   - Exception handling strategies

3. **Routing Systems**
   - Pattern matching with regex
   - Parameter extraction
   - Route groups and prefixes
   - Named routes and URL generation

4. **Design Patterns in Practice**
   - When and why to use specific patterns
   - How patterns interact in real systems
   - Trade-offs between different approaches

5. **SOLID Principles**
   - Practical application of each principle
   - How they improve maintainability
   - Balancing principles with pragmatism

---

## 📝 License

This project is open-source and available under the MIT License.

---

## 👤 Author

**Ahmed**

- Learning through building
- Deep dive into framework internals
- Every line read, understood, and written with purpose

---

## 🙏 Acknowledgments

This project was inspired by:
- Laravel Framework
- Symfony Components
- Modern PHP best practices

Built with curiosity, patience, and a desire to understand how things **really** work.

---

**Note:** This is an educational project. For production applications, use established frameworks like Laravel, Symfony, or Slim.