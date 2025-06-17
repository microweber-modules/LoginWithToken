# LoginWithToken Module

This module provides temporary login token functionality for Microweber, allowing secure one-time login URLs for admin users.

## Features

- Generate temporary login tokens for any user (admin only)
- Secure token-based authentication with 30-minute expiration
- Automatic token cleanup and single-use tokens
- Console commands for token management
- RESTful API endpoints for integration
- Support for both JSON responses and browser redirects

## Installation

The module is automatically loaded when placed in the `Modules/LoginWithToken` directory.

## Run module migrations

```sh
php artisan module:migrate LoginWithToken
```

## API Endpoints

### Login with Token
- **URL:** `GET /api/login_with_secret_key?key={token}`
- **Description:** Authenticate using a temporary token
- **Parameters:** 
  - `key` (required): The temporary login token
- **Response:** 
  - **Browser requests:** HTTP redirect to admin panel or site homepage
  - **AJAX requests:** JSON with login status and redirect URL

**Example Response (JSON):**
```json
{
    "success": true,
    "message": "Login successful",
    "redirect": "http://127.0.0.1:8000/admin/",
    "user": {
        "id": 1,
        "email": "admin@example.com",
        "username": "admin",
        "is_admin": 1
    }
}
```

### Generate Token (Admin Only)
- **URL:** `POST /api/generate_admin_login_token`
- **Description:** Generate a new temporary login token
- **Authentication:** Required (Admin users only)
- **Parameters:**
  - `user_id` (optional): Target user ID (defaults to current user)
- **Response:** JSON with token and login URL

**Example Response:**
```json
{
    "success": true,
    "token": "abc123def456...",
    "login_url": "http://127.0.0.1:8000/api/login_with_secret_key?key=abc123def456...",
    "expires_in": "30 minutes"
}
```

### Cleanup Expired Tokens (Admin Only)
- **URL:** `POST /api/cleanup_expired_tokens`
- **Description:** Remove expired tokens from database
- **Authentication:** Required (Admin users only)
- **Response:** JSON with cleanup statistics

**Example Response:**
```json
{
    "success": true,
    "message": "Cleaned up 5 expired tokens"
}
```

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
# Generate token for specific username
php artisan microweber:generate-admin-login-token --username=admin

# Generate token for specific user ID
php artisan microweber:generate-admin-login-token --user_id=1

# Generate token for first available admin
php artisan microweber:generate-admin-login-token
```

**Example Output:**
```
Login token generated for user: admin (ID: 1)
Token: abc123def456789...
Login URL: http://127.0.0.1:8000/api/login_with_secret_key?key=abc123def456789...
This token will expire in 30 minutes.
```

### Cleanup Expired Tokens
```bash
php artisan microweber:cleanup-expired-login-tokens
```

Remove all expired login tokens (older than 30 minutes) from the database.

**Example Output:**
```
Cleaned up 3 expired login tokens.
```

## Security Features

- **Token Expiration**: Tokens automatically expire after 30 minutes
- **Single-Use**: Tokens are deleted after successful login
- **IP Tracking**: Records both generation and login IP addresses
- **Admin-Only Generation**: Only admin users can create tokens
- **Secure Generation**: Uses cryptographically secure random token generation
- **Automatic Cleanup**: Built-in cleanup of expired tokens

## Database Schema

The module creates a `users_temp_login_tokens` table with the following structure:

| Column | Type | Description |
|--------|------|-------------|
| `id` | Primary key | Auto-incrementing ID |
| `user_id` | Integer | Reference to users table |
| `token` | Text | Unique login token |
| `server_ip` | String | IP address where token was generated |
| `login_ip` | String | IP address where login occurred |
| `login_at` | DateTime | Timestamp of successful login |
| `created_at` | DateTime | Token creation timestamp |
| `updated_at` | DateTime | Last update timestamp |

## Usage Examples

### Generating a Token Programmatically

```php
use Modules\LoginWithToken\Models\UserTempLoginToken;

// Generate token for a specific user
$token = UserTempLoginToken::createForUser($userId);
$loginUrl = url("/api/login_with_secret_key?key={$token->token}");

// Check if token is expired
if ($token->isExpired()) {
    // Handle expired token
}

// Cleanup expired tokens
$deletedCount = UserTempLoginToken::cleanupExpired();
```

### Using the API with JavaScript

```javascript
// Generate token (admin required)
fetch('/api/generate_admin_login_token', {
    method: 'POST',
    headers: {
        'Authorization': 'Bearer ' + authToken,
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrfToken
    },
    body: JSON.stringify({
        user_id: 123
    })
})
.then(response => response.json())
.then(data => {
    if (data.success) {
        console.log('Login URL:', data.login_url);
        console.log('Token expires in:', data.expires_in);
    }
});

// Login with token (AJAX)
fetch('/api/login_with_secret_key?key=' + token)
.then(response => response.json())
.then(data => {
    if (data.success) {
        window.location.href = data.redirect;
    }
});
```

### Using cURL

```bash
# Generate token
curl -X POST http://127.0.0.1:8000/api/generate_admin_login_token \
  -H "Authorization: Bearer YOUR_AUTH_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"user_id": 1}'

# Login with token (will redirect)
curl -L http://127.0.0.1:8000/api/login_with_secret_key?key=YOUR_TOKEN
```

## Migration from Old Structure

This module replaces the old login-with-token functionality with significant improvements:

### What's New:
1. **Modern Laravel Structure**: Full compliance with Laravel module standards
2. **Eloquent Models**: Proper relationships, scopes, and model methods
3. **Enhanced Security**: Better token generation and validation
4. **Flexible Responses**: Supports both JSON and redirect responses
5. **Console Commands**: Artisan commands for easy management
6. **Better Error Handling**: Comprehensive error responses
7. **Type Safety**: Full PHP 8+ type declarations

### Breaking Changes:
- API endpoints moved to `/api/` prefix
- Response format standardized
- Database table structure enhanced with indexes
- Console commands use new naming convention

### Migration Steps:
1. Run the migration: `php artisan module:migrate LoginWithToken`
2. Update any existing integrations to use new API endpoints
3. Update console commands to use new names

## Configuration

No additional configuration is required. The module uses:
- Default Microweber authentication system
- Standard database connection
- Built-in CSRF protection
- Standard middleware stack

## Error Handling

The module provides comprehensive error handling with appropriate HTTP status codes:

| Error | Status Code | Description |
|-------|-------------|-------------|
| Missing token | 400 | Secret key parameter is required |
| Invalid/expired token | 401 | Token not found or expired |
| Unauthorized access | 403 | Admin access required |
| User not found | 404 | Target user doesn't exist |
| Server error | 500 | Database or system error |

**Example Error Response:**
```json
{
    "error": "Invalid or expired token."
}
```

## Troubleshooting

### Common Issues:

1. **Token not working**: Check if token is expired (30-minute limit)
2. **Can't generate token**: Ensure user has admin privileges
3. **Migration fails**: Check database permissions and table conflicts
4. **CSRF errors**: Ensure proper CSRF token in AJAX requests

### Debug Mode:

Enable Laravel debug mode to see detailed error messages:
```php
// In .env file
APP_DEBUG=true
```

## Contributing

When contributing to this module:
1. Follow PSR-4 autoloading standards
2. Add proper type hints and return types
3. Include comprehensive error handling
4. Update tests for new functionality
5. Update this README for any API changes
