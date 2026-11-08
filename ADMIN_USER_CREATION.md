# Admin User Creation Guide

This guide explains how to create admin users in Zorstack using the command-line tool or API.

## Option 1: Command Line (Recommended)

The most secure way to create admin users is via the command-line interface. This method doesn't expose any endpoints and requires direct server access.

### Interactive Mode

Run the command without arguments to be prompted for each field:

```bash
php bin/console app:create-admin
```

You'll be prompted for:
- Email
- First Name
- Last Name
- Username
- Password (hidden input)

**Example:**
```bash
$ php bin/console app:create-admin
 Create Admin User
 ===============

Enter admin email: admin@example.com
Enter first name: John
Enter last name: Doe
Enter username: johndoe
Enter password: ••••••••

✓ Admin user created successfully!

 Field       Value
 Email       admin@example.com
 First Name  John
 Last Name   Doe
 Username    johndoe
 Role        ADMIN
```

### Non-Interactive Mode

Pass all arguments directly for automation:

```bash
php bin/console app:create-admin \
  admin@example.com \
  John \
  Doe \
  johndoe \
  "your-secure-password"
```

## Option 2: API Endpoint

An API endpoint is available but **disabled by default for security reasons**. Only enable it in development or secured environments.

### Enable the API Endpoint

Edit `.env` or `.env.local`:

```env
# Enable the admin creation API endpoint (false by default)
ADMIN_API_CREATE_USER_ENABLED=true
```

### API Request

**Endpoint:** `POST /api/admin/users`

**Headers:**
```
Content-Type: application/json
```

**Request Body:**
```json
{
  "email": "admin@example.com",
  "firstName": "John",
  "lastName": "Doe",
  "username": "johndoe",
  "password": "secure-password",
  "role": "ROLE_ADMIN"
}
```

**Valid Roles:**
- `ROLE_ADMIN` (default)
- `ROLE_STAFF`
- `ROLE_EDITOR`
- `ROLE_USER`

### cURL Example

```bash
curl -X POST http://localhost:8000/api/admin/users \
  -H "Content-Type: application/json" \
  -d '{
    "email": "admin@example.com",
    "firstName": "John",
    "lastName": "Doe",
    "username": "johndoe",
    "password": "secure-password",
    "role": "ROLE_ADMIN"
  }'
```

### Successful Response (201 Created)

```json
{
  "message": "User created successfully",
  "user": {
    "id": 1,
    "email": "admin@example.com",
    "firstName": "John",
    "lastName": "Doe",
    "username": "johndoe",
    "role": "ROLE_ADMIN"
  }
}
```

### Error Responses

**API Disabled (403 Forbidden):**
```json
{
  "error": "API endpoint is disabled for security reasons"
}
```

**Missing Field (400 Bad Request):**
```json
{
  "error": "Missing required field: email"
}
```

**Email Already Exists (409 Conflict):**
```json
{
  "error": "User with this email already exists"
}
```

**Invalid Role (400 Bad Request):**
```json
{
  "error": "Invalid role: INVALID_ROLE. Valid roles: ROLE_ADMIN, ROLE_STAFF, ROLE_EDITOR, ROLE_USER"
}
```

## Security Best Practices

1. **Always use the command-line tool in production** - It doesn't expose any network endpoints
2. **Keep the API disabled by default** - Set `ADMIN_API_CREATE_USER_ENABLED=false` in production
3. **Only enable API in development** - Use `.env.local` to override in specific environments
4. **Use strong passwords** - Enforce password complexity requirements
5. **Audit user creation** - Monitor who creates admin accounts

## Troubleshooting

### Command not found
Make sure you're in the project root directory and run:
```bash
php bin/console app:create-admin
```

### Unique constraint violation
The email already exists in the database. Use a different email address.

### Permission denied on .env
Ensure your web server user has read permissions on the `.env` file.

### API returns 403
The endpoint is disabled. Set `ADMIN_API_CREATE_USER_ENABLED=true` in your `.env` or `.env.local` file.
