# Login With Token Module

This module provides temporary login token functionality for Microweber, allowing secure one-time login URLs for admin users.

## Features

- Generate temporary login tokens for any user (admin only)
- Secure token-based authentication
- Automatic token expiration (30 minutes)
- Console commands for token management
- Clean API endpoints for integration

## Installation

The module is automatically loaded when placed in the `Modules/LoginWithToken` directory.

## API Endpoints

### Login with Token
- **URL:** `GET /api/login_with_secret_key?key={token}`
- **Description:** Authenticate using a temporary token
- **Parameters:** 
  - `key` (required): The temporary login token
- **Response:** JSON with login status and redirect URL

### Generate Token (Admin Only)
- **URL:** `POST /api/generate_admin_login_token`
- **Description:** Generate a new temporary login token
- **Authentication:** Required (Admin users only)
- **Parameters:**
  - `user_id` (optional): Target user ID (defaults to current user)
- **Response:** JSON with token and login URL

### Cleanup Expired Tokens (Admin Only)
- **URL:** `POST /api/cleanup_expired_tokens`
- **Description:** Remove expired tokens from database
- **Authentication:** Required (Admin users only)
- **Response:** JSON with cleanup statistics

## Console Commands

### Generate Admin Login Token
```bash
php artisan microweber:generate-admin-login-token [--user_id=ID] [--username=USERNAME]
```

Generate a temporary login token for an admin user. If no parameters are provided, generates token for the first active admin user.

**Options:**
- `--user_id`: Specific user ID to generate token for
- `--username`: Specific username to generate token for

**Example:**
```bash
php artisan microweber:generate-admin-login-token --username=admin
```

### Cleanup Expired Tokens
```bash
php artisan microweber:cleanup-expired-login-tokens
```

Remove all expired login tokens (older than 30 minutes) from the database.

## Security Features

- Tokens expire automatically after 30 minutes
- Tokens are single-use (deleted after successful login)
- IP tracking for login attempts
- Admin-only token generation
- Secure random token generation

## Database Schema

The module creates a `users_temp_login_tokens` table with the following structure:

- `id`: Primary key
- `user_id`: Reference to users table
- `token`: Unique login token
- `server_ip`: IP address where token was generated
- `login_ip`: IP address where login occurred
- `login_at`: Timestamp of successful login
- `created_at`: Token creation timestamp
- `updated_at`: Last update timestamp

## Usage Examples

### Generating a Token Programmatically

```php
use Modules\LoginWithToken\Models\UserTempLoginToken;

// Generate token for a specific user
$token = UserTempLoginToken::createForUser($userId);
$loginUrl = url("/api/login_with_secret_key?key={$token->token}");
```

### Using the API

```javascript
// Generate token (admin required)
fetch('/api/generate_admin_login_token', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + authToken,
        'Content-Type': 'application/json'
    },
    body: JSON.stringify({
        user_id: 123
    })
})
.then(response => response.json())
.then(data => {
    console.log('Login URL:', data.login_url);
});
```

## Migration from Old Structure

This module replaces the old login-with-token functionality with:

1. **Improved Security**: Better token generation and validation
2. **Modern Structure**: Laravel-compliant module structure
3. **Enhanced API**: RESTful endpoints with proper authentication
4. **Better Models**: Eloquent models with relationships and scopes
5. **Console Commands**: Artisan commands for management tasks

## Configuration

No additional configuration is required. The module uses default Microweber authentication and database settings.

## Error Handling

The module provides comprehensive error handling for:

- Invalid tokens
- Expired tokens
- Unauthorized access
- Missing users
- Database errors

All errors are returned as JSON responses with appropriate HTTP status codes.

## Run module migrations

```sh
php artisan module:migrate LoginWithToken
```

## Publish module assets

```sh
php artisan module:publish LoginWithToken
```
