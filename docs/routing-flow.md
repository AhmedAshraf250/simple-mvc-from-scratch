# 🔄 Request Lifecycle - UserController Example

## Complete Flow: GET /users/5

```
┌─────────────────────────────────────────────────────────────────┐
│                    1. USER MAKES REQUEST                        │
│                                                                 │
│   Browser: GET http://example.com/users/5                       │
│   ↓                                                             │
│   PHP receives request                                          │
│   - $_SERVER['REQUEST_METHOD'] = 'GET'                          │
│   - $_SERVER['REQUEST_URI'] = '/users/5'                        │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    2. APPLICATION BOOTS                          │
│                                                                  │
│   public/index.php:                                             │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ $app = new Application(__DIR__);                     │    │
│   │                                                       │    │
│   │ What happens inside:                                 │    │
│   │ ✅ Container initialized                              │    │
│   │ ✅ Core services registered:                          │    │
│   │    - Request::class → singleton                       │    │
│   │    - Router::class → singleton                        │    │
│   │    - Kernel::class → singleton                        │    │
│   │ ✅ Paths bound (app, config, public)                  │    │
│   └──────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                  3. REQUEST CAPTURED                             │
│                                                                  │
│   $app->handle();                                               │
│   ↓                                                             │
│   Application→handle() calls:                                   │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ $request = Request::capture();                        │    │
│   │                                                       │    │
│   │ Request object created:                              │    │
│   │ ✅ Wraps $_GET, $_POST, $_SERVER                      │    │
│   │ ✅ Detects method: GET                                 │    │
│   │ ✅ Extracts path: /users/5                            │    │
│   │ ✅ Stored in Container as Singleton                   │    │
│   └──────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                  4. KERNEL HANDLES REQUEST                      │
│                                                                 │
│   $kernel = $app->make(Kernel::class);                          │
│   $response = $kernel->handle($request);                        │
│   ↓                                                             │
│   Kernel delegates to Router                                    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌───────────────────────────────────────────────────────────────┐
│                  5. ROUTER FINDS MATCHING ROUTE               │
│                                                               │
│   $router->dispatch($request);                                │
│   ↓                                                           │
│   Router loops through registered routes:                     │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ Route 1: GET /users                                  │    │
│   │ → matches('GET', '/users/5') → ❌ No match           │    │
│   │                                                      │    │
│   │ Route 2: GET /users/{id}                             │    │
│   │ → matches('GET', '/users/5') → ✅ MATCH!             │    │
│   │                                                      │    │
│   │ Route details:                                       │    │
│   │ - URI: /users/{id}                                   │    │
│   │ - Compiled regex: #^/users/([0-9]+)$#                │    │
│   │ - Match result: ['id' => '5']                        │    │
│   │ - Action: [UserController::class, 'show']            │    │
│   └──────────────────────────────────────────────────────┘    │
│   ↓                                                           │
│   Route parameters extracted:                                 │
│   $request->setRouteParameters(['id' => '5']);                │
└───────────────────────────────────────────────────────────────┘
                              ↓
┌───────────────────────────────────────────────────────────────┐
│              6. CONTROLLER RESOLUTION (DI MAGIC!)             │
│                                                               │
│   $router->runController($request, $route);                   │
│   ↓                                                           │
│   Action: [UserController::class, 'show']                     │
│   ↓                                                           │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ STEP 1: Resolve Controller from Container            │    │
│   │                                                      │    │
│   │ $container->make(UserController::class);             │    │
│   │ ↓                                                    │    │
│   │ Container analyzes constructor:                      │    │
│   │                                                      │    │
│   │ public function __construct(                         │    │
│   │     protected UserRepository $repository,            │    │
│   │     protected Logger $logger                         │    │
│   │ ) {}                                                 │    │
│   │                                                      │    │
│   │ Container uses Reflection:                           │    │
│   │ ✅ Detects: needs UserRepository                     │    │
│   │    ↓ Resolves: $container->make(UserRepository...)   │    │
│   │    ✅ UserRepository created                         │    │
│   │                                                      │    │
│   │ ✅ Detects: needs Logger                             │    │
│   │    ↓ Resolves: $container->make(Logger::class)       │    │
│   │    ✅ Logger created                                 │    │
│   │                                                      │    │
│   │ ✅ UserController instance created with deps!        │    │
│   └──────────────────────────────────────────────────────┘    │
└───────────────────────────────────────────────────────────────┘
                              ↓
┌───────────────────────────────────────────────────────────────┐
│              7. METHOD RESOLUTION (DI MAGIC AGAIN!)           │
│                                                               │
│   Method to call: show(Request $request, int $id)             │
│   ↓                                                           │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ STEP 2: Resolve Method Parameters                    │    │
│   │                                                      │    │
│   │ Router analyzes method signature using Reflection:   │    │
│   │                                                      │    │
│   │ Parameter 1: Request $request                        │    │
│   │ ✅ Type: Request (class)                             │    │
│   │ ✅ Resolve from Container                            │    │
│   │    → $container->make(Request::class)                │    │
│   │    → Returns the SAME singleton request              │    │
│   │                                                      │    │
│   │ Parameter 2: int $id                                 │    │
│   │ ✅ Type: int (builtin)                               │    │
│   │ ✅ Look in route parameters                          │    │
│   │    → $request->route('id') = '5'                     │    │
│   │    → Cast to int: 5                                  │    │
│   │                                                      │    │
│   │ Final parameters: [$requestObject, 5]                │    │
│   └──────────────────────────────────────────────────────┘    │
└───────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    8. METHOD EXECUTION                           │
│                                                                  │
│   $controller->show($request, 5);                               │
│   ↓                                                             │
│   Inside UserController:                                        │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ public function show(Request $request, int $id) {     │    │
│   │                                                       │    │
│   │     // $this->repository already injected!           │    │
│   │     // $this->logger already injected!               │    │
│   │                                                       │    │
│   │     $user = $this->repository->find($id);            │    │
│   │     // $id = 5 from route parameter                  │    │
│   │     // Query: SELECT * FROM users WHERE id = 5       │    │
│   │     // Result: User object {id: 5, name: "Ahmed"}    │    │
│   │                                                       │    │
│   │     return Response::json($user);                    │    │
│   │     // Creates Response with JSON content            │    │
│   │ }                                                     │    │
│   └──────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    9. RESPONSE PREPARATION                       │
│                                                                  │
│   $router->prepareResponse($response);                          │
│   ↓                                                             │
│   Response object:                                              │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ - Content: {"id":5,"name":"Ahmed"}                    │    │
│   │ - Status Code: 200                                    │    │
│   │ - Headers: ['Content-Type' => 'application/json']   │    │
│   └──────────────────────────────────────────────────────┘    │
└─────────────────────────────────────────────────────────────────┘
                              ↓
┌─────────────────────────────────────────────────────────────────┐
│                    10. RESPONSE SENT                             │
│                                                                  │
│   $response->send();                                            │
│   ↓                                                             │
│   ┌──────────────────────────────────────────────────────┐    │
│   │ 1. Send HTTP status: 200 OK                          │    │
│   │ 2. Send headers:                                      │    │
│   │    Content-Type: application/json                    │    │
│   │ 3. Send body:                                         │    │
│   │    {"id":5,"name":"Ahmed"}                            │    │
│   └──────────────────────────────────────────────────────┘    │
│   ↓                                                             │
│   Browser receives response!                                   │
└─────────────────────────────────────────────────────────────────┘
```

---

## 📊 Dependency Injection Flow (Detailed)

```
┌────────────────────────────────────────────────────────────────┐
│              CONTAINER AUTO-WIRING PROCESS                      │
└────────────────────────────────────────────────────────────────┘

When: $container->make(UserController::class)

Step 1: Analyze Constructor
├─ new ReflectionClass(UserController::class)
├─ $constructor = $reflector->getConstructor()
└─ $parameters = $constructor->getParameters()

Step 2: Loop Through Constructor Parameters
├─ Parameter 1: UserRepository $repository
│  ├─ getType() = UserRepository::class
│  ├─ Is class? ✅ Yes
│  ├─ Resolve recursively:
│  │  └─ $container->make(UserRepository::class)
│  │     ├─ Check if bound? No
│  │     ├─ Analyze UserRepository constructor
│  │     ├─ Resolve its dependencies (Database, etc.)
│  │     └─ Create UserRepository instance
│  └─ ✅ Resolved: $repositoryInstance
│
└─ Parameter 2: Logger $logger
   ├─ getType() = Logger::class
   ├─ Is class? ✅ Yes
   ├─ Resolve:
   │  └─ $container->make(Logger::class)
   │     ├─ Check if bound? No
   │     ├─ Analyze Logger constructor
   │     ├─ Resolve its dependencies
   │     └─ Create Logger instance
   └─ ✅ Resolved: $loggerInstance

Step 3: Create Controller
└─ new UserController($repositoryInstance, $loggerInstance)
   └─ ✅ UserController ready with all dependencies!
```

---

## 🎯 Key Points Visualization

```
╔══════════════════════════════════════════════════════════════╗
║                    KEY CONCEPTS                               ║
╚══════════════════════════════════════════════════════════════╝

1. SINGLETON REQUEST
   ┌──────────────────────────────────────┐
   │ Request created ONCE                  │
   │ ↓                                    │
   │ Stored in Container                  │
   │ ↓                                    │
   │ Router uses it                       │
   │ ↓                                    │
   │ Controller receives SAME instance    │
   │ (with route parameters already set!) │
   └──────────────────────────────────────┘

2. DEPENDENCY INJECTION
   ┌──────────────────────────────────────┐
   │ Container analyzes class             │
   │ ↓                                    │
   │ Detects dependencies via Reflection  │
   │ ↓                                    │
   │ Resolves each dependency             │
   │ ↓                                    │
   │ Creates instances automatically      │
   │ ↓                                    │
   │ No manual "new" needed!              │
   └──────────────────────────────────────┘

3. ROUTE PARAMETERS
   ┌──────────────────────────────────────┐
   │ Route: /users/{id}                   │
   │ Request: /users/5                    │
   │ ↓                                    │
   │ Router extracts: ['id' => '5']       │
   │ ↓                                    │
   │ Binds to Request                     │
   │ ↓                                    │
   │ Available as method parameter        │
   └──────────────────────────────────────┘
```

---

## 🔍 Method Resolution Detail

```
Method: show(Request $request, int $id)

For each parameter:

Parameter: Request $request
├─ Type: Request (class)
├─ Strategy: Resolve from Container
└─ Result: $container->make(Request::class)
   └─ Returns singleton Request instance
      └─ Already has route parameters!

Parameter: int $id
├─ Type: int (builtin)
├─ Strategy: Get from route parameters
└─ Result: $request->route('id')
   └─ Returns: '5' (from /users/5)
      └─ Cast to int: 5

Final call: $controller->show($requestInstance, 5)
```

---

## 📋 Summary Flowchart

```
HTTP Request
    ↓
Application Boot
    ↓
Request::capture() → Singleton in Container
    ↓
Kernel→handle()
    ↓
Router→dispatch()
    ↓
Find matching Route
    ↓
Extract route parameters → Bind to Request
    ↓
Resolve Controller
    ├─ Container→make(UserController)
    │   ├─ Resolve UserRepository (DI)
    │   └─ Resolve Logger (DI)
    └─ UserController instance created
    ↓
Resolve Method Parameters
    ├─ Request → from Container (singleton)
    └─ int $id → from route parameters
    ↓
Execute: $controller→show($request, 5)
    ↓
$this->repository->find(5)
    ↓
Return Response::json($user)
    ↓
Response→send()
    ↓
Browser receives JSON
```