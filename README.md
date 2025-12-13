# User Management REST API (JWT Authentication)

## Overview
This REST API provides **User Management** functionality built in **Core PHP** with **JWT-based authentication**. The API supports user registration, retrieval, update, and deletion.

Security is enforced using **JSON Web Tokens (JWT)**, and **Update/Delete operations are restricted to Admin and Super Admin roles only**.

---

## Technology Stack
- PHP 8+
- MySQL (mysqli)
- Firebase PHP-JWT
- Composer
- JSON-based REST APIs

---

## Authentication
This API uses **Bearer Token authentication**.

### Header Format
```
Authorization: Bearer <JWT_TOKEN>
```

### Roles
| Role ID | Role Name |
|-------|-----------|
| 1 | Super Admin |
| 2 | Admin |
| 3 | User |

> 🔐 **Only Super Admin (1) and Admin (2) can UPDATE or DELETE users.**

---

## Base URL
```
http://localhost/restApi/users.php
```

---

## Common Response Format
```json
{
  "status": true|false,
  "message": "Response message",
  "data": {}
}
```

---

## Endpoints

### 1️⃣ Create User (Register)
**Method:** `POST`

**URL:**
```
/users.php
```

**Authentication:** ❌ Not required

**Request Body (JSON):**
```json
{
  "name": "John Doe",
  "email": "john@example.com",
  "mobile_no": "9876543210",
  "password": "secret123"
}
```

**Validation Rules:**
- `name` → required
- `email` → required, valid email
- `mobile_no` → required, 10 digits
- `password` → minimum 6 characters

**Success Response (201):**
```json
{
  "status": true,
  "message": "Data inserted successfully"
}
```

**Error Responses:**
- `409` → Email already exists
- `422` → Validation errors

---

### 2️⃣ Get All Users
**Method:** `GET`

**URL:**
```
/users.php/all_data
```

**Authentication:** ❌ Not required

**Success Response (200):**
```json
{
  "status": true,
  "data": [
    {
      "id": 1,
      "name": "John",
      "email": "john@example.com",
      "mobile": "9876543210"
    }
  ]
}
```

---

### 3️⃣ Get User By ID
**Method:** `GET`

**URL:**
```
/users.php/{id}
```

**Authentication:** ❌ Not required

**Success Response (200):**
```json
{
  "status": true,
  "data": {
    "id": 1,
    "name": "John",
    "email": "john@example.com",
    "mobile": "9876543210"
  }
}
```

---

### 4️⃣ Update User
**Method:** `PUT`

**URL:**
```
/users.php/{id}
```

**Authentication:** ✅ Required (Admin / Super Admin)

**Headers:**
```
Authorization: Bearer <JWT_TOKEN>
```

**Request Body (JSON):**
```json
{
  "name": "Updated Name",
  "mobile_no": "9999999999"
}
```

**Authorization Rule:**
- Only `role_id = 1 or 2`

**Success Response (200):**
```json
{
  "status": true,
  "message": "User updated successfully"
}
```

**Forbidden Response (403):**
```json
{
  "status": false,
  "message": "Access denied. This action is allowed only for Admin and Super Admin."
}
```

---

### 5️⃣ Delete User
**Method:** `DELETE`

**URL:**
```
/users.php/{id}
```

**Authentication:** ✅ Required (Admin / Super Admin)

**Headers:**
```
Authorization: Bearer <JWT_TOKEN>
```

**Authorization Rule:**
- Only `role_id = 1 or 2`

**Success Response (200):**
```json
{
  "status": true,
  "message": "User deleted successfully"
}
```

**Forbidden Response (403):**
```json
{
  "status": false,
  "message": "Access denied. This action is allowed only for Admin and Super Admin."
}
```

---

## HTTP Status Codes
| Code | Meaning |
|-----|--------|
| 200 | Success |
| 201 | Created |
| 400 | Bad Request |
| 401 | Unauthorized |
| 403 | Forbidden |
| 404 | Not Found |
| 405 | Method Not Allowed |
| 422 | Validation Error |
| 500 | Server Error |

---

## Security Best Practices
- Passwords are hashed using `password_hash()`
- JWT used for stateless authentication
- Role-based authorization enforced
- Prepared statements prevent SQL injection

---

## Notes & Improvements
- Implement soft delete using `is_deleted`
- Add refresh token support
- Add rate limiting
- Add Swagger/OpenAPI documentation

---

## Author
**Professional Core PHP REST API with JWT Authentication**

