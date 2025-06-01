# 🚀 Unified PHP, Laravel & Livewire Best Practices Guide

A concise professional summary highlighting essential best practices in PHP, Laravel, and Livewire development.

---

## ✅ **PSR-4 Coding Standards**

- **Namespaces:** Match namespace structure to folder path exactly.

```php
namespace App\Services;

class PaymentGateway {} // app/Services/PaymentGateway.php
```

- **Composer Autoloading:** Use `composer.json` to map namespaces.

```json
{
  "autoload": {
    "psr-4": { "App\\": "app/" }
  }
}
```

---

## 🎯 **Clean Architecture in Laravel**

- **Entities (Domain Layer):** Plain PHP, independent of frameworks.
- **Use Cases (Application Layer):** Handle business logic separately.
- **Repositories:** Abstract data layer behind interfaces.
- **Controllers:** Thin, delegate logic to services/use-cases.

```php
// Controller (thin)
public function store(CreatePostRequest $request, CreatePostService $service) {
    $post = $service->execute($request->validated());
}

// Repository Interface
interface PostRepositoryInterface {
    public function save(Post $post): void;
}

// Repository Implementation (Eloquent)
class EloquentPostRepository implements PostRepositoryInterface {
    public function save(Post $post): void {
        PostModel::create($post->toArray());
    }
}
```

---

## 🔥 **Laravel Best Practices**

### 🛠️ **Project Structure**

- Use Laravel's default directories (`app/Http/Controllers`, `app/Models`, etc.).
- Add custom layers (`Services`, `Repositories`) clearly separated by responsibility.

### 🎛️ **Controllers, Services & Repositories**

- Controllers: Only handle HTTP input/output.
- Delegate business logic to dedicated services or repositories.

```php
// Thin controller method example
public function update(UserRequest $request, UserService $service) {
    $service->updateUser($request->validated());
}
```

### 🔐 **Middleware**

- Single-purpose, focused middleware for cross-cutting concerns (auth, logging, throttling).

### 📦 **Service Providers**

- Use `register()` for binding.
- Use `boot()` for configuration & initialization.

### 📢 **Events & Queued Listeners**

- Dispatch events for side-effects, handle listeners asynchronously:

```php
OrderCreated::dispatch($order);

// Queued Listener
class NotifyAdmin implements ShouldQueue {
    public function handle(OrderCreated $event) {
        Mail::to($admin)->send(new OrderNotification($event->order));
    }
}
```

---

## 💾 **Eloquent ORM**

- Avoid N+1 with eager loading (`with()`).
- Use query scopes for repeated conditions.
- Protect attributes with `$fillable`.

```php
$posts = Post::with('author')->latest()->paginate(10);
```

---

## 📚 **Common Laravel Scenarios**

### 🔑 **Authentication (Sanctum)**

- Issue API tokens securely:

```php
$user->tokens()->delete();
$token = $user->createToken('auth')->plainTextToken;
```

### 📌 **Validation**

- Leverage Laravel Form Requests for input validation:

```php
public function rules() {
    return [
        'email' => ['required', 'email', new CorporateEmail],
        'password' => 'required|confirmed|min:8',
    ];
}
```

### 📝 **CRUD with Repositories**

- Implement CRUD using repositories to abstract database interactions.

```php
public function store(PostRequest $request, PostRepository $repo) {
    $repo->create($request->validated());
}
```

### 📑 **Database Queries**

- Prefer Eloquent for standard CRUD.
- Use Query Builder for reports or complex joins.
- Raw SQL rarely and with parameter binding.

---

## 🔗 **Webhooks (Inbound & Outbound)**

- **Inbound:** Verify signatures, idempotent processing, async handling.
- **Outbound:** Sign webhooks, queue & retry failures.

---

## 🌐 **API Design**

- Consistent resource structure using API Resources.
- HTTP methods/status codes correctly.
- Pagination for large datasets.

```php
return new PostResource($post);
```

---

## ⚡ **Laravel Livewire Best Practices**

### 🎨 **Component Structure**

- Name classes `PascalCase`, views `kebab-case`.
- Components should have a single, clear responsibility.

### 🔄 **Data Binding & Validation**

- Validate properties via component methods:

```php
public function submit() {
    $validated = $this->validate([...]);
}
```

- Immediate feedback using Livewire validation hooks.

### 🚦 **Efficient Render Methods**

- Avoid heavy DB queries in `render()`, prefer caching or simple queries.

### ⏳ **Loading States & Events**

- Clearly indicate loading states:

```blade
<button wire:click="save" wire:loading.attr="disabled">Save</button>
```

- Use events to communicate between components:

```php
$this->emit('userUpdated');
```

### 🔒 **Security & Authorization**

- Explicit authorization and validation of Livewire actions:

```php
public function delete(User $user) {
    $this->authorize('delete', $user);
    $user->delete();
}
```

### 🧩 **Integration with Clean Architecture**

- Inject services/repositories for business logic, keeping Livewire components presentation-focused.

---

## 🎖️ **Final Recommendations**

- **Consistency:** Follow agreed standards (PSR-4, MVC).
- **Simplicity:** Thin controllers, focused components.
- **Security:** Verify input, auth clearly, sign & verify webhooks.
- **Maintainability:** Separate concerns, clear folder structures, and leverage Laravel’s built-in features.

Following these unified best practices ensures your Laravel, PHP, and Livewire projects remain clean, scalable, secure, and easy to maintain.
