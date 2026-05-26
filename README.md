# Consumer Intelligence Platform - Backend API

A multi-brand D2C (Direct-to-Consumer) platform backend that creates a unified consumer intelligence system for multiple brands. Instead of maintaining isolated customer records per brand, this platform enables a single unified consumer profile across brands.

## Overview

This backend implements a comprehensive consumer intelligence system with:
- **Unified Consumer Profiles**: Single identity across multiple brands
- **Behavioral Event Tracking**: Timestamped user events (purchases, engagement, content interaction)
- **Consumer Segmentation Engine**: Rule-based and extensible segmentation system
- **Spending Propensity Scoring**: AI-driven purchase likelihood prediction with explainable rationale

## Technology Stack

- **Framework**: Laravel 12.0
- **Database**: MySQL 8.0
- **Language**: PHP 8.2+
- **Additional Tools**: Composer, Artisan CLI

## Project Structure


database/
  migrations/          // Database schema definitions
  seeders/             // Data seeding for development
app/
  Models/             // Eloquent ORM models
  Http/
    Controllers/      // API controllers
  Services/            // Business logic services
routes/
  api.php              // For API route definitions


## Installation & Setup

### Prerequisites
- PHP 8.2 or higher
- MySQL 8.0+
- Composer


### Step 1: Clone and Install Dependencies


cd /your/project/path
composer install


### Step 2: Environment Configuration

The `.env` file is already configured with:

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=armworldwide_db
DB_USERNAME=rcv
DB_PASSWORD=info@0011


Verify your database credentials match these values.

### Step 3: Generate Application Key


php artisan key:generate


### Step 4: Run Migrations

This creates all database tables with their schema:


php artisan migrate


**Tables Created:**
- `users` - Extended with consumer profile data
- `brands` - Brand information and metadata
- `brand_user` - User-brand associations with interaction stats
- `user_events` - Timestamped behavioral events
- `segments` - Segment definitions with rules
- `user_segments` - User segment memberships
- `propensity_scores` - Spending propensity scores

### Step 5: Seed Database with Dummy Data

Populates the database with realistic test data:


php artisan db:seed


**Seeded Data Includes:**
- 6 realistic brands with different target demographics
- 10 diverse user profiles with varied purchase behaviors
- 500+ behavioral events (purchases, clicks, views, etc.)
- 7 pre-configured consumer segments

### Step 6: Start the Development Server


php artisan serve


Server runs at: `http://localhost:8000`

## API Architecture

### Base URL

http://localhost:8000/api


### Authentication
Currently, the API is open (no authentication). In production, we will implement:
- JWT or Sanctum Token authentication
- OAuth 2.0 for third-party integrations

### Response Format

All endpoints return JSON responses:

**Success Response (200):**
```json
{
  "success": true,
  "message": "Operation successful",
  "data": { ... }
}
```

**Error Response (4xx/5xx):**
```json
{
  "success": false,
  "message": "Error description",
  "errors": { ... }
}
```

---

## Core Features & API Endpoints

### 1. User Management

#### Create User
```
POST /api/users
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "securepassword",
  "phone": "+1-555-1234",
  "country": "USA",
  "city": "New York",
  "state": "NY",
  "postal_code": "10001",
  "acquisition_source": "paid_ads",
  "preferences": {
    "notifications": true,
    "email_marketing": true,
    "sms_updates": false
  }
}
```

**Response:** User object with ID, timestamps

#### Get All Users
```
GET /api/users?per_page=20&lifecycle_stage=customer
```

**Query Parameters:**
- `per_page`: Results per page (default: 15)
- `lifecycle_stage`: Filter by stage (prospect, customer, loyal, dormant)

#### Get User Profile (Complete)
```
GET /api/users/{user_id}
```

**Returns:**
- User profile data
- Brand associations
- Active segments with scores
- Propensity scores per brand
- Recent events

#### Update User Profile
```
PUT /api/users/{user_id}
Content-Type: application/json

{
  "name": "Updated Name",
  "city": "Los Angeles",
  "lifecycle_stage": "loyal",
  "preferences": { ... }
}
```

#### Register User with Brand
```
POST /api/users/{user_id}/register-with-brand
Content-Type: application/json

{
  "brand_id": 1
}
```

#### Get User's Brands
```
GET /api/users/{user_id}/brands
```

#### Get User's Segments
```
GET /api/users/{user_id}/segments?per_page=10
```

#### Get User's Events
```
GET /api/users/{user_id}/events?per_page=50&event_type=purchase
```

#### Search Users
```
GET /api/users/search?q=john
```

---

### 2. Brand Management

#### Create Brand
```
POST /api/brands
Content-Type: application/json

{
  "name": "Premium Fashion Co",
  "slug": "premium-fashion",
  "description": "Luxury fashion brand for high-end customers",
  "brand_type": "luxury",
  "target_demographic": "25-45, high income",
  "website": "https://premiumfashion.com"
}
```

#### Get All Brands
```
GET /api/brands?per_page=15&is_active=true
```

#### Get Brand Details with Stats
```
GET /api/brands/{brand_id}
```

#### Get Brand Users
```
GET /api/brands/{brand_id}/users?per_page=20
```

#### Get High-Value Users for Brand
```
GET /api/brands/{brand_id}/high-value-users?limit=20&min_spend=1000
```

#### Get Propensity Distribution
```
GET /api/brands/{brand_id}/propensity-distribution
```

---

### 3. Consumer Segmentation Engine

#### Get All Segments
```
GET /api/segmentation?per_page=15&is_active=true
```

#### Get Segment Details with Members
```
GET /api/segmentation/{segment_id}?per_page=20
```

#### Evaluate User Segments
```
POST /api/segmentation/evaluate-user
Content-Type: application/json

{
  "user_id": 5
}
```

#### Get Segment Members
```
GET /api/segmentation/{segment_id}/users?per_page=20
```

#### Get Segment Statistics
```
GET /api/segmentation/{segment_id}/stats
```

#### Manually Add User to Segment
```
POST /api/segmentation/add-user
Content-Type: application/json

{
  "user_id": 5,
  "segment_id": 2,
  "reason": "Manual assignment for campaign"
}
```

#### Remove User from Segment
```
POST /api/segmentation/remove-user
Content-Type: application/json

{
  "user_id": 5,
  "segment_id": 2
}
```

#### Re-evaluate All Users
```
POST /api/segmentation/re-evaluate-all
```

### Segmentation Rules

**Seven Pre-Configured Segments:**

| Segment | Type | Rule |
|---------|------|------|
| High Value User | Value-based | Lifetime value ≥ $5,000 |
| Cross-Brand User | Brand-based | Active with 2+ brands (≥5 interactions each) |
| Dormant User | Lifecycle | No activity for 90+ days |
| Lifecycle Transition Candidate | Engagement | High engagement, low purchases, inactive 60+ days |
| Recent Active User | Engagement | Active within 7 days |
| High Engagement User | Engagement | 50+ interactions |
| Frequent Purchaser | Value-based | 10+ purchases |

---

### 4. Spending Propensity Scoring

#### Calculate Propensity Score
```
POST /api/propensity-scores/calculate
Content-Type: application/json

{
  "user_id": 5,
  "brand_id": 2
}
```

#### Get Score for User-Brand
```
GET /api/propensity-scores/user/{user_id}/brand/{brand_id}
```

#### Get All Scores for User
```
GET /api/propensity-scores/user/{user_id}?per_page=10&min_score=50
```

#### Get All Scores for Brand
```
GET /api/propensity-scores/brand/{brand_id}?per_page=15&tier=high
```

#### Get High Propensity Users
```
GET /api/propensity-scores/brand/{brand_id}/high-propensity?limit=50
```

#### Get Propensity Distribution
```
GET /api/propensity-scores/brand/{brand_id}/distribution
```

#### Get Brand Propensity Analytics
```
GET /api/propensity-scores/brand/{brand_id}/analytics
```

#### Recalculate Score
```
POST /api/propensity-scores/recalculate
Content-Type: application/json

{
  "user_id": 5,
  "brand_id": 2
}
```

#### Recalculate All Brand Scores
```
POST /api/propensity-scores/recalculate-brand
Content-Type: application/json

{
  "brand_id": 2
}
```

### Propensity Score Algorithm

**Score Components (0-100):**

1. **Recency Score** (Weight: 40%)
   - Based on time since last purchase
   - Recent: 90-100, Medium: 40-70, Old: 10-40

2. **Frequency Score** (Weight: 35%)
   - Based on purchase count
   - More purchases = higher score

3. **Engagement Score** (Weight: 25%)
   - Based on interaction events
   - Recent engagement = higher score

---

### 5. User Events / Behavioral Data

#### Record Event
```
POST /api/events/record
Content-Type: application/json

{
  "user_id": 5,
  "brand_id": 2,
  "event_type": "purchase",
  "value": 129.99,
  "product_id": "PROD-12345",
  "product_name": "Premium Sneakers",
  "metadata": {
    "coupon_applied": "SAVE20"
  }
}
```

**Event Types:** purchase, app_opened, content_viewed, wish_list_added, review_submitted, cart_abandoned, product_clicked, share_product

#### Get All Events
```
GET /api/events?per_page=50&user_id=5&event_type=purchase
```

#### Get User-Brand Events
```
GET /api/events/user/{user_id}/brand/{brand_id}?limit=50
```

#### Get Event Statistics
```
GET /api/events/stats?days=30&user_id=5
```

#### Get Purchase Events
```
GET /api/events/purchases?per_page=50
```

#### Get Engagement Events
```
GET /api/events/engagements?per_page=50
```

---

## Database Schema

### users Table
- id, name, email (UNIQUE), phone, country, city, state, postal_code
- acquisition_source, lifecycle_stage, lifetime_value
- last_active_at, last_purchase_at, preferences (JSON), is_active

### brands Table
- id, name (UNIQUE), slug (UNIQUE), description, brand_type
- target_demographic, logo_url, website, is_active

### brand_user Pivot Table
- user_id (FK), brand_id (FK), total_spend, total_purchases, total_interactions
- first_interaction_at, last_interaction_at, registered_at
- UNIQUE(user_id, brand_id)

### user_events Table
- id, user_id (FK), brand_id (FK), event_type, event_category
- value, product_id, product_name, metadata (JSON), event_timestamp
- INDEXES: user_id, brand_id, event_type, event_timestamp

### segments Table
- id, name (UNIQUE), slug (UNIQUE), description, segment_type
- rules (JSON), priority, is_active

### user_segments Pivot Table
- user_id (FK), segment_id (FK), score, reason
- qualified_at, last_verified_at, expired_at
- UNIQUE(user_id, segment_id)

### propensity_scores Table
- id, user_id (FK), brand_id (FK)
- overall_score, recency_score, frequency_score, engagement_score
- explanation, signal_breakdown (JSON)
- calculated_at, expires_at
- UNIQUE(user_id, brand_id)

---

## Sample Usage

### Create User and Register with Brand

```bash
# Create user
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Alice Johnson",
    "email": "alice@example.com",
    "password": "securepass123"
  }'

# Register with brand
curl -X POST http://localhost:8000/api/users/11/register-with-brand \
  -H "Content-Type: application/json" \
  -d '{"brand_id": 1}'
```

### Record Events and Calculate Score

```bash
# Record purchase
curl -X POST http://localhost:8000/api/events/record \
  -H "Content-Type: application/json" \
  -d '{
    "user_id": 5,
    "brand_id": 2,
    "event_type": "purchase",
    "value": 99.99
  }'

# Calculate propensity score
curl -X POST http://localhost:8000/api/propensity-scores/calculate \
  -H "Content-Type: application/json" \
  -d '{"user_id": 5, "brand_id": 2}'
```

---

## Key Features

 Unified multi-brand consumer profiles
 7 pre-configured consumer segments
 Rule-based segmentation engine (extensible)
 Spending propensity scoring (0-100 scale)
 Behavioral event tracking with 8+ event types
 Comprehensive REST API with 30+ endpoints
 Pagination and filtering throughout
 Seed data with 10 diverse users, 6 brands, 500+ events
 Proper database relationships and constraints
 Service layer architecture for scalability

---

## Code Quality

- Clean Architecture with Service Layer pattern
- RESTful API design with standard HTTP methods
- Proper error handling and validation
- Eloquent ORM with eager loading
- Database indexes for performance
- JSON responses with consistent structure

---

## Future Enhancements

- JWT/OAuth authentication
- Real-time notifications
- Advanced analytics dashboard
- Machine learning predictions
- Multi-tenancy support
- Webhook integrations
- Rate limiting and caching
- Audit logging

---

## Support

For issues or questions about this Consumer Intelligence Platform, contact the development team.

## Quick Reference

```
Users:  POST /api/users, GET /api/users, GET /api/users/{id}, PUT /api/users/{id}
Brands: POST /api/brands, GET /api/brands, GET /api/brands/{id}
Events: POST /api/events/record, GET /api/events
Segments: GET /api/segmentation, POST /api/segmentation/evaluate-user
Scores: POST /api/propensity-scores/calculate, GET /api/propensity-scores/user/{uid}
```
