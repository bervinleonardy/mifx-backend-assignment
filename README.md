# Take Home Test – Backend Engineer (Laravel)

## Introduction

You are working on a trade application built with Laravel.
This project already includes several API endpoints and functional tests.

Your task is to complete the missing implementations so that all existing tests pass successfully.

You are not required to add new features beyond what is explicitly described in this document or covered by the tests.
Focus on correct business logic, clean code, and full test compliance.

---

## Project Setup

Run the following commands to set up the project environment:

```
composer install
cp .env.example .env
php artisan db:init

```
The project uses SQLite for testing.
No additional environment configuration is required.

---

## Running Tests

Run all tests using the following command:
```
php artisan test
```
All tests must pass before submission.

---

## General Requirements

- Database migration files are already provided.
- Some parts of the codebase are intentionally left incomplete, including:
  - Many-to-many relationship models
  - API Resources
  - Request Validation
  - Helper or Utility classes

You are free to apply any design or architectural pattern. As long as the implementation is clean, readable, follows Laravel best practices, and all tests pass, any approach is acceptable.

---

## TODO

### 1. CRUD API

Implement full CRUD (Create, Read, Update, Delete) functionality for the following entities:

- Account
- Symbol
- ChunkSetting
- Trade

Each entity must support:
- Create
- List (with pagination)
- Detail
- Update
- Delete

---

### 2. API Resource and Request Validation

- Implement API Resources to standardize API responses
- Implement Request Validation for all incoming requests
- Validation rules must match what is expected by the tests

---

### 3. Pagination

Support the following query parameters for list endpoints:

- page       : Page number
- per_page  : Number of items per page
- sortBy    : Column name used for sorting
- sortDir   : Sort direction (asc or desc)
- search    : Search keyword

---

### 4. Rounding Helper

Implement a rounding helper with the following rules:

```
- thousands : Round to the nearest multiple of 1000
- hundreds  : Round to the nearest multiple of 100
- twenty    : Round to the nearest multiple of 20
- ten       : Round to the nearest multiple of 10
- unit      : No rounding applied
Special rule for twenty:
- value mod 20 > 11  -> round up
- value mod 20 <= 10 -> round down
```

---

### 5. Quotes Helper

Implement a helper to retrieve market prices from the following API endpoint:

```
GET https://stooq.com/q/l/?s={symbol_name}&e=json

```
Sample response:

```
{
  "symbols": [
    {
      "symbol": "EURUSD",
      "date": 20251217,
      "time": "123740",
      "open": 1.17491,
      "high": 1.17525,
      "low": 1.17037,
      "close": 1.1712
    }
  ]
}

```
---

## Trade Calculation

Endpoint:

POST /api/v1/trade

---

### Order Direction Rules

- lot > 0  -> BUY
- lot < 0  -> SELL

---

### Price Determination

- BUY  -> use open price
- SELL -> use close price

Price must be retrieved using the Quotes Helper.

---

### Volume Calculation
The value is calculated using the following formula:

```
volume = lot * contract_size / price
volume in currency = volume * price

```

The order must be rejected if:
```
volume in currency > balance

```
---

### Volume Rounding

After calculating the volume, apply rounding using the Rounding Helper to obtain the final volume.

---

## Chunk and Queue Job Processing

### Chunk Logic

- If rounded_volume <= chunk_volume -> save the trade directly
- If rounded_volume > chunk_volume:
  - Split the volume into multiple chunks
  - Save each chunk into the trade_chunks table

---

### Dispatch Delayed Queue Jobs

After all trade_chunks are saved successfully:

- Dispatch one queue job per chunk
- Each job must have a delay
- The delay value is accumulative based on the configured delay per chunk

Delay behavior example:

Assume:
- Configured delay per chunk = 5 seconds
- Total chunks = 3

Jobs must be dispatched as:
- Chunk 1 -> delay 5 seconds
- Chunk 2 -> delay 10 seconds
- Chunk 3 -> delay 15 seconds

When a job is executed successfully:
- Update is_queued = 1 for the related chunk

---

## Hints

- SQLite is used as the database
- Do not modify any test files
- Follow all // TODO comments in the codebase
- All tests must pass before submission
