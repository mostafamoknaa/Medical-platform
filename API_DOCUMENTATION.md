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
  "longitude": 46.6753, // Optional
  "identity_expiry_date": "2030-01-01", // Optional (New)
  "insurance_company": "Bupa", // Optional (New)
  "insurance_policy_number": "POL123456", // Optional (New)
  "medical_history_notes": "Allergic to Penicillin" // Optional (New)
}
```

**Response (201 Created):**
```json
{
  "message": "User registered successfully",
  "user": { ... }
}
```

### Update Profile
Update current user details.

**Endpoint:** `PUT /user/profile`
**Auth:** Bearer Token

**Request:**
Fields same as Register (User).

**Response (200 OK):**
```json
{
  "message": "Profile updated successfully",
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

---

## 2. Family Members

### List Family Members
**Endpoint:** `GET /family-members`
**Auth:** Bearer Token

**Response (200 OK):**
```json
[
  {
    "id": 1,
    "name": "Jane Doe",
    "relationship": "wife",
    "birth_date": "1992-05-15",
    "gender": "female",
    "medical_history": "..."
  }
]
```

### Add Family Member
**Endpoint:** `POST /family-members`
**Auth:** Bearer Token

**Request:**
```json
{
  "name": "Jane Doe", // Required
  "phone": "0501234567", // Optional (New)
  "relationship": "wife", // Required
  "birth_date": "1992-05-15", // Required (YYYY-MM-DD)
  "gender": "female", // Required (male, female, other)
  "medical_history": "None" // Optional
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "family_member": { ... }
}
```

### Update Family Member
**Endpoint:** `PUT /family-members/{id}`
**Auth:** Bearer Token

**Request:** Same as Add Family Member.

**Response (200 OK):**
```json
{
  "success": true,
  "family_member": { ... }
}
```

### Delete Family Member
**Endpoint:** `DELETE /family-members/{id}`
**Auth:** Bearer Token

**Response (200 OK):**
```json
{ "success": true, "message": "Deleted successfully" }
```

---

## 3. Wallet

### Get Balance
**Endpoint:** `GET /wallet/balance`
**Auth:** Bearer Token

**Response (200 OK):**
```json
{
  "balance": 150.50,
  "currency": "SAR"
}
```

### Get Transactions
**Endpoint:** `GET /wallet/transactions`
**Auth:** Bearer Token

**Response (200 OK):**
```json
[
  {
    "id": 1,
    "amount": 100.00,
    "type": "deposit", // deposit, withdrawal, payment, refund
    "description": "Top up",
    "status": "completed",
    "created_at": "2024-03-20 14:00:00"
  }
]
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

## 4. Provider Financials

### Get Financial Stats
**Endpoint:** `GET /provider/wallet/stats`
**Auth:** Bearer Token (Provider)

**Response:**
```json
{
  "total_income": 5000.0,
  "app_share": 500.0,
  "taxes": 750.0,
  "net_profit": 3750.0,
  "currency": "SAR"
}
```

### Get Payout History
**Endpoint:** `GET /provider/payouts`
**Auth:** Bearer Token (Provider)

**Response:** Paginated list of payout requests.

---

## 5. Settings & App Info (New)

### Get App Settings
**Endpoint:** `GET /settings`
**Auth:** Bearer Token (or None if public)

**Response:**
```json
{
  "settings": {
    "support_whatsapp": "0501234567",
    "support_phone": "920000000",
    "support_email": "support@esnad.com"
  },
  "support_whatsapp": "0501234567",
  "support_phone": "920000000"
}
```

---

## 6. OTP System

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

## 7. Coupons (Public)

### Validate Coupon
**Endpoint:** `POST /coupons/validate`
**Auth:** Bearer Token

**Request:**
```json
{
  "code": "SAVE20",
  "amount": 150.0
}
```

**Response:**
```json
{
  "valid": true,
  "discount": 30.0,
  "final_amount": 120.0
}
```

---

## 8. Documents (User & Provider)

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

## 9. Services & Lookups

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

### Get Services (Enhanced)
**Endpoint:** `GET /services`
**Auth:** Bearer Token

**Query Parameters:**
- `specialty_id` (Optional)

**Response:**
```json
[
  {
    "id": 1,
    "name_ar": "استشارة",
    "name_en": "Consultation",
    "service_type_ar": "استشارة فورية",
    "service_type_en": "Instant Consultation",
    "base_price": 100.0,
    "duration": "30 min"
  }
]
```

---

## 10. Schedules (Providers)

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

## 11. Provider Operations (New)

### Get Provider Dashboard
**Endpoint:** `GET /provider/dashboard`
**Auth:** Bearer Token (Provider)

**Response:** Returns activity summary (orders count, wallet, rating).

### Update Real-time Location
**Endpoint:** `POST /provider/location`
**Auth:** Bearer Token (Provider)

**Request:**
```json
{
  "latitude": 24.1234,
  "longitude": 46.1234
}
```

---

## 12. Orders (Bookings) (Enhanced)

### Create Order (5-Step Flow)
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
  "payment_method": "epayment", // cash, wallet, insurance, epayment, apple_pay, bank_transfer
  "notes": "Please come quickly", // Optional
  "requested_supplies": ["bandage", "alcohol"], // Optional
  "attachments": [file1, file2] // Optional (Files, multipart) - Patient Uploads
}
```

### Get My Appointments (Filtering)
**Endpoint:** `GET /orders`
**Auth:** Bearer Token
**Query Parameters:**
- `status`: `active` (Pending/Accepted/OnWay/Arrived) or `completed` or `cancelled`.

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

### Complete Order (Provider)
**Endpoint:** `POST /orders/{id}/complete`
**Auth:** Bearer Token (Provider)
**Body Type:** `multipart/form-data` (if reports attached)

**Request:**
- `medical_notes`: (String, Required)
- `prescriptions`: (Array of objects, Optional) `[{"medicine":"X", "dosage":"Y"}]`
- `digital_signature`: (String, Required) Base64
- `reports[0][file]`: (File) Medical Report / Lab Result
- `reports[0][type]`: (String) `medical_report`, `lab_result`, `x_ray`
- `reports[0][name]`: (String) "Blood Analysis"

**Response:**
```json
{
  "message": "Order completed successfully",
  "order": { ... }
}
```

### Get Order Invoice
**Endpoint:** `GET /orders/{id}/invoice`
**Auth:** Bearer Token

**Response:**
```json
{
  "invoice_id": "INV-000001",
  "total_amount": 150.00,
  "status": "paid",
  "date": "2024-03-25"
}
```

---

## 13. Medical Records (New)

### Get Medical Reports
Fetch X-Rays, Lab Results, and Medical Reports.

**Endpoint:** `GET /medical-records/reports`
**Auth:** Bearer Token (User)

**Response:**
```json
[
  {
    "id": 1,
    "title": "Blood Analysis",
    "type": "lab_result",
    "doctor_name": "Dr. Ahmed",
    "date": "2025-12-10",
    "file_url": "http://...",
    "file_size": "1.8 MB"
  }
]
```

### Get Prescriptions
Fetch prescriptions from completed orders.

**Endpoint:** `GET /medical-records/prescriptions`
**Auth:** Bearer Token (User)

**Response:**
```json
[
  {
    "id": "105-unique",
    "medicine_name": "Panadol 500mg",
    "doctor_name": "Dr. Ahmed",
    "dosage": "Every 6 hours",
    "duration": "5 days",
    "date": "2025-12-18"
  }
]
```

---

## 14. Consultations (Remote)

### Get Consultations
**Endpoint:** `GET /consultations`
**Auth:** Bearer Token

**Response:**
```json
[
  {
    "id": 1,
    "type": "video",
    "status": "pending",
    "scheduled_at": "...",
    "zoom_join_url": "..." // If applicable
  }
]
```

### Create Consultation
**Endpoint:** `POST /consultations`
**Auth:** Bearer Token (User)

**Request:**
```json
{
  "provider_id": 1,
  "type": "video", // text, voice, video
  "scheduled_at": "2024-03-25 10:00:00"
}
```

**Response (201 Created):**
```json
{
  "success": true,
  "consultation": {
    "id": 1,
    "zoom_join_url": "https://zoom.us/j/..."
  }
}
```

---

## 15. Ratings & Reviews

### Get Provider Reviews
**Endpoint:** `GET /providers/{id}/reviews`
**Auth:** Bearer Token

**Response:**
```json
{
  "average_rating": 4.5,
  "total_reviews": 10,
  "reviews": [ ... ]
}
```

### Submit Review
**Endpoint:** `POST /reviews`
**Auth:** Bearer Token (User)

**Request:**
```json
{
  "provider_id": 1,
  "order_id": 1, // Optional but recommended
  "rating": 5, // 1 to 5
  "comment": "Excellent service!"
}
```

---

## 16. Notifications (FCM & Database)

### Get Notifications
**Endpoint:** `GET /notifications`
**Auth:** Bearer Token

### Mark as Read
**Endpoint:** `POST /notifications/{id}/read`
**Auth:** Bearer Token

### Mark All as Read
**Endpoint:** `POST /notifications/read-all`
**Auth:** Bearer Token

---

## 17. Support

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
