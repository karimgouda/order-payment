# Order and Payment Management API

A Laravel-based RESTful API for managing orders and payments built with clean code principles, custom JWT authentication, and a Strategy Pattern layout for payment gateway extensibility.

---

## Technical Stack & Features

- **Framework**: Laravel 11.x
- **PHP**: ^8.2 (Running PHP 8.4.11)
- **Database**: MySQL (local development) / Configurable to SQLite/Postgres
- **Security**: Custom, lightweight JWT Auth Guard
- **Design Pattern**: Strategy Pattern for Payment Gateways
- **Testing**: PHPUnit tests covering 100% of core payment and order flows

---

## Setup & Installation

Follow these steps to set up and run the project locally.

### 1. Requirements
Ensure you have the following installed on your machine:
- PHP >= 8.2
- Composer
- MySQL Database Server

### 2. Install Dependencies
Clone the repository and run Composer install:
```bash
composer install
```

### 3. Environment File
Copy the `.env.example` file to `.env`:
```bash
cp .env.example .env
```
Ensure your database parameters in `.env` are configured for **MySQL**:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=eshop
DB_USERNAME=root
DB_PASSWORD=
```
Make sure you create the local database:
```sql
CREATE DATABASE eshop;
```

### 4. Application Key
Generate the Laravel application key (used as the HMAC signature key for the JWT tokens):
```bash
php artisan key:generate
```

### 5. Run Database Migrations
Run the database migrations to create the tables (`users`, `orders`, `order_items`, `payments`):
```bash
php artisan migrate
```

### 6. Serve the Application
Start the local development server:
```bash
php artisan serve
```
By default, the API will be available at `http://127.0.0.1:8000`.

### 7. Stripe Payment Gateway Setup
The `credit_card` gateway supports two modes depending on your `.env` configuration:
- **Simulation Mode (Default Fallback)**: If `STRIPE_SECRET` is not set or commented out in your `.env` file, the gateway runs offline simulations.
  - Credit card numbers ending in `5000` simulate payment failure (declined).
  - All other credit card numbers simulate successful payments.
- **Real Stripe Sandbox Mode**: If `STRIPE_SECRET` is set in your `.env` file (e.g. `STRIPE_SECRET="sk_test_..."`), the API makes real test charges via Stripe.
  - *Note*: Sending raw credit card numbers directly to the API in test mode will trigger a Stripe security restriction error. To test successfully, pass test tokens (like `tok_visa` or `tok_mastercard`) in the `card_number` request field.


---

## Running Tests

We have written comprehensive unit and feature tests covering custom JWT logic, gateway strategies, order validations, and payment simulations.

Run all tests using:
```bash
php artisan test
```

---

## API Endpoints & Usage

### 1. Authentication (JWT)
- **POST `/api/register`**: Register a new user. Returns user details and a JWT token.
- **POST `/api/login`**: Authenticate and retrieve a JWT token.
- **GET `/api/me`** *(Protected)*: Get details of the currently authenticated user.

### 2. Order Management
- **GET `/api/orders`** *(Protected)*: List paginated orders for the authenticated user.
  - Query parameters:
    - `status`: Filter by `pending`, `confirmed`, or `cancelled`.
    - `page`: Page number.
- **POST `/api/orders`** *(Protected)*: Create a new order. Accepts customer details and line items, calculating the total price automatically.
- **GET `/api/orders/{id}`** *(Protected)*: View order details with nested purchased items.
- **PUT `/api/orders/{id}`** *(Protected)*: Update order details (name, email, status) or replace items (recalculates total amount).
- **DELETE `/api/orders/{id}`** *(Protected)*: Delete an order. **Business Rule: Blocked if the order has any associated payments.**

### 3. Payment Processing
- **POST `/api/payments`** *(Protected)*: Simulate payment processing.
  - **Business Rule: Payments can only be processed for orders in the `confirmed` status.**
  - Request fields:
    - `order_id`: The ID of the confirmed order.
    - `payment_method`: `credit_card`.
    - `card_number` *(Required for credit_card)*: Mock card number. Ending in `5000` simulates failure; others succeed.
- **GET `/api/payments`** *(Protected)*: List all payments processed.
- **GET `/api/orders/{id}/payments`** *(Protected)*: View all payments associated with a specific order.

---

## Postman Collection

A Postman collection is exported in the root directory: `postman_collection.json`. 
To use it:
1. Import `postman_collection.json` into Postman.
2. The collection includes pre-configured folders and requests.
3. The **Login** request includes a test script that automatically saves the returned JWT token to a collection-level variable `{{auth_token}}`, which is inherited by all secure endpoints.
4. Set the `{{base_url}}` variable to `http://127.0.0.1:8000` (default) or your active local server URL.

---

## Payment Gateway Extensibility (Strategy Pattern)

Adding a new payment gateway takes minimal effort and adheres to the open-closed principle.

### Architecture Overview

1. **`App\Contracts\PaymentGatewayInterface`**: Defines the contract (`process` and `getName`) that all payment gateways must implement.
2. **`App\Services\Payments\PaymentResult`**: A DTO wrapping success state, simulated transaction ID, status message, and custom gateway responses.
3. **`App\Services\Payments\PaymentGatewayManager`**: A strategy registry resolved as a singleton container that routes calls dynamically to correct adapters.
4. **`App\Providers\PaymentServiceProvider`**: Registers the manager class and registers default gateway strategies.

### How to Add a New Payment Gateway (e.g., Stripe, Instapay)

#### Step 1: Create a Gateway Class
Create a class implementing `App\Contracts\PaymentGatewayInterface` inside the `app/Services/Payments/Gateways/` directory.

```php
<?php

namespace App\Services\Payments\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Payments\PaymentResult;

class InstapayGateway implements PaymentGatewayInterface
{
    protected string $apiKey;

    public function __construct(string $apiKey)
    {
        $this->apiKey = $apiKey;
    }

    public function process(float $amount, array $details): PaymentResult
    {
        // Add your payment gateway specific API calls / simulation logic here.
        $transactionId = 'insta_' . bin2hex(random_bytes(8));

        // Simulate logic
        $success = ($details['account_number'] !== 'fail_account');

        return new PaymentResult(
            success: $success,
            transactionId: $transactionId,
            status: $success ? 'successful' : 'failed',
            responsePayload: [
                'gateway' => 'instapay',
                'captured_amount' => $amount
            ]
        );
    }

    public function getName(): string
    {
        return 'instapay';
    }
}
```

#### Step 2: Register in PaymentServiceProvider
Open `app/Providers/PaymentServiceProvider.php` and register the new gateway with the manager in the `boot()` method:

```php
$manager->registerGateway('instapay', new InstapayGateway(
    config('services.instapay.api_key') ?: env('INSTAPAY_API_KEY')
));
```

#### Step 3: Add to Request Validation (Optional)
Update validation rules in `App\Http\Requests\ProcessPaymentRequest` to permit the new method:
```php
'payment_method' => ['required', 'string', 'in:credit_card,instapay'],
'account_number' => ['required_if:payment_method,instapay', 'string'],
```

That's it! The system will dynamically resolve, validate, and execute payment processing using your new gateway without changing any core controller or order logic.
