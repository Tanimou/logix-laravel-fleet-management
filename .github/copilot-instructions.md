# 🚀 Unified PHP, # 🚗 Logix Laravel Fleet Management - AI Coding Agent Instructions

## Project Overview

**Logix Laravel** is a comprehensive fleet management system built with Laravel 10.x and Filament v3.x, featuring dual-panel architecture for companies and vehicle owners, real-time GPS tracking, automated alerts, and advanced reporting with Excel export capabilities.

---

## 🏗️ Core Architecture Patterns

### **Multi-Panel Filament Structure**
- **Admin Panel**: `/admin` - Super admin access to all companies
- **User Panel**: `/user` - Company fleet managers with full access
- **Vehicle Owner Panel**: `/vehicleowner` - Limited access for vehicle owners

```php
// Always check current panel context
$panel->getId() === 'user' // Company panel
$panel->getId() === 'vehicleowner' // Vehicle owner panel
$panel->getId() === 'admin' // Admin panel
```

### **Multi-Tenant Data Architecture**
- **Key Pattern**: All models filter by `company_account_id`
- **Authentication Guards**: `web` (User), `vehicleowner` (VehicleOwner), `filament` (Admin)
- **String Primary Keys**: Most models use UUID strings, not auto-increment integers

```php
// Critical: Always apply company filtering in resources
public static function getEloquentQuery(): Builder
{
    return parent::getEloquentQuery()
        ->where('company_account_id', Auth::user()->company_account_id);
}

// Model pattern with UUID primary key
protected $keyType = 'string';
public $incrementing = false;
static::creating(function ($model) {
    $model->id = (string) Str::uuid();
});
```

---

## 🔧 Essential Development Patterns

### **Service Layer Architecture**
- **AdvancedReportsService**: Core business logic for all reporting
- **ExcelExportService**: Centralized Excel formatting and styling
- **NotificationService**: Multi-channel alert system
- Business logic MUST be in services, not controllers/resources

```php
// Always inject services into constructors
public function __construct(
    private AdvancedReportsService $reportsService,
    private ExcelExportService $excelService
) {}
```

### **GPS & Real-Time Data Patterns**
- **Multi-Vendor GPS**: Okontrol, Fleeti, Tracksafe, Optimum
- **Sync Commands**: Run every 3-5 minutes via Laravel scheduler
- **Data Normalization**: All GPS data goes through `VehicleGpsData` model

```php
// GPS sync command pattern
protected $signature = 'sync:provider-gps';
// Always check company settings for API credentials
$settings = CompanyAccountSettings::where('company_account_id', $company->id)->first();
```

### **Alert System Architecture**
- **Incident Types**: Speed violations, zone violations, working hours, absence
- **Command Pattern**: All alert commands follow same structure
- **Database Storage**: `IncidentAlert` model with increment pattern

```php
// Alert recording pattern
IncidentAlert::incrementAlert(
    $driverId, $vehicleId, $companyId,
    IncidentAlert::ALERT_SPEED_LIMIT, $alertDetails
);
```

---

## 📊 Reporting & Export System

### **Report Structure Pattern**
- **Filament Pages**: Each report has dedicated page in `app/Filament/User/Resources/AdvancedReportsResource/Pages/`
- **Export Classes**: One per report type in `app/Exports/`
- **Multi-Sheet Export**: `AllReportsExport` combines all reports

```php
// Export class pattern
class ReportExport implements FromCollection, WithHeadings, WithStyles
{
    public function __construct(
        private AdvancedReportsService $reportsService,
        private string $companyAccountId,
        private Carbon $startDate, private Carbon $endDate,
        private array $filters = []
    ) {}
}
```

### **Excel Export Integration**
- **Actions in Filament**: `exportExcel()` and `exportAllReports()` methods
- **Professional Formatting**: Use `ExcelExportService` for consistent styling
- **No Pagination**: Excel exports must show ALL data, not paginated results

---

## 🚨 Critical Commands & Scheduling

### **GPS Sync Commands (Required)**
```bash
php artisan sync:okontrol-gps      # Every 5 minutes
php artisan sync:fleeti-gps        # Every 4 minutes  
php artisan sync:tracksafe-gps     # Every 3 minutes
php artisan sync:optimum-gps       # Every 3 minutes
```

### **Alert Commands (Production Critical)**
```bash
php artisan notify:speed-limit                    # Every 10 minutes
php artisan notify:working-hours-violations       # Every 30 minutes
php artisan notify:vehicles-outside-zone          # Every 15 minutes
php artisan notify:absent-drivers                 # Daily 11:00 AM
```

### **Testing Commands**
```bash
php -l app/path/to/file.php        # Always check syntax
php artisan queue:work             # For testing queued jobs
```

---

## 🗄️ Key Database Patterns

### **Primary Key Types**
```php
// String UUIDs (most models)
protected $keyType = 'string';
public $incrementing = false;

// Key relationships
Vehicle::class        -> 'id' (string UUID)
CompanyAccount::class -> 'id' (string UUID)  
VehicleOwner::class   -> 'id' (string UUID)
User::class          -> 'id' (integer, auto-increment)
```

### **Multi-Tenant Filtering**
- **Company Context**: `company_account_id` on most models
- **Vehicle Category**: Companies have vehicle categories that filter vehicle types
- **User Profiles**: Non-super users see only assigned vehicles via `profile->vehicles`

---

## 🔐 Authentication & Authorization Patterns

### **Guard Usage**
```php
Auth::guard('web')->user()           // User panel
Auth::guard('vehicleowner')->user()  // Vehicle owner panel
Auth::guard('filament')->user()      // Admin panel
```

### **Panel Access Control**
```php
// In VehicleOwner model
public function canAccessPanel(Panel $panel): bool {
    return $this->is_active && $panel->getId() === 'vehicleowner';
}
```

### **Resource Visibility**
- **Dynamic Navigation**: Many resources check user permissions in `getNavigationIcon()` and `getNavigationGroup()`
- **Company Settings**: Use `CompanyAccountSettings` for feature toggles

---

## 🧪 Testing & Debugging Best Practices

### **Always Validate Syntax First**
```bash
php -l app/Console/Commands/YourCommand.php
php -l app/Services/YourService.php
```

### **Test Service Instantiation**
```php
// Test in artisan tinker or test script
$service = app(AdvancedReportsService::class);
$export = new YourExport($service, 'company-id', $start, $end);
```

### **Debug Multi-Tenant Issues**
- Check `company_account_id` filtering in all queries
- Verify authentication guard usage
- Test with different user types (super_user vs normal user)

---

## ⚠️ Common Pitfalls to Avoid

1. **Never hardcode company IDs** - Always use `Auth::user()->company_account_id`
2. **Don't skip company filtering** - Multi-tenant security is critical
3. **UUID vs Integer PKs** - Most models use string UUIDs, not integers
4. **Guard Context** - Wrong auth guard will cause authorization failures
5. **Service Dependencies** - Always inject services, don't instantiate directly
6. **Excel Pagination** - Export ALL data, not paginated results
7. **GPS Data Validation** - Always validate coordinates before geofencing calculations

---

This project prioritizes **multi-tenant security**, **real-time GPS processing**, and **professional reporting**. When in doubt, check existing patterns in the codebase rather than inventing new approaches. & Livewire Best Practices Guide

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
