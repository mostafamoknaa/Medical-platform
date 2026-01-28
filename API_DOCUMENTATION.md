# Mobile Application API Documentation

**Base URL:** `https://your-domain.com/api`  
**Authentication:** Bearer Token (Sanctum)  
**Date Format:** `YYYY-MM-DD`  
**Time Format:** `HH:MM` (24-hour)

---

## 1. Authentication & Profile

### Login
Authenticate a user or provider.

**Endpoint:** `POST /login`
**Auth:** None

**Request:**
```json
{
  "phone": "0501234567", // Required
  "password": "password123" // Required
}
```

**Response (200 OK):**
```json
{
  "access_token": "1|abcdef...",
  "token_type": "Bearer",
  "user": {
    "id": 1,
    "name": "John Doe",
    "role": "user", // 'user' or 'provider'
    "provider": { ... } // If role is provider
  }
}
```

### Register (User)
Register a new regular user.

**Endpoint:** `POST /register`
**Auth:** None

**Request:**
```json
{
  "name": "John Doe", // Required
  "phone": "0501234567", // Required, Unique
  "password": "password123", // Required, Confirmed
  "password_confirmation": "password123", // Required
  "gender": "male", // Optional: male, female, other
  "birth_date": "1990-01-01", // Optional
  "identity_number": "1234567890", // Optional
  "address": "Riyadh, Saudi Arabia", // Optional
  "latitude": 24.7136, // Optional
  "longitude": 46.6753 // Optional
}
```

**Response (201 Created):**
```json
{
  "message": "User registered successfully",
  "user": { ... }
}
```

### Register (Provider)
Register a new service provider.

**Endpoint:** `POST /register-provider`
**Auth:** None
**Body Type:** `multipart/form-data`

**Request:**
| Field | Type | Required | Description |
|-------|------|----------|-------------|
| `name` | string | Yes | Provider Name |
| `phone` | string | Yes | Unique Phone |
| `password` | string | Yes | Password |
| `password_confirmation` | string | Yes | Confirm Password |
| `provider_type` | string | Yes | `individual` or `center` |
| `department_id` | integer | Yes | ID from departments list |
| `specialty_id` | integer | Yes | ID from specialties list |
| `license_number` | string | Yes | Professional license no. |
| `id_document` | file | Yes | PDF/JPG/PNG (Max 2MB) |
| `license_document` | file | Yes | PDF/JPG/PNG (Max 2MB) |
| `insurance_document` | file | No | PDF/JPG/PNG (Max 2MB) |

**Response (201 Created):**
```json
{
  "message": "Provider registered successfully. Verification pending.",
  "user": { ... }
}
```

### Get User Profile
Get current logged-in user details.

**Endpoint:** `GET /user`
**Auth:** Bearer Token

**Response (200 OK):**
```json
{
  "id": 1,
  "name": "John Doe",
  "phone": "0501234567",
  "provider": null, // or object if provider
  "family_members": []
}
```

### Logout
Invalidate current session.

**Endpoint:** `POST /logout`
**Auth:** Bearer Token

**Response (200 OK):**
```json
{ "message": "Logged out" }
```

---

## 2. OTP System

### Send OTP
Send a verification code to a phone number.

**Endpoint:** `POST /auth/send-otp`
**Auth:** None

**Request:**
```json
{ "phone": "0501234567" }
```

**Response (200 OK):**
```json
{
  "success": true,
  "message": "OTP sent successfully",
  "expires_in": 300
}
```

### Verify OTP
Verify code (Login/Register flow or Phone Confirmation).

**Endpoint:** `POST /auth/verify-otp`
**Auth:** None

**Request:**
```json
{
  "phone": "0501234567",
  "otp_code": "123456"
}
```

**Response (200 OK):**
```json
{
  "success": true,
  "token": "..." // Authentication token
}
```

### Resend OTP
**Endpoint:** `POST /auth/resend-otp`
**Body:** `{ "phone": "..." }`

---

## 3. Documents (User & Provider)

### Upload User Document
**Endpoint:** `POST /users/documents`
**Auth:** Bearer Token
**Type:** `multipart/form-data`

**Request:**
- `file`: (File, Required)
- `document_type`: (String, Required) `identity`, `insurance`, `medical_report`, `prescription`, `other`

**Response (201 Created):**
```json
{
  "success": true,
  "document": { "id": 1, "file_url": "..." }
}
```

### Get User Documents
**Endpoint:** `GET /users/documents`
**Auth:** Bearer Token

### Upload Provider Document
**Endpoint:** `POST /provider/documents`
**Auth:** Bearer Token (Provider)
**Type:** `multipart/form-data`

**Request:**
- `file`: (File, Required)
- `document_type`: (String, Required) `license`, `certificate`, `identity`, `commercial_register`, `other`

---

## 4. Services & Lookups

### Get Departments
**Endpoint:** `GET /departments`
**Auth:** Bearer Token

**Response:**
```json
[
  { "id": 1, "name_ar": "...", "name_en": "Dentistry", "image": "..." }
]
```

### Get Specialties
**Endpoint:** `GET /specialties`
**Auth:** Bearer Token

**Query Parameters:**
- `department_id` (Optional): Filter by department

### Get Services
**Endpoint:** `GET /services`
**Auth:** Bearer Token

**Query Parameters:**
- `specialty_id` (Optional)

---

## 5. Schedules (Providers)

### Get Schedules
**Endpoint:** `GET /schedules`
**Auth:** Bearer Token
**Roles:**
- **Provider:** Gets their own schedule.
- **Admin:** Gets all providers list (paginated).

### Add Schedule Slot
**Endpoint:** `POST /schedules`
**Auth:** Bearer Token (Provider)

**Request:**
```json
{
  "day": "monday", // monday, tuesday, etc.
  "start_time": "09:00",
  "end_time": "17:00"
}
```

### Delete Schedule
**Endpoint:** `DELETE /schedules/{id}`
**Auth:** Bearer Token (Provider)

---

## 6. Orders (Bookings)

### Create Order
**Endpoint:** `POST /orders`
**Auth:** Bearer Token (User)

**Request:**
```json
{
  "service_id": 1, // Required
  "family_member_id": 2, // Optional (if for family member)
  "scheduled_at": "2024-03-25 10:00:00", // Required
  "address": "Home Address", // Required
  "latitude": 24.123, // Optional
  "longitude": 46.123, // Optional
  "payment_method": "cash", // cash, wallet, insurance, epayment
  "notes": "Please come quickly" // Optional
}
```

### Get My Orders
**Endpoint:** `GET /orders`
**Auth:** Bearer Token
**Roles:**
- **User:** Returns user's order history.
- **Provider:** Returns orders assigned to provider.

### Update Order Status
**Endpoint:** `POST /orders/{id}/status`
**Auth:** Bearer Token (Provider/Admin)

**Request:**
```json
{
  "status": "on_the_way" // pending, accepted, on_the_way, arrived, completed, cancelled
}
```
*Note: A provider can accept a 'pending' order by setting status to 'accepted' if they are verified and no provider is assigned yet.*

---

## 7. Support

### Create Ticket
**Endpoint:** `POST /support/tickets`
**Auth:** Bearer Token

**Request:**
```json
{
  "subject": "App Issue",
  "message": "I cannot login...",
  "priority": "high" // low, medium, high
}
```

### Get Tickets
**Endpoint:** `GET /my-support-tickets`  
or (Admin) `GET /admin/support/tickets`
**Auth:** Bearer Token

### Reply to Ticket
**Endpoint:** `POST /admin/support/tickets/{id}/reply`
**Auth:** Bearer Token

**Request:**
```json
{ "message": "We fixed it." }
```
